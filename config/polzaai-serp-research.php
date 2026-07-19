<?php

return [
    /*
     * SerpApi (https://serpapi.com) connection settings.
     */
    'serpapi' => [
        'api_key' => env('SERPAPI_KEY'),
        'base_url' => env('SERPAPI_BASE_URL', 'https://serpapi.com'),
        'timeout' => (int) env('SERPAPI_TIMEOUT', 30),
    ],

    /*
     * Default search engine used to run SERP queries: "yandex" or "google".
     */
    'default_engine' => env('SERP_RESEARCH_ENGINE', 'yandex'),

    /*
     * Number of semantic sub-queries the source prompt is split into.
     */
    'sub_queries_count' => (int) env('SERP_RESEARCH_SUBQUERIES_COUNT', 4),

    /*
     * Number of top organic results fetched and parsed per sub-query.
     */
    'results_per_sub_query' => (int) env('SERP_RESEARCH_RESULTS_PER_SUBQUERY', 5),

    /*
     * Timeout (in seconds) for fetching a single source page.
     */
    'page_fetch_timeout' => (int) env('SERP_RESEARCH_PAGE_FETCH_TIMEOUT', 10),

    /*
     * Maximum length (in characters) of parsed page content kept per source,
     * to keep the aggregated context within a reasonable size for the LLM.
     */
    'max_content_length' => (int) env('SERP_RESEARCH_MAX_CONTENT_LENGTH', 5000),

    /*
     * Polza AI chat models used to split the prompt into sub-queries and to
     * generate the final article. Falls back to `polzaai-qdrant.polza.chat_model`
     * when left empty.
     */
    'models' => [
        'split_model' => env('SERP_RESEARCH_SPLIT_MODEL'),
        'generate_model' => env('SERP_RESEARCH_GENERATE_MODEL'),
    ],
];
