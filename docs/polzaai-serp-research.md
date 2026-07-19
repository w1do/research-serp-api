# Архитектура polzaai/serp-research

Пакет реализует пайплайн ресёрча по теме через SERP: **prompt -> подзапросы -> Yandex/Google (SerpApi) -> парсинг страниц -> статья**. Слои разделены по DDD/CQRS:

- **Domain** — `SearchResultItem`, `PageContent`, `ResearchResult`, enum `SearchEngine` (`Yandex`, `Google`, с методом `queryParam()`), enum `ResearchStatus` (`Process`, `Done`, `Fail`), модели `Research` и `ResearchResultRecord`, контракты `SerpSearchClient` и `PageContentFetcher`.
- **Application** — `Commands\ResearchTopicCommand` + `Handlers\ResearchTopicHandler` (оркестрация пайплайна), `Jobs\ProcessResearchJob` (асинхронная обработка через очередь), `Queries\SearchSubQueryResultsQuery` (поиск по одному подзапросу), `Actions\SplitPromptIntoSubQueriesAction` (разбивка промпта на подзапросы через Polza AI) и `Actions\GenerateArticleAction` (генерация итоговой статьи через Polza AI).
- **Infrastructure** — `SerpApiSearchClient` (реализация `SerpSearchClient` поверх [SerpApi](https://serpapi.com)), `HttpPageContentFetcher` (реализация `PageContentFetcher`: HTTP-запрос + очистка HTML до текста).
- **Http** — `ResearchTopicController` (POST: создание задачи), `ResearchTaskController` (GET: статус задачи), `ResearchTopicRequest` (валидация).
- **Mcp** — `SerpResearchServer` + `ResearchTopicTool` (синхронный вызов через MCP).

Пакет хранит собственные модели (`Research`, `ResearchResultRecord`), миграции и роуты — всё регистрируется автоматически через Spatie Package Tools.

## Установка

```bash
composer require polzaai/serp-research
php artisan polzaai-serp-research:install
```

Публикуется `config/polzaai-serp-research.php`:

- `serpapi.api_key` / `serpapi.base_url` / `serpapi.timeout` — доступ к SerpApi (`SERPAPI_KEY`, `SERPAPI_BASE_URL`, `SERPAPI_TIMEOUT`).
- `default_engine` — движок поиска по умолчанию (`yandex` или `google`).
- `sub_queries_count` — сколько семантических подзапросов генерируется из промпта (по умолчанию 4).
- `results_per_sub_query` — сколько топ-результатов берётся по каждому подзапросу (по умолчанию 5).
- `page_fetch_timeout` / `max_content_length` — таймаут загрузки страницы и максимальная длина распарсенного текста источника.
- `models.split_model` / `models.generate_model` — модели Polza AI для разбивки промпта и генерации статьи (по умолчанию — `polzaai-qdrant.polza.chat_model`).

Миграции (`researches`, `research_results`) загружаются автоматически — `php artisan migrate` создаёт таблицы без дополнительных действий.

## Структура пакета

```
packages/serp-research/
├── config/
│   └── polzaai-serp-research.php
├── database/
│   └── migrations/
│       ├── 2026_07_19_233900_create_researches_table.php
│       └── 2026_07_19_233901_create_research_results_table.php
├── routes/
│   └── api.php                          # POST /api/v1/serp-research, GET /api/v1/serp-research/task/{id}
├── src/
│   ├── Application/
│   │   ├── Actions/
│   │   │   ├── GenerateArticleAction.php
│   │   │   └── SplitPromptIntoSubQueriesAction.php
│   │   ├── Commands/
│   │   │   └── ResearchTopicCommand.php
│   │   ├── Handlers/
│   │   │   └── ResearchTopicHandler.php
│   │   ├── Jobs/
│   │   │   └── ProcessResearchJob.php
│   │   └── Queries/
│   │       └── SearchSubQueryResultsQuery.php
│   ├── Domain/
│   │   ├── Contracts/
│   │   │   ├── PageContentFetcher.php
│   │   │   └── SerpSearchClient.php
│   │   ├── Enums/
│   │   │   ├── ResearchStatus.php       # Process, Done, Fail
│   │   │   └── SearchEngine.php         # Yandex, Google
│   │   ├── Models/
│   │   │   ├── Research.php
│   │   │   └── ResearchResultRecord.php
│   │   ├── PageContent.php
│   │   ├── ResearchResult.php
│   │   └── SearchResultItem.php
│   ├── Http/
│   │   ├── Controllers/
│   │   │   └── Api/V1/
│   │   │       ├── ResearchTaskController.php
│   │   │       └── ResearchTopicController.php
│   │   └── Requests/
│   │       └── ResearchTopicRequest.php
│   ├── Infrastructure/
│   │   ├── HttpPageContentFetcher.php
│   │   └── SerpApiSearchClient.php
│   ├── Mcp/
│   │   ├── Servers/
│   │   │   └── SerpResearchServer.php
│   │   └── Tools/
│   │       └── ResearchTopicTool.php
│   └── PackageServiceProvider.php
```

## MCP-сервер

MCP-сервер (`SerpResearchServer`) предоставляет инструмент `research-topic` для AI-клиентов. Работает **синхронно** — вызывает `ResearchTopicHandler` напрямую (в отличие от HTTP API, который работает через очередь).

### Транспорты

Зарегистрированы в `routes/ai.php`:

- **stdio** (`Mcp::local('serp-research', ...)`) — для локальных клиентов (Claude Desktop, Cursor). Запуск: `php artisan mcp:start serp-research`.
- **HTTP** (`Mcp::web('/mcp/serp-research', ...)`) — для удалённых клиентов. Эндпоинт: `POST /mcp/serp-research`.

### Подключение

**Claude Desktop** — `claude_desktop_config.json`:

```json
{
    "mcpServers": {
        "serp-research": {
            "command": "php",
            "args": ["/путь/к/проекту/artisan", "mcp:start", "serp-research"]
        }
    }
}
```

**Docker (Sail):**

```json
{
    "mcpServers": {
        "serp-research": {
            "command": "docker",
            "args": [
                "exec", "-i", "rag-system-laravel.test-1",
                "php", "artisan", "mcp:start", "serp-research"
            ]
        }
    }
}
```

**Cursor** — `.cursor/mcp.json` или Settings → MCP Servers — аналогичная конфигурация.

**HTTP-клиент:**

```json
{
    "mcpServers": {
        "serp-research": {
            "url": "https://your-domain.com/mcp/serp-research"
        }
    }
}
```

### Отладка

```bash
php artisan mcp:inspector serp-research
```

### Инструмент `research-topic`

| Поле | Тип | Обязательно | Описание |
|------|-----|-------------|----------|
| `prompt` | string (max 2000) | да | Тема для исследования. |
| `offer` | string (max 2000) | нет | Предложение компании. |
| `engine` | `yandex` / `google` | нет | Поисковая система. |
| `sub_queries_count` | integer | нет | Количество подзапросов. |
| `results_per_sub_query` | integer | нет | Результатов на подзапрос. |

Ответ — `Response::json` с `ResearchResult` (`article`, `subQueries`, `sources`). При ошибке — `Response::error`.

## Пайплайн

`ResearchTopicHandler::handle()`:

1. Разбивает промпт на `sub_queries_count` семантических подзапросов (`SplitPromptIntoSubQueriesAction` через `PolzaClient::chat()`); при сбое LLM или невалидном JSON — fallback на список из одного исходного промпта.
2. Для каждого подзапроса ищет топ-`results_per_sub_query` органических результатов через `SearchSubQueryResultsQuery` → `SerpApiSearchClient` (движок `yandex`/`google`). SerpApi ожидает разные имена параметра запроса в зависимости от движка: `text` для `yandex`, `q` для `google` — это учтено через `SearchEngine::queryParam()`.
3. Для каждой уникальной ссылки (`link`) загружает и очищает HTML до plain-текста через `HttpPageContentFetcher`; неудачные загрузки пропускаются без прерывания пайплайна.
4. Передаёт агрегированный контекст источников, исходный промпт и опциональное поле `offer` (см. ниже) в `GenerateArticleAction::execute()` → `PolzaClient::chat()`, получая финальную статью.
5. Возвращает `ResearchResult` (`article`, `subQueries`, `sources`).

## Асинхронная обработка (очередь)

HTTP API работает **асинхронно**: `ResearchTopicController` создаёт записи в БД и диспатчит `ProcessResearchJob` в очередь. Клиент поллит статус через `GET /api/v1/serp-research/task/{id}`.

**`ProcessResearchJob`:**

- Реализует `ShouldQueue`.
- **tries:** 3, **backoff:** [5, 15, 30] сек, **timeout:** 300 сек.
- Создаёт `ResearchTopicCommand` из модели `Research` и вызывает `ResearchTopicHandler::handle()`.
- При успехе: `ResearchResultRecord.status` → `done`, заполняет `article`, `sub_queries`, `sources`.
- При неудаче (`failed()`): `status` → `fail`, записывает `error_message`.

MCP-инструмент (`ResearchTopicTool`) по-прежнему работает **синхронно** — вызывает `ResearchTopicHandler` напрямую.

## Поле `offer` (микс основного запроса с предложением компании)

`ResearchTopicCommand` принимает необязательное поле `offer: ?string` — текст предложения компании (например, «поможем создать сайт/бота/воронку продаж, чтобы компенсировать потери»), не связанный напрямую с найденными источниками. Если `offer` передан и не пуст, `GenerateArticleAction` добавляет системную инструкцию органично, без навязчивой рекламы, вплести это предложение в конец статьи, связав его с темой основного `prompt`. Если `offer` не передан или содержит только пробелы — статья строится исключительно на `prompt` и собранных источниках, без изменений.

## Интеграция контрактов

Приложение может подменить `SerpSearchClient` (например, для другого провайдера SERP) или `PageContentFetcher` (например, для парсинга через прокси/Firecrawl) собственными реализациями, переопределив привязку в контейнере — пакет остаётся независимым от бизнес-логики конкретного приложения.
