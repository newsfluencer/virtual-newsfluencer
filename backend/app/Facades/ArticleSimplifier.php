<?php

namespace App\Facades;

use App\Models\Article;
use Illuminate\Support\Facades\Facade;

/**
 * @method static mixed instructions()
 * @method static mixed run(Article $article)
 *
 * @see \App\Services\ArticleSimplifier
 */
class ArticleSimplifier extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'article_simplifier';
    }
}
