<?php

return [
    // Web memakai sesi Laravel; API eksternal disiapkan pada VS-002.
    'routes' => false,
    'stateful' => [],
    'guard' => ['web'],
    'expiration' => null,
];
