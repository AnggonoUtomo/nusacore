<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['permissions', 'roles'] as $name) {
            Schema::create($name, function (Blueprint $table): void {
                $table->ulid('id')->primary();
                $table->string('name');
                $table->string('guard_name');
                $table->timestamps();
                $table->unique(['name', 'guard_name']);
            });
        }
        foreach (['permissions' => 'permission_id', 'roles' => 'role_id'] as $name => $key) {
            Schema::create('model_has_'.$name, function (Blueprint $table) use ($name, $key): void {
                $table->foreignUlid($key)->constrained($name)->cascadeOnDelete();
                $table->string('model_type');
                $table->ulid('model_id');
                $table->index(['model_id', 'model_type']);
                $table->primary([$key, 'model_id', 'model_type']);
            });
        }
        Schema::create('role_has_permissions', function (Blueprint $table): void {
            $table->foreignUlid('permission_id')->constrained('permissions')->cascadeOnDelete();
            $table->foreignUlid('role_id')->constrained('roles')->cascadeOnDelete();
            $table->primary(['permission_id', 'role_id']);
        });
    }

    public function down(): void
    {
        foreach (['role_has_permissions', 'model_has_roles', 'model_has_permissions', 'roles', 'permissions'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
