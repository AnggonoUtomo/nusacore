<?php

return [
    'ssr' => [
        'enabled' => (bool) env('INERTIA_SSR_ENABLED', true),
        'runtime' => 'node',
        'url' => env('INERTIA_SSR_URL', 'http://127.0.0.1:13715'),
        'timeout' => 3,
        'ensure_bundle_exists' => true,
        'throw_on_error' => (bool) env('INERTIA_SSR_THROW_ON_ERROR', false),
    ],
    // Inspeksi tidak menambah titik akhir atau merekam props.
    'devtools' => ['enabled' => false],
    'testing' => [
        'ensure_pages_exist' => true,
        'page_paths' => [resource_path('js/Pages')],
        'page_extensions' => ['tsx'],
    ],
];
