<?php

namespace App\Providers;

use App\Services\ArticleQuestionGenerator;
use App\Services\ArticleSimplifier;
use App\Services\News;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton('article_simplifier', ArticleSimplifier::class);
        $this->app->singleton('article_question_generator', ArticleQuestionGenerator::class);
        $this->app->singleton('news', News::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
