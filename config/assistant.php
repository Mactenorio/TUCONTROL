<?php

return [
    'mode' => env('ASSISTANT_MODE', 'demo'),
    'local_url' => env('ASSISTANT_LOCAL_URL', 'http://language:8080/v1/chat/completions'),
    'local_model' => env('ASSISTANT_LOCAL_MODEL'),
    'ollama_url' => env('OLLAMA_URL', 'http://localhost:11434'),
    'ollama_model' => env('OLLAMA_MODEL', 'qwen2.5:1.5b'),
    'key' => env('ASSISTANT_OPENAI_API_KEY'),
    'model' => env('ASSISTANT_OPENAI_MODEL'),
];
