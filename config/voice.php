<?php

return [
    'narration' => env('VOICE_NARRATION', false),
    'whisper' => env('VOICE_WHISPER', false),
    'preview_url' => env('VOICE_PREVIEW_URL'),
    'local' => env('VOICE_LOCAL', false),
    'key' => env('OPENAI_API_KEY'),
];
