<?php

return [
    'host' => env('ELASTICSEARCH_PORT') && env('ELASTICSEARCH_SCHEME')
        ? env('ELASTICSEARCH_SCHEME').'://'.env('ELASTICSEARCH_HOST').':'.env('ELASTICSEARCH_PORT')
        : env('ELASTICSEARCH_HOST'),
    'user' => env('ELASTICSEARCH_USER'),
    'password' => env('ELASTICSEARCH_PASSWORD', env('ELASTICSEARCH_PASS')),
    'cloud_id' => env('ELASTICSEARCH_CLOUD_ID', env('ELASTICSEARCH_API_ID')),
    'api_key' => env('ELASTICSEARCH_API_KEY'),
    'ssl_verification' => env('ELASTICSEARCH_SSL_VERIFICATION', true),
    'queue' => [
        'timeout' => env('SCOUT_QUEUE_TIMEOUT'),
    ],
    'parallel' => [
        'chunks_per_range' => env('ELASTICSEARCH_PARALLEL_CHUNKS_PER_RANGE', 8),
    ],
    // Namespaces and directories that `scout:import`, `scout:flush` and
    // `scout:import:status` search for searchable models when no model is
    // given. Each key is the namespace of its directory, as in the psr-4
    // autoload section of composer.json, for example:
    // ['Domain\\' => base_path('src/Domain'), 'App\\' => app_path()]
    // The class names are built from the key and the file paths.
    // The application namespace and directory are searched when it is empty.
    // A non-empty list replaces them, so list the application namespace too.
    'searchable_namespaces' => [],
    'indices' => [
        'mappings' => [
            'default' => [
                'properties' => [
                    'id' => [
                        'type' => 'keyword',
                    ],
                ],
            ],
        ],
        'settings' => [
            'default' => [
                'number_of_shards' => 1,
                'number_of_replicas' => 0,
            ],
        ],
        // How long a deleted document's version is kept, so an import
        // write that arrives late cannot bring the document back. Applied
        // to every index the package creates, unless its settings define
        // gc_deletes. Set to null to keep Elasticsearch's default (60s).
        'gc_deletes' => '12h',
    ],
];
