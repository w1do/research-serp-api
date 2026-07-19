# polzaai/serp-research

Автономный Laravel-пакет для ресёрча по теме через SERP:

```
prompt -> Polza AI (подзапросы) -> Yandex/Google (SerpApi) -> парсинг топ-N страниц -> Polza AI (статья)
```

Строится поверх [`polzaai/qdrant`](../polza) (используется только `PolzaClient` для LLM-вызовов). Пакет самодостаточен: включает модели, миграции, роуты, Job и контроллеры.

## Установка

```bash
composer require polzaai/serp-research
php artisan polzaai-serp-research:install
php artisan migrate
```

Публикуется `config/polzaai-serp-research.php`. Задайте ключ `SERPAPI_KEY` в `.env` (получить на [serpapi.com](https://serpapi.com)).

Миграции (`researches`, `research_results`) загружаются автоматически из пакета.

## Использование

### 1. MCP (AI-клиенты: Claude Desktop, Cursor и т.п.)

MCP-сервер зарегистрирован в `routes/ai.php` двумя транспортами:

```php
// stdio — для локальных AI-клиентов
Mcp::local('serp-research', SerpResearchServer::class);

// HTTP — для удалённых клиентов
Mcp::web('/mcp/serp-research', SerpResearchServer::class);
```

#### Claude Desktop

1. Откройте **Settings** → **Developer** → **Edit Config**.
2. Добавьте в `claude_desktop_config.json`:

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

Docker (Sail):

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

3. Перезапустите Claude Desktop. Инструмент `research-topic` появится в меню инструментов.

#### Cursor

1. Откройте **Settings** → **MCP Servers** или создайте `.cursor/mcp.json`:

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

2. Перезапустите Cursor.

#### HTTP-транспорт (удалённые клиенты)

```json
{
    "mcpServers": {
        "serp-research": {
            "url": "https://your-domain.com/mcp/serp-research"
        }
    }
}
```

#### Отладка

```bash
php artisan mcp:inspector serp-research
```

Инспектор позволяет просмотреть все инструменты, протестировать вызовы и увидеть схему параметров.

#### Инструмент `research-topic`

| Поле | Тип | Обязательно | Описание |
|------|-----|-------------|----------|
| `prompt` | string (max 2000) | да | Тема для исследования. |
| `offer` | string (max 2000) | нет | Предложение компании, вплетаемое в статью. |
| `engine` | `yandex` / `google` | нет | Поисковая система. |
| `sub_queries_count` | integer | нет | Количество подзапросов. |
| `results_per_sub_query` | integer | нет | Результатов на подзапрос. |

Ответ — JSON с полями `article`, `subQueries`, `sources`.

### 2. Синхронный вызов (напрямую в коде)

```php
use PolzaAi\SerpResearch\Application\Commands\ResearchTopicCommand;
use PolzaAi\SerpResearch\Application\Handlers\ResearchTopicHandler;

$command = new ResearchTopicCommand(
    prompt: 'ИИ новости в IT'
);

$result = app(ResearchTopicHandler::class)->handle($command);

$result->article;     // string — сгенерированная статья
$result->subQueries;  // string[] — семантические подзапросы
$result->sources;     // PageContent[] — источники (link, title, content)
```

### 3. Асинхронный вызов (HTTP API через очередь)

**Создание задачи:**

```bash
POST /api/v1/serp-research
Content-Type: application/json

{
    "prompt": "ИИ новости в IT",
    "keywords": "новости, ии",
    "offer": "поможем создать сайт",
    "engine": "yandex"
}
```

Ответ `201`:

```json
{
    "id": 1,
    "title": "ИИ новости в IT",
    "keywords": "новости, ии",
    "status": "process"
}
```

**Поллинг статуса:**

```bash
GET /api/v1/serp-research/task/{id}
```

Ответ `200`:

```json
{
    "id": 1,
    "title": "ИИ новости в IT",
    "keywords": "новости, ии",
    "status": "done",
    "article": "Сгенерированная статья...",
    "sub_queries": ["подзапрос 1", "подзапрос 2"],
    "sources": [{"url": "https://...", "title": "...", "content": "..."}],
    "error_message": null
}
```

Статусы: `process` (в обработке), `done` (готово), `fail` (ошибка). Job автоматически повторяется до 3 раз при неудаче.

Оба эндпоинта защищены сессионной авторизацией SPA (`web` + `auth`).

## Поле `offer`

Необязательное поле `offer` описывает предложение компании (например, «поможем создать сайт/бота/воронку продаж»), которое `GenerateArticleAction` органично вплетает в конец статьи, не превращая её в навязчивую рекламу. Если `offer` не передан или пуст — статья строится только на основе `prompt` и найденных источников.

> ВАЖНО: для движка `yandex` SerpApi ожидает параметр `text` (а не `q`), для `google` — `q`. Это учтено в `SearchEngine::queryParam()` и `SerpApiSearchClient`.

Подробности архитектуры: [`docs/polzaai-serp-research.md`](docs/polzaai-serp-research.md).
