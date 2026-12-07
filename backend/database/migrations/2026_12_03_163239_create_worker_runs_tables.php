<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('worker_runs', function (Blueprint $table) {
            $table->id();
            $table->string('source', 20)->default('manual');
            $table->unsignedSmallInteger('requested_count');
            $table->string('status', 30)->default('queued')->index();
            $table->unsignedSmallInteger('fetched_count')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('fetched_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();
        });

        Schema::create('worker_run_articles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('worker_run_id')->constrained()->cascadeOnDelete();
            $table->foreignId('article_id')->nullable()->constrained()->nullOnDelete();
            $table->string('source_url_hash', 64);
            $table->text('title');
            $table->json('payload');
            $table->string('status', 30)->default('queued');
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->text('message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
            $table->unique(['worker_run_id', 'source_url_hash']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('worker_run_articles');
        Schema::dropIfExists('worker_runs');
    }
};
