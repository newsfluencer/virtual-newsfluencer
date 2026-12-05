<?php

namespace App\Console\Commands;

use Cloudstudio\Ollama\Facades\Ollama;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('test:ollama')]
#[Description('Command description')]
class TestOllama extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $response = Ollama::agent('You are a helpful assistant.')
            ->prompt('Explain quantum computing in simple terms')
            ->ask();

        $this->line($response['response']);
    }
}
