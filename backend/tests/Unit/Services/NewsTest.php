<?php

use App\Services\News;
use Illuminate\Support\Facades\Http;

it('requests dutch nos articles with the configured api key', function () {
    config([
        'services.news.base_url' => 'https://news.example.test',
        'services.news.api_key' => 'news-key',
    ]);

    Http::preventStrayRequests();
    Http::fake([
        'https://news.example.test/article/getArticles*' => Http::response([
            'articles' => [
                'results' => [
                    ['title' => 'Voorbeeldbericht'],
                ],
            ],
        ]),
    ]);

    $result = (new News)->getArticles();

    expect($result['articles']['results'][0]['title'])->toBe('Voorbeeldbericht');

    Http::assertSent(function ($request) {
        return str_starts_with($request->url(), 'https://news.example.test/article/getArticles')
            && $request['apiKey'] === 'news-key'
            && $request['lang'] === 'nld'
            && $request['sourceUri'] === 'nos.nl'
            && (int) $request['articlesCount'] === 10;
    });
});
