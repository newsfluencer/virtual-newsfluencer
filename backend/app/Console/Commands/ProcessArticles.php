<?php

namespace App\Console\Commands;

use App\Services\WorkerRuns;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('process:articles {--count= : Maximum number of articles (1–100)} {--queued : Fetch articles in the background} {--provider= : ollama, gemini, or fontys} {--model= : Model ID} {--retranslate : Replace existing A2 versions while preserving run previews}')]
#[Description('Import NewsAPI snippets and track Dutch A2 conversions')]
class ProcessArticles extends Command
{
    public function handle(WorkerRuns $runs): int
    {
        $count = $this->option('count') ?? min(100, max(1, config('services.news.page_size') * config('services.news.max_pages')));

        if (filter_var($count, FILTER_VALIDATE_INT) === false || $count < 1 || $count > 100) {
            $this->error('Choose an article count between 1 and 100.');

            return self::FAILURE;
        }

        $run = $runs->start((int) $count, 'scheduled', ! $this->option('queued'), $this->option('provider'), $this->option('model'), (bool) $this->option('retranslate'));
        $this->info("Run #{$run->id}: requested up to {$count} articles for import and A2 conversion.");

        return self::SUCCESS;
    }
}
