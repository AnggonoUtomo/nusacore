<?php

namespace Tests\Feature;

use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Permission;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;
use App\Modules\System\UserManagement\Application\Actions\CreateFirstAdministrator;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Console\Command;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class FoundationDatabaseTest extends TestCase
{
    use DatabaseTransactions;

    public function test_ulid_roles_permissions_and_sanctum_tokens_persist_and_resolve(): void
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'operator-uji', 'guard_name' => 'web']);
        $permission = Permission::create(['name' => 'system.foundation.view', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user->assignRole($role);
        $user->givePermissionTo($permission);

        foreach ([$user, $role, $permission] as $model) {
            $this->assertTrue(Str::isUlid($model->getKey()));
        }
        $this->assertTrue($user->can('system.foundation.view'));
        $this->assertDatabaseHas('model_has_roles', ['model_id' => $user->id, 'role_id' => $role->id, 'model_type' => 'user']);
        $this->assertDatabaseHas('model_has_permissions', ['model_id' => $user->id, 'permission_id' => $permission->id]);
        $this->assertDatabaseHas('role_has_permissions', ['permission_id' => $permission->id, 'role_id' => $role->id]);

        $token = $user->createToken('Verifikasi lokal', ['foundation:read']);
        $this->assertSame($user->id, $token->accessToken->fresh()->tokenable->id);
        $this->assertSame('user', $token->accessToken->tokenable_type);
        $this->assertNotSame($token->plainTextToken, $token->accessToken->token);
        $this->assertSame(64, strlen($token->accessToken->token));
        $this->assertArrayNotHasKey('password', $user->toArray());
        $this->assertArrayNotHasKey('remember_token', $user->toArray());

        $user->forceFill(['is_active' => false])->save();
        $this->assertFalse($user->can('system.foundation.view'));
        $user->forceFill(['is_active' => true])->save();
        $user->delete();
        $this->assertFalse($user->can('system.foundation.view'));
    }

    public function test_initial_role_is_idempotent_and_does_not_create_accounts(): void
    {
        $before = User::count();
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);
        $this->assertSame(1, Role::where('name', 'super-admin')->where('guard_name', 'web')->count());
        $this->assertSame($before, User::count());
    }

    public function test_first_administrator_is_created_once_without_overwriting_credentials(): void
    {
        $action = app(CreateFirstAdministrator::class);
        $password = 'Aa1!'.Str::random(24);
        $first = $action(['name' => ' Administrator Lokal ', 'email' => ' ADMIN@EXAMPLE.TEST ', 'password' => $password]);
        $this->assertNotNull($first);
        $this->assertTrue($first->hasRole('super-system'));
        $this->assertFalse($first->hasRole('super-admin'));
        $this->assertTrue(Hash::check($password, $first->password));
        $this->assertSame('admin@example.test', $first->email);
        $this->assertSame('Administrator Lokal', $first->name);
        $this->assertNull($action(['name' => 'Tidak dibuat', 'email' => 'other@example.test', 'password' => Str::random(32)]));
        $this->assertSame(1, User::count());
        $this->assertTrue(Hash::check($password, $first->fresh()->password));
    }

    public function test_check_and_cancellation_do_not_change_data_or_configuration(): void
    {
        $tables = ['users', 'roles', 'permissions', 'personal_access_tokens', 'migrations'];
        $before = collect($tables)->mapWithKeys(fn ($table) => [$table => DB::table($table)->count()])->all();
        $files = [base_path('.env'), base_path('nusacore.json'), base_path('composer.lock')];
        $hashes = array_map('hash_file', array_fill(0, count($files), 'sha256'), $files);

        $this->artisan('nusacore:setup', ['--check' => true])->assertSuccessful();
        $this->artisan('nusacore:setup')
            ->expectsConfirmation('Jalankan migrasi yang tertunda pada basis data terkonfigurasi?', 'no')
            ->expectsOutputToContain('Pemasangan dibatalkan')
            ->assertSuccessful();

        $this->assertSame($before, collect($tables)->mapWithKeys(fn ($table) => [$table => DB::table($table)->count()])->all());
        $this->assertSame($hashes, array_map('hash_file', array_fill(0, count($files), 'sha256'), $files));
    }

    public function test_setup_can_finish_migrations_without_creating_an_unapproved_admin(): void
    {
        $this->artisan('nusacore:setup')
            ->expectsConfirmation('Jalankan migrasi yang tertunda pada basis data terkonfigurasi?', 'yes')
            ->expectsConfirmation('Buat administrator pertama?', 'no')
            ->expectsOutputToContain('Pembuatan administrator belum dilakukan')
            ->assertSuccessful();
        $this->assertSame(0, User::count());
        $this->assertSame(1, Role::where('name', 'super-admin')->count());
    }

    public function test_setup_creates_an_admin_from_secret_input_and_preserves_it_on_repeat(): void
    {
        $password = 'Aa1!'.Str::random(24);
        $this->artisan('nusacore:setup')
            ->expectsConfirmation('Jalankan migrasi yang tertunda pada basis data terkonfigurasi?', 'yes')
            ->expectsConfirmation('Buat administrator pertama?', 'yes')
            ->expectsQuestion('Nama administrator', 'Administrator Uji')
            ->expectsQuestion('Email administrator', 'admin@example.test')
            ->expectsQuestion('Kata sandi minimal 12 karakter, huruf besar/kecil, angka, dan simbol', $password)
            ->expectsOutputToContain('Administrator pertama berhasil dibuat')
            ->assertSuccessful();
        $hash = User::firstOrFail()->password;
        $this->artisan('nusacore:setup')
            ->expectsConfirmation('Jalankan migrasi yang tertunda pada basis data terkonfigurasi?', 'yes')
            ->expectsOutputToContain('Administrator valid sudah tersedia')
            ->assertSuccessful();
        $this->assertSame(1, User::count());
        $this->assertSame($hash, User::firstOrFail()->password);
    }

    public function test_migration_failure_stops_setup_before_admin_creation(): void
    {
        $command = new class extends Command
        {
            protected $signature = 'migrate {--force}';

            public function handle(): int
            {
                return self::FAILURE;
            }
        };
        $this->app->make(Kernel::class)->registerCommand($command);
        $this->artisan('nusacore:setup')
            ->expectsConfirmation('Jalankan migrasi yang tertunda pada basis data terkonfigurasi?', 'yes')
            ->expectsOutputToContain('Tahap migrasi gagal')
            ->assertFailed();
        $this->assertSame(0, User::count());
    }
}
