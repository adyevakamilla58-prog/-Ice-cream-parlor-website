<?php

return [
    'type' => 'static',

    // Базовая информация
    'title' => 'Sweet Bear API',
    'description' => 'API для интернет-магазина мороженого Sweet Bear',

    // URL API
    'base_url' => 'http://localhost:8000',

    // Роуты для документирования
    'routes' => [
        [
            'match' => [
                'prefixes' => ['api/*'],
                'domains'  => ['*'],
            ],
            'include' => ['*'],
            'exclude' => [

            ],
            'apply' => [
                'headers' => [
                    'Content-Type' => 'application/json',
                    'Accept'       => 'application/json',
                ],
            ],
        ],
    ],

    // Аутентификация
    'auth' => [
        'enabled' => true,
        'default' => false,
        'in' => 'bearer',
        'name' => 'Authorization',
        'use_value' => env('SCRIBE_AUTH_VALUE', 'Bearer YOUR-TOKEN'),
        'prefix' => 'Bearer',
        'extra_info' => 'You can retrieve your token by logging in via /api/login.',
    ],

    // Стратегии извлечения данных
    'strategies' => [
        'metadata' => [
            \Knuckles\Scribe\Extracting\Strategies\Metadata\GetFromDocBlocks::class,
        ],
        'urlParameters' => [
            \Knuckles\Scribe\Extracting\Strategies\UrlParameters\GetFromLaravelAPI::class,
            \Knuckles\Scribe\Extracting\Strategies\UrlParameters\GetFromUrlParamTag::class,
        ],
        'queryParameters' => [
            \Knuckles\Scribe\Extracting\Strategies\QueryParameters\GetFromFormRequest::class,
            \Knuckles\Scribe\Extracting\Strategies\QueryParameters\GetFromQueryParamTag::class,
        ],
        'headers' => [
            \Knuckles\Scribe\Extracting\Strategies\Headers\GetFromHeaderTag::class,
        ],
        'bodyParameters' => [
            \Knuckles\Scribe\Extracting\Strategies\BodyParameters\GetFromFormRequest::class,
            \Knuckles\Scribe\Extracting\Strategies\BodyParameters\GetFromBodyParamTag::class,
        ],
        'responses' => [
            \Knuckles\Scribe\Extracting\Strategies\Responses\UseResponseTag::class,
            \Knuckles\Scribe\Extracting\Strategies\Responses\UseResponseFileTag::class,
            \Knuckles\Scribe\Extracting\Strategies\Responses\UseTransformerTags::class,
        ],
    ],

    // Генерация
    'fractal' => [
        'serializer' => null,
    ],

    // UI
    'theme' => 'default',

    // Экспорт
    'postman' => [
        'enabled' => true,
        'overrides' => [],
    ],

    'openapi' => [
        'enabled' => true,
        'overrides' => [],
    ],


    // Генерация ответов
    'responses' => [
        'response_calls' => [
            'enabled' => false,
        ],
    ],
];
