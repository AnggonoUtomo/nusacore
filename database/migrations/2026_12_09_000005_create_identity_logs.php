<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('login_logs', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('identifier_masked');
            $table->string('outcome', 20);
            $table->string('source', 20);
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 80)->nullable();
            $table->timestampTz('occurred_at');
            $table->jsonb('context')->nullable();
            $table->index(['user_id', 'occurred_at']);
        });
        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUlid('effective_actor_id')->nullable()->constrained('users')->nullOnDelete();
            // Referensi ditambahkan saat tabel VS-014 sudah tersedia.
            $table->ulid('impersonation_session_id')->nullable();
            $table->string('source', 20);
            $table->string('module', 80);
            $table->string('event', 80);
            $table->string('subject_type', 100);
            $table->string('subject_id', 64);
            $table->jsonb('old_values')->nullable();
            $table->jsonb('new_values')->nullable();
            $table->jsonb('context');
            $table->timestampTz('created_at');
            $table->index(['created_at', 'actor_id']);
            $table->index(['module', 'event', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('login_logs');
    }
};
