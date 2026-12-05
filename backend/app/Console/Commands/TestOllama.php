<?php

namespace App\Console\Commands;

use App\Facades\ArticleSimplifier;
use App\Models\Article;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('test:ollama {article_id}')]
#[Description('Command description')]
class TestOllama extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $article = Article::find($this->argument('article_id'));

        ArticleSimplifier::run($article);

        $this->line($article->title, $article->body);
    }
}
