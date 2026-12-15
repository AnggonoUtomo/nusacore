<?php

return [
    // Set only on deployments using the supplied systemd unit pattern.
    'service_unit' => env('RUNTIME_SERVICE_UNIT'),
];
