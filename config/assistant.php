<?php

return [

    /*
    | Retrieval confidence below this value means "I do not know": the assistant
    | does not answer and escalates to a support ticket instead. Confidence is
    | the cosine similarity of the best matching passage, between 0 and 1.
    | The default is calibrated for the local hashed-vector embeddings. Real
    | embedding models score on a different scale, so tune it when you switch.
    */
    'confidence_threshold' => (float) env('ASSISTANT_CONFIDENCE_THRESHOLD', 0.30),

    // Passages retrieved per question, and how many of them may feed the answer.
    'retrieval_top_k' => (int) env('ASSISTANT_TOP_K', 5),
    'context_passages' => (int) env('ASSISTANT_CONTEXT_PASSAGES', 3),

    // Maximum characters in one indexed chunk of an article.
    'chunk_size' => (int) env('ASSISTANT_CHUNK_SIZE', 300),

    // Drivers: "local" (default, no network, no key) or "openai".
    'chat_driver' => env('ASSISTANT_CHAT_DRIVER', 'local'),
    'embedding_driver' => env('ASSISTANT_EMBEDDING_DRIVER', 'local'),

    'local' => [
        'embedding_dimensions' => 1024,
    ],

    // Settings for the OpenAI-compatible HTTP adapters. Never used unless a
    // driver above is set to "openai". The key is read from the environment only.
    'openai' => [
        'base_url' => rtrim((string) env('OPENAI_BASE_URL', 'https://api.openai.com/v1'), '/'),
        'api_key' => env('OPENAI_API_KEY'),
        'chat_model' => env('OPENAI_CHAT_MODEL', 'gpt-4o-mini'),
        'embedding_model' => env('OPENAI_EMBEDDING_MODEL', 'text-embedding-3-small'),
        'timeout' => (int) env('OPENAI_TIMEOUT', 30),
    ],
];
