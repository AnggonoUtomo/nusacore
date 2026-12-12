<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('impersonation_sessions', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('original_actor_id')->constrained('users')->restrictOnDelete();
            $table->foreignUlid('target_user_id')->constrained('users')->restrictOnDelete();
            $table->text('reason');
            $table->timestampTz('started_at');
            $table->timestampTz('expires_at')->index();
            $table->timestampTz('ended_at')->nullable();
            $table->string('ended_reason', 40)->nullable();
            $table->jsonb('client_context');
            $table->index(['original_actor_id', 'ended_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('impersonation_sessions');
    }
};
