<?php

use App\Http\Resources\ArticleResource;
use App\Models\Article;
use Illuminate\Http\Request;

it('exposes the stored article fields', function () {
    $article = Article::factory()->make([
        'title' => 'Korte titel',
        'body' => 'Korte tekst',
        'url' => 'https://nos.nl/artikel/1',
        'source_title' => 'NOS',
        'image' => 'foto.jpg',
        'published_at' => '2026-11-30 09:00:00',
    ]);
    $article->id = 7;

    $data = (new ArticleResource($article))->toArray(Request::create('/api/articles/7'));

    expect($data)
        ->toHaveKey('id', 7)
        ->toHaveKey('title', 'Korte titel')
        ->toHaveKey('body', 'Korte tekst')
        ->toHaveKey('url', 'https://nos.nl/artikel/1')
        ->toHaveKey('source_title', 'NOS')
        ->toHaveKey('image', 'foto.jpg');
});
