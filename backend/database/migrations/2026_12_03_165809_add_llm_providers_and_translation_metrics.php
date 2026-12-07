<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('llm_providers', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->text('base_url')->nullable();
            $table->string('model')->nullable();
            $table->text('api_key')->nullable();
            $table->timestamps();
        });
        Schema::table('worker_runs', function (Blueprint $table) {
            $table->string('provider')->default('ollama');
            $table->string('model')->nullable();
            $table->boolean('retranslate')->default(false);
        });
        Schema::table('articles', function (Blueprint $table) {
            $table->string('translation_provider')->nullable();
            $table->string('translation_model')->nullable();
            $table->unsignedBigInteger('translation_duration_ms')->nullable();
        });
        Schema::table('worker_run_articles', function (Blueprint $table) {
            $table->timestamp('translation_started_at')->nullable();
            $table->unsignedBigInteger('translation_duration_ms')->nullable();
            $table->unsignedBigInteger('last_translation_duration_ms')->nullable();
            $table->text('a2_title')->nullable();
            $table->text('a2_body')->nullable();
            $table->string('a2_provider')->nullable();
            $table->string('a2_model')->nullable();
            $table->unsignedBigInteger('a2_duration_ms')->nullable();
        });

        DB::table('worker_run_articles')->whereNotNull('article_id')->whereIn('status', ['completed', 'skipped'])
            ->orderBy('id')->chunkById(500, function ($items): void {
                $articles = DB::table('articles')->whereIn('id', $items->pluck('article_id'))->get()->keyBy('id');
                foreach ($items as $item) {
                    $article = $articles->get($item->article_id);
                    if ($article !== null) {
                        DB::table('worker_run_articles')->where('id', $item->id)->update([
                            'a2_title' => $article->a2_title,
                            'a2_body' => $article->a2_body,
                        ]);
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::table('worker_run_articles', function (Blueprint $table) {
            $table->dropColumn(['translation_started_at', 'translation_duration_ms', 'last_translation_duration_ms', 'a2_title', 'a2_body', 'a2_provider', 'a2_model', 'a2_duration_ms']);
        });
        Schema::table('articles', function (Blueprint $table) {
            $table->dropColumn(['translation_provider', 'translation_model', 'translation_duration_ms']);
        });
        Schema::table('worker_runs', function (Blueprint $table) {
            $table->dropColumn(['provider', 'model', 'retranslate']);
        });
        Schema::dropIfExists('llm_providers');
    }
};
