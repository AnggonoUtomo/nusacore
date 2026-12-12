<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('login_logs', function (Blueprint $table): void {
            $table->index(['occurred_at', 'id'], 'login_logs_time_id_index');
            $table->index(['outcome', 'occurred_at'], 'login_logs_outcome_time_index');
        });
    }

    public function down(): void
    {
        Schema::table('login_logs', function (Blueprint $table): void {
            $table->dropIndex('login_logs_time_id_index');
            $table->dropIndex('login_logs_outcome_time_index');
        });
    }
};
