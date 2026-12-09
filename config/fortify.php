<?php

return [
    'guard' => 'web',
    'passwords' => 'users',
    'username' => 'email',
    'email' => 'email',
    'views' => true,
    'home' => '/dashboard',
    'lowercase_usernames' => true,
    'middleware' => ['web'],
    // Modul Identity mendaftarkan rute yang disetujui secara eksplisit.
    // 2FA/passkeys/reset/registrasi memerlukan cakupan dan integrasi tersendiri.
    'features' => [],
];
