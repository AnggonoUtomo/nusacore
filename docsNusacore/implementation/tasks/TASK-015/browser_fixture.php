<?php

use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../../../vendor/autoload.php';
$app = require __DIR__.'/../../../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$user = User::where('email', 'contoh.pengguna.1@nusacore.test')->where('is_active', false)->doesntHave('roles')->firstOrFail();
$record = ['id' => $user->id, 'name' => $user->name, 'inactive' => ! $user->is_active, 'identity_digest' => hash('sha256', json_encode($user->only(['id','name','email','password','remember_token','is_active','deleted_at'])))];
$mode = $argv[1] ?? 'before';
if ($mode === 'after') {
    $before = json_decode(file_get_contents(__DIR__.'/FIXTURE_BEFORE.json'), true);
    $record['identity_restored'] = $before === $record;
}
file_put_contents(__DIR__.'/FIXTURE_'.strtoupper($mode).'.json', json_encode($record, JSON_PRETTY_PRINT));
echo json_encode(['id' => $record['id'], 'inactive' => $record['inactive'], 'identity_restored' => $record['identity_restored'] ?? null]);
