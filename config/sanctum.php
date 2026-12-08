<?php

return [
    // API eksternal hanya menerima Bearer; kuki Web tidak menjadi kredensial API.
    'routes' => false,
    'stateful' => [],
    'guard' => [],
    'expiration' => null,
];
