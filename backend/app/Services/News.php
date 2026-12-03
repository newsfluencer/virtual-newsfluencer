<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class News
{
    /** @return array<int, array<string, mixed>> */
    public function getArticles(?int $limit = null): array
    {
        $apiKey = config('services.news.api_key');

        if (! is_string($apiKey) || trim($apiKey) === '') {
            throw new RuntimeException('Set NEWS_API_KEY before importing articles.');
        }

        $until = now()->utc()->subHours(max(0, config('services.news.delay_hours')));
        $from = $until->copy()->subHours(max(1, config('services.news.lookback_hours')));
        $pageSize = max(1, min(100, config('services.news.page_size'), $limit ?? 100));
        $maxPages = $limit === null
            ? max(1, config('services.news.max_pages'))
            : (int) ceil($limit / $pageSize);
        $articles = [];

        for ($page = 1; $page <= $maxPages; $page++) {
            $response = Http::acceptJson()
                ->withHeaders(['X-Api-Key' => $apiKey])
                ->connectTimeout(10)
                ->timeout(30)
                ->get(rtrim(config('services.news.base_url'), '/').'/everything', [
                    'q' => config('services.news.query'),
                    'language' => config('services.news.language'),
                    'sortBy' => 'publishedAt',
                    'from' => $from->toIso8601String(),
                    'to' => $until->toIso8601String(),
                    'pageSize' => $pageSize,
                    'page' => $page,
                ])->throw()->json();

            if (($response['status'] ?? null) !== 'ok' || ! is_array($response['articles'] ?? null)) {
                throw new RuntimeException('NewsAPI returned an invalid response.');
            }

            array_push($articles, ...$response['articles']);

            if (count($response['articles']) < $pageSize || $page * $pageSize >= ($response['totalResults'] ?? 0)) {
                break;
            }
        }

        return $limit === null ? $articles : array_slice($articles, 0, $limit);
    }
}
