<?php

use App\Facades\News;
use App\Jobs\ProcessArticle;
use Illuminate\Support\Facades\Queue;

it('queues a job for every article from the news api', function () {
    Queue::fake([ProcessArticle::class]);

    News::shouldReceive('getArticles')
        ->once()
        ->andReturn([
            'articles' => [
                'results' => [
                    ['title' => 'Eerste bericht'],
                    ['title' => 'Tweede bericht'],
                ],
            ],
        ]);

    $this->artisan('process:articles')
        ->expectsOutput('Processing article: Eerste bericht')
        ->expectsOutput('Processing article: Tweede bericht')
        ->assertSuccessful();

    Queue::assertPushed(ProcessArticle::class, 2);
    Queue::assertPushed(ProcessArticle::class, function (ProcessArticle $job) {
        return (new ReflectionProperty($job, 'article'))->getValue($job)['title'] === 'Eerste bericht';
    });
});

it('queues nothing when the news api returns no articles', function () {
    Queue::fake([ProcessArticle::class]);

    News::shouldReceive('getArticles')
        ->once()
        ->andReturn([
            'articles' => [
                'results' => [],
            ],
        ]);

    $this->artisan('process:articles')->assertSuccessful();

    Queue::assertNothingPushed();
});
