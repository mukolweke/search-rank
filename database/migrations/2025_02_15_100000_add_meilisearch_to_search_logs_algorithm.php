<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE search_logs MODIFY COLUMN algorithm ENUM('tfidf', 'bm25', 'meilisearch') NOT NULL DEFAULT 'tfidf'");
        } else {
            // SQLite: recreate table (cannot alter check constraint)
            Schema::rename('search_logs', 'search_logs_old');
            Schema::create('search_logs', function (Blueprint $table) {
                $table->id();
                $table->string('query', 255);
                $table->string('algorithm', 20)->default('tfidf');
                $table->unsignedInteger('results_count')->default(0);
                $table->decimal('execution_time_ms', 8, 2)->default(0);
                $table->timestamp('created_at')->useCurrent();
            });
            DB::statement('INSERT INTO search_logs (id, query, algorithm, results_count, execution_time_ms, created_at) SELECT id, query, algorithm, results_count, execution_time_ms, created_at FROM search_logs_old');
            Schema::drop('search_logs_old');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE search_logs MODIFY COLUMN algorithm ENUM('tfidf', 'bm25') NOT NULL DEFAULT 'tfidf'");
        } else {
            Schema::rename('search_logs', 'search_logs_old');
            Schema::create('search_logs', function (Blueprint $table) {
                $table->id();
                $table->string('query', 255);
                $table->enum('algorithm', ['tfidf', 'bm25']);
                $table->unsignedInteger('results_count')->default(0);
                $table->decimal('execution_time_ms', 8, 2)->default(0);
                $table->timestamp('created_at')->useCurrent();
            });
            DB::statement("INSERT INTO search_logs (id, query, algorithm, results_count, execution_time_ms, created_at) SELECT id, query, CASE WHEN algorithm = 'meilisearch' THEN 'tfidf' ELSE algorithm END, results_count, execution_time_ms, created_at FROM search_logs_old WHERE algorithm IN ('tfidf', 'bm25', 'meilisearch')");
            Schema::drop('search_logs_old');
        }
    }
};
