<?php

use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

// Hanya ringkasan dan sidik satu arah; tidak menulis kredensial atau isi log.
require __DIR__.'/../../../../vendor/autoload.php';
$app = require __DIR__.'/../../../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$mode = $argv[1] ?? 'before';
$path = __DIR__.'/DATA_BEFORE.json';
$baseline = $mode === 'before' ? null : json_decode(file_get_contents($path), true);
$result = ['environment' => app()->environment(), 'database' => DB::connection()->getDatabaseName(), 'counts' => []];
foreach (['migrations', 'users', 'roles', 'permissions', 'user_preferences', 'notifications', 'saved_table_views', 'personal_access_tokens', 'media', 'audit_logs', 'login_logs', 'jobs', 'failed_jobs', 'global_settings', 'impersonation_sessions'] as $table) {
    if (Schema::hasTable($table)) {
        $result['counts'][$table] = DB::table($table)->count();
    }
}
$result['user_status_counts'] = ['active' => User::where('is_active', true)->count(), 'inactive' => User::where('is_active', false)->count(), 'deleted' => User::onlyTrashed()->count()];
$result['env_digest'] = hash_file('sha256', base_path('.env'));
$demo = User::where('email', 'demo@nusacore.test')->firstOrFail();
$result['demo_identity_state'] = ['name_is_original' => $demo->name === 'Raka Pratama', 'email_is_original' => $demo->email === 'demo@nusacore.test', 'is_active' => $demo->is_active, 'password_matches_private_configuration' => Hash::check(env('NUSACORE_DEMO_PASSWORD'), $demo->password)];
$result['recent_audit_structure'] = DB::table('audit_logs')->orderByDesc('created_at')->limit(4)->get(['event', 'source', 'created_at', 'new_values'])->map(fn ($event) => ['event' => $event->event, 'source' => $event->source, 'created_at' => $event->created_at, 'changed_fields' => array_keys(json_decode($event->new_values ?? '{}', true) ?? [])]);
$result['existing_account_digest'] = hash('sha256', json_encode($demo->only('id', 'name', 'email', 'password', 'remember_token', 'is_active', 'deleted_at', 'email_verified_at')));
$result['preferences_digest'] = hash('sha256', json_encode(DB::table('user_preferences')->orderBy('id')->get()));
$result['preference_values'] = DB::table('user_preferences')->first(['theme', 'accent', 'sidebar_collapsed']);
$result['notifications_digest'] = hash('sha256', json_encode(DB::table('notifications')->orderBy('id')->get()));
foreach (['audit_logs', 'login_logs'] as $table) {
    $max = $baseline[$table]['max_id'] ?? DB::table($table)->max('id');
    $result[$table] = ['max_id' => $max, 'digest' => hash('sha256', json_encode(DB::table($table)->where('id', '<=', $max)->orderBy('id')->get()))];
}
if ($baseline) {
    $result['preserved'] = [];
    foreach (['env_digest', 'existing_account_digest', 'preferences_digest', 'notifications_digest', 'audit_logs', 'login_logs'] as $key) {
        $result['preserved'][$key] = $result[$key] === $baseline[$key];
    }
}
$testing = config('database.connections.pgsql');
$testing['database'] = 'nusacore_testing';
config(['database.connections.task019_verification' => $testing]);
$result['testing_counts'] = [];
foreach (['users', 'roles', 'permissions', 'audit_logs', 'media', 'saved_table_views', 'personal_access_tokens', 'global_settings', 'impersonation_sessions'] as $table) {
    $result['testing_counts'][$table] = DB::connection('task019_verification')->table($table)->count();
}
file_put_contents(__DIR__.'/DATA_'.strtoupper($mode).'.json', json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)."\n");
echo json_encode(['counts' => $result['counts'], 'preserved' => $result['preserved'] ?? null], JSON_UNESCAPED_UNICODE)."\n";
