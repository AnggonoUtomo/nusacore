<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saved_table_views', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('owner_user_id')->constrained('users')->restrictOnDelete();
            $table->string('table_id', 100);
            $table->string('name', 80);
            $table->string('visibility', 20)->default('private');
            $table->jsonb('definition');
            $table->boolean('is_default')->default(false);
            $table->timestamps();
            $table->unique(['owner_user_id', 'table_id', 'name']);
            $table->index(['owner_user_id', 'table_id']);
        });
        DB::statement('CREATE UNIQUE INDEX saved_table_views_one_default ON saved_table_views (owner_user_id, table_id) WHERE is_default = true');
        DB::statement("ALTER TABLE saved_table_views ADD CONSTRAINT saved_table_views_private CHECK (visibility = 'private')");
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_table_views');
    }
};
