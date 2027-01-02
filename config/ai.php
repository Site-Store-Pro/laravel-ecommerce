<?php

return [
    'ai_provider' => env('AI_PROVIDER'),
    'ai_provider_api_key' => env('AI_PROVIDER_API_KEY'),
    'ai_account_id' => env('AI_PROVIDER_ACCOUNT_ID'),
    'openai_api_key' => env('OPENAI_API_KEY'),
    'openai_content_model' => env('OPENAI_CONTENT_MODEL', 'gpt-5.4-nano'),
    'openai_translation_model' => env('OPENAI_TRANSLATION_MODEL', 'gpt-5.4-nano'),
    'openai_reasoning_effort' => env('OPENAI_REASONING_EFFORT', 'none'),
    'openai_kb_temperature' => (float) env('OPENAI_KB_TEMPERATURE', 0.15),
    'openai_content_temperature' => (float) env('OPENAI_CONTENT_TEMPERATURE', 0.25),
    'openai_translation_temperature' => (float) env('OPENAI_TRANSLATION_TEMPERATURE', 0.1),
];
