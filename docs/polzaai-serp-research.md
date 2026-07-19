# Архитектура polzaai/serp-research

Пакет реализует пайплайн ресёрча по теме через SERP: **prompt -> подзапросы -> Yandex/Google (SerpApi) -> парсинг страниц -> статья**. Слои разделены по DDD/CQRS:

- **Domain** — `SearchResultItem`, `PageContent`, `ResearchResult`, enum `SearchEngine` (`Yandex`, `Google`, с методом `queryParam()`), контракты `SerpSearchClient` и `PageContentFetcher`.
- **Application** — `Commands\ResearchTopicCommand` + `Handlers\ResearchTopicHandler` (оркестрация пайплайна), `Queries\SearchSubQueryResultsQuery` (поиск по одному подзапросу), `Actions\SplitPromptIntoSubQueriesAction` (разбивка промпта на подзапросы через Polza AI) и `Actions\GenerateArticleAction` (генерация итоговой статьи через Polza AI).
- **Infrastructure** — `SerpApiSearchClient` (реализация `SerpSearchClient` поверх [SerpApi](https://serpapi.com)), `HttpPageContentFetcher` (реализация `PageContentFetcher`: HTTP-запрос + очистка HTML до текста).

Пакет не хранит собственных моделей: приложение получает `ResearchResult` и само решает, как сохранить статью/источники.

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

## Пайплайн

`ResearchTopicHandler::handle()`:

1. Разбивает промпт на `sub_queries_count` семантических подзапросов (`SplitPromptIntoSubQueriesAction` через `PolzaClient::chat()`); при сбое LLM или невалидном JSON — fallback на список из одного исходного промпта.
2. Для каждого подзапроса ищет топ-`results_per_sub_query` органических результатов через `SearchSubQueryResultsQuery` → `SerpApiSearchClient` (движок `yandex`/`google`). SerpApi ожидает разные имена параметра запроса в зависимости от движка: `text` для `yandex`, `q` для `google` — это учтено через `SearchEngine::queryParam()`.
3. Для каждой уникальной ссылки (`link`) загружает и очищает HTML до plain-текста через `HttpPageContentFetcher`; неудачные загрузки пропускаются без прерывания пайплайна.
4. Передаёт агрегированный контекст источников, исходный промпт и опциональное поле `offer` (см. ниже) в `GenerateArticleAction::execute()` → `PolzaClient::chat()`, получая финальную статью.
5. Возвращает `ResearchResult` (`article`, `subQueries`, `sources`).

## Поле `offer` (микс основного запроса с предложением компании)

`ResearchTopicCommand` принимает необязательное поле `offer: ?string` — текст предложения компании (например, «поможем создать сайт/бота/воронку продаж, чтобы компенсировать потери»), не связанный напрямую с найденными источниками. Если `offer` передан и не пуст, `GenerateArticleAction` добавляет системную инструкцию органично, без навязчивой рекламы, вплести это предложение в конец статьи, связав его с темой основного `prompt`. Если `offer` не передан или содержит только пробелы — статья строится исключительно на `prompt` и собранных источниках, без изменений.

## Интеграция контрактов

Приложение может подменить `SerpSearchClient` (например, для другого провайдера SERP) или `PageContentFetcher` (например, для парсинга через прокси/Firecrawl) собственными реализациями, переопределив привязку в контейнере — пакет остаётся независимым от бизнес-логики конкретного приложения.
