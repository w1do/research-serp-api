# Мастер-промпт: Research в личном кабинете

Ты работаешь в существующем Laravel-приложении на Laravel 13, Inertia v2, React 19, TypeScript и Tailwind CSS v4. Реализуй кабинетный раздел `Research`, используя уже готовый SERP-pipeline из Composer-пакета `packages/serp-research`. Не дублируй поисковую или LLM-логику пакета в приложении.

Выполни задачу полностью: сначала изучи текущую архитектуру, существующие модели и API пакета, дизайн из `source/`, соседние страницы кабинета и переиспользуемые UI-компоненты; затем внеси изменения, добавь тесты, обнови документацию и запусти проверки. Не останавливайся на плане.

## Обязательные правила

- Перед изменениями используй Laravel Boost `search-docs` для Laravel, Inertia и очередей. Если MCP-инструмент недоступен, явно зафиксируй это и продолжай по локальному коду и установленным версиям.
- Применяй навыки DDD/CQRS, `source-copy`, documentation, Spatie PHP/JavaScript и `clean-project`.
- Все `php`, Artisan, Composer, Pint, Pest и npm-команды запускай только через Sail: `./vendor/bin/sail ...`.
- Не меняй зависимости без необходимости и отдельного согласования.
- Не создавай новую бизнес-логику SERP-исследования: используй `PolzaAi\SerpResearch`.
- Не имитируй прогресс таймером, случайными процентами или циклической анимацией. UI отображает только серверный этап, сохранённый очередью.
- Сохрани текущую структуру проекта и соглашения соседних файлов.
- Не затрагивай и не откатывай посторонние изменения в рабочем дереве.
- Каждое изменение покрой программными тестами.
- Новые пути бизнес-логики и файлы ядра, требующие последующей очистки ссылок, внеси в `removed.txt` без дублей.

## Пользовательский сценарий

1. Авторизованный пользователь открывает пункт `Research` в личном кабинете.
2. На странице есть одно поле `Запрос`, куда можно ввести тему длиной до 2000 символов.
3. После отправки создаётся исследование пользователя, создаётся запись результата и запускается `ProcessResearchJob` через очередь.
4. Пользователь перенаправляется на страницу деталей исследования.
5. Пока задача выполняется, страница раз в 2 секунды получает актуальный серверный статус без полной перезагрузки и без сброса скролла.
6. Интерфейс последовательно показывает фактические этапы:
   - `starting`: «Начинаю», 15%, задача поставлена в очередь;
   - `searching`: «Ищу информацию», 50%, выполняются подзапросы, поиск и сбор источников;
   - `writing`: «Завершаю процесс», 80%, формируется итоговая статья;
   - `completed`: «Готово», 100%, исследование завершено.
7. После завершения пользователь видит итоговый Markdown-текст, поисковые подзапросы и кликабельные источники.
8. При ошибке polling прекращается и показывается серверное `error_message`.
9. Пользователь видит только собственные исследования и не может открыть исследование другого пользователя.

## Backend: DDD и CQRS

Создай тонкий кабинетный CQRS-слой приложения поверх пакета:

```text
app/Domain/Research/
├── Commands/StartResearchCommand.php
├── Handlers/StartResearchHandler.php
└── Queries/
    ├── GetResearchQuery.php
    └── ListResearchesQuery.php

app/Http/Controllers/Research/ResearchController.php
app/Http/Requests/Research/StoreResearchRequest.php
```

Требования к слоям:

- `StartResearchCommand` является immutable/readonly-командой и принимает `User $user` и `string $query`.
- `StartResearchHandler` создаёт пакетную модель `Research` с `title`, `keywords` и `user_id`, создаёт связанный `ResearchResultRecord` со статусом `process` и этапом `starting`, затем диспатчит `ProcessResearchJob`.
- `ListResearchesQuery` возвращает последние 8 исследований только текущего пользователя, загружая `result`.
- `GetResearchQuery` проверяет принадлежность исследования текущему пользователю, при нарушении доступа выбрасывает `AuthorizationException`, затем загружает `result`.
- `StoreResearchRequest` валидирует `query` правилами `required|string|max:2000` и содержит русские сообщения ошибок.
- `ResearchController` остаётся тонким: `index`, `store`, `show` только оркестрируют request, команды/queries и Inertia response.
- После запуска перенаправляй на именованный маршрут деталей с flash-сообщением «Исследование запущено.».

Добавь под middleware `auth` и `verified` именованные маршруты:

```text
GET  /research             research.index
POST /research             research.store
GET  /research/{research}  research.show
```

## Реальный прогресс очереди

Расширь `packages/serp-research`, сохранив обратную совместимость синхронных вызовов:

1. Добавь string-backed enum `ResearchProgressStage`:

```text
Starting  = starting
Searching = searching
Writing   = writing
Completed = completed
```

2. Добавь в `research_results` строковое поле `progress_stage` с default `starting`. Для существующих записей со статусом `done` выполни backfill в `completed`. Миграция должна иметь корректный `down()`.
3. Добавь поле в `$fillable`, PHPDoc и enum-cast модели `ResearchResultRecord`.
4. Измени `ResearchTopicHandler::handle()` на обратносуместимую сигнатуру с необязательным callback:

```php
public function handle(ResearchTopicCommand $command, ?Closure $onProgress = null): ResearchResult
```

5. Вызывай callback только в местах реального перехода pipeline:
   - `Searching` сразу после генерации подзапросов и перед SERP-поиском;
   - `Writing` после сбора и дедупликации источников, перед генерацией статьи.
6. В начале каждой попытки `ProcessResearchJob` устанавливай `status=process`, `progress_stage=starting` и очищай `error_message`.
7. Передавай callback в handler и сразу сохраняй каждый полученный этап в `ResearchResultRecord`.
8. После успешного результата атомарно сохрани `status=done`, `progress_stage=completed`, `article`, `sub_queries`, `sources`.
9. При окончательном падении job сохрани `status=fail` и текст ошибки. Сохрани действующую retry-политику пакета: 3 попытки, backoff 5/15/30 секунд, timeout 300 секунд.
10. HTTP API пакета создания и получения задачи должно возвращать `progress_stage`; для готовой задачи гарантированно возвращай `completed`.

Не привязывай этапы к длительности. Если поиск занимает долго, UI должен оставаться на `searching`; если этап прошёл быстро, UI может сразу получить следующий этап.

## Inertia payload

Передавай в страницы типизированный объект:

```ts
type ResearchStatus = 'process' | 'done' | 'fail';
type ResearchProgressStage = 'starting' | 'searching' | 'writing' | 'completed';

interface ResearchSource {
    link: string;
    title?: string | null;
    content?: string | null;
}

interface ResearchResult {
    status: ResearchStatus;
    progress_stage: ResearchProgressStage;
    article: string | null;
    sub_queries: string[];
    sources: ResearchSource[];
    error_message: string | null;
}

interface ResearchItem {
    id: number;
    title: string;
    keywords: string | null;
    status: ResearchStatus;
    created_at: string | null;
    updated_at: string | null;
    result: ResearchResult | null;
}
```

Нормализуй пакетные источники на границе presentation: пакет может хранить URL как `url` или `link`, но React всегда должен получать `link`. Для отсутствующих массивов возвращай `[]`, а не `null`. Для `done` принудительно отдавай `completed`, чтобы старые готовые записи не отображались незавершёнными.

## Frontend и строгий source-copy

Создай:

```text
resources/js/Pages/Research/Index.tsx
resources/js/Pages/Research/Show.tsx
resources/js/Pages/Research/types.ts
resources/js/Pages/Research/Components/ResearchProgress.tsx
```

Перед вёрсткой найди в `source/` ближайшие страницы с формой, таблицей, details/sidebar и progress/status UI. Перенеси выбранные блоки строго по `source-copy`: разметка, классы, вложенность, отступы, размеры, скругления, типографика и порядок блоков должны совпадать с источником. Разрешены только адаптация TSX, русские тексты, динамические данные и Inertia-интерактив.

Обязательно переиспользуй существующие компоненты дизайн-системы, если они уже есть:

- `AuthenticatedLayout`;
- `PageHeader`;
- `Card`, `CardHeader`, `CardTitle`;
- `Badge`;
- `Button`;
- `FormField`;
- `Textarea`;
- общий `Icon`/`Icons`.

Не добавляй декоративные градиенты, произвольные шрифты, новые карточки, нестандартные скругления или анимации, которых нет в `source/`. Используй семантическую типографику проекта (`heading-*`, `text-body-*`, `text-label`) и существующие цветовые токены. Не создавай отдельную визуальную тему для Research.

### Страница списка

- `Head` с title `Research`.
- `PageHeader` с названием раздела.
- Карточка формы с одним `Textarea`, label `Запрос`, placeholder по теме исследования, выводом серверной ошибки и submit через Inertia `useForm` на `research.store`.
- Во время submit кнопка disabled и показывает состояние запуска.
- Краткое представление этапов процесса в стиле выбранного source-блока.
- История исследований в source-совместимой таблице: запрос, статус, дата, действие «Открыть».
- Корректный empty state без изменения общей сетки страницы.

### Страница деталей

- `Head` с названием исследования.
- Header со статусом и кнопкой возврата.
- При `process` отображай `ResearchProgress` и polling раз в 2000 мс через Inertia `router.reload`, запрашивая только prop `research`, с `preserveScroll` и `preserveState`.
- Таймер polling создаётся только для `process` и обязательно очищается; при `done` или `fail` запросы прекращаются.
- `ResearchProgress` является чистым presentational-компонентом: не хранит локальный stage, не переключает этапы через `setInterval` и не вычисляет фиктивный прогресс.
- Вращаться может только иконка активного этапа при `process`; сама шкала плавно переходит к новому серверному значению.
- При `done` отрисуй итог через `react-markdown`, badges подзапросов и кликабельный список источников с `target="_blank"` и `rel="noreferrer"`.
- При `fail` покажи аккуратный error state с `error_message`.
- В sidebar покажи метаданные текущей задачи и последние исследования пользователя.
- Страница должна корректно работать на мобильном и desktop без изменения source-дизайна.

Добавь пункт `Research` в существующую группу аналитики навигации, используй именованный маршрут `research.index`, active pattern `research.*` и существующую search-иконку.

## Безопасность и устойчивость

- Все кабинетные маршруты закрыты `auth` и `verified`.
- Любая выборка ограничена `user_id` текущего пользователя.
- Route model binding не считается авторизацией: отдельно проверяй владельца.
- Не передавай Eloquent-модели напрямую в Inertia; сформируй явный payload.
- Не показывай stack trace пользователю.
- Сохрани retry-поведение очереди и корректное финальное состояние ошибки.
- Не допускай дублирования источников внутри pipeline.

## Тесты

Добавь или обнови минимально необходимые Pest-тесты:

1. Авторизованный пользователь открывает `research.index` и получает Inertia-компонент `Research/Index`.
2. Гость не имеет доступа к маршрутам раздела.
3. Валидный POST создаёт `researches` и `research_results`, сохраняет `user_id`, `status=process`, `progress_stage=starting`, диспатчит `ProcessResearchJob` и редиректит на details.
4. Невалидный/слишком длинный `query` не создаёт задачу.
5. Пользователь не может открыть чужое исследование.
6. Готовое исследование отдаёт `completed`, Markdown-текст, подзапросы и нормализованный `sources[*].link`.
7. Unit-тест `ResearchTopicHandler` проверяет callback-последовательность `searching -> writing`.
8. Job-тест вызывает callback-и mock handler, после каждого вызова проверяет сохранённый этап, а после завершения проверяет `done`, `completed`, статью, подзапросы и источники.
9. API-тесты пакета проверяют `progress_stage` при создании, обработке и завершении задачи.
10. При наличии frontend test setup добавь тест отсутствия клиентского циклического progress; если такого setup нет, TypeScript build и backend contract tests являются обязательным минимумом.

## Документация

- Обнови package README и архитектурную документацию `packages/serp-research`, описав `progress_stage` и фактические точки перехода.
- Добавь или обнови `docs/research_cabinet.md` с пользовательским сценарием, архитектурой, хранением этапов и командами проверки.
- Обнови `SUMMARY.md` и раздел функциональности `README.md`, если он ведёт ссылки на feature-документацию.
- Обнови Swagger/OpenAPI атрибуты изменённых API endpoint и сгенерируй Swagger через Sail.
- Обнови `removed.txt` по правилам `clean-project` без удаления файлов.

## Проверка через Sail

Запусти минимум:

```bash
./vendor/bin/sail pint --dirty --format agent
./vendor/bin/sail artisan test --compact tests/Feature/Research tests/Feature/Domain/SerpResearch/ResearchTopicApiTest.php packages/serp-research/tests/Unit/ResearchTopicHandlerTest.php
./vendor/bin/sail npm run build
./vendor/bin/sail artisan l5-swagger:generate
./vendor/bin/sail artisan migrate --no-interaction
git diff --check
```

Если тестовый набор или пути в целевом проекте отличаются, найди актуальные аналоги и запусти минимальный релевантный набор. Не сообщай об успешной проверке, если команда фактически не запускалась.

## Критерии готовности

- Исследование запускается из одного поля и реально выполняется очередью пакета.
- Прогресс никогда не бегает сам по себе и полностью синхронизирован с `progress_stage` из БД.
- После завершения доступны текст, подзапросы и источники.
- Данные изолированы по пользователям.
- UI визуально совпадает с выбранными блоками `source/`, использует штатные шрифты, карточки и токены проекта.
- Backend построен тонким DDD/CQRS-слоем без копирования pipeline.
- API и Inertia используют единый контракт этапов.
- Тесты, Pint, client/SSR build, Swagger и миграция проходят через Sail.
- Документация и `removed.txt` актуальны.

В финальном ответе кратко перечисли реализованные изменения, фактически выполненные проверки и любые оставшиеся риски. Для файлов давай точные пути.
