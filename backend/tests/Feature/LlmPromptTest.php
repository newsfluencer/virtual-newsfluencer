<?php

use App\Jobs\FetchArticles;
use App\Jobs\ProcessArticle;
use App\Models\LlmProvider;
use App\Models\WorkerRun;
use App\Models\WorkerRunArticle;
use App\Services\SimplifyArticle;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    config([
        'services.admin.access_key' => 'admin-key',
        'services.llm.provider' => 'ollama',
        'services.ollama.base_url' => 'http://llm:11434',
        'services.ollama.model' => 'gemma3:4b',
    ]);
    Http::preventStrayRequests();
});

it('exposes an editable built-in prompt and serves the prompt controls', function () {
    $this->getJson('/api/admin/worker/providers', ['X-Admin-Key' => 'admin-key'])->assertOk()
        ->assertJsonPath('built_in_prompt', SimplifyArticle::DEFAULT_PROMPT)
        ->assertJsonPath('providers.0.prompt', SimplifyArticle::DEFAULT_PROMPT);
    $this->get('/admin')->assertOk()->assertSee('LLM prompt for this run')->assertSee('Prompt used for this run')->assertSee('Default LLM prompt');
});

it('saves a provider default and copies it into new runs', function () {
    Queue::fake([FetchArticles::class]);
    $prompt = 'Schrijf in korte Nederlandse zinnen op A2-niveau.';

    $this->postJson('/api/admin/worker/providers/ollama', ['prompt' => $prompt], ['X-Admin-Key' => 'admin-key'])->assertOk()->assertJsonPath('providers.0.prompt', $prompt);
    $response = $this->postJson('/api/admin/worker/runs', ['article_count' => 1], ['X-Admin-Key' => 'admin-key'])->assertAccepted();

    $this->assertDatabaseHas('llm_providers', ['slug' => 'ollama', 'prompt' => $prompt]);
    $this->assertDatabaseHas('worker_runs', ['id' => $response->json('id'), 'prompt' => $prompt, 'system_prompt' => SimplifyArticle::systemPrompt($prompt)]);
    Queue::assertPushed(FetchArticles::class, 1);
});

it('applies a run override without changing the saved provider default', function () {
    LlmProvider::create(['slug' => 'ollama', 'prompt' => 'Provider default.']);
    Queue::fake([FetchArticles::class]);

    $response = $this->postJson('/api/admin/worker/runs', ['article_count' => 1, 'prompt' => 'Eenmalige instructies.'], ['X-Admin-Key' => 'admin-key'])->assertAccepted();

    $this->assertDatabaseHas('worker_runs', ['id' => $response->json('id'), 'prompt' => 'Eenmalige instructies.']);
    $this->assertDatabaseHas('llm_providers', ['slug' => 'ollama', 'prompt' => 'Provider default.']);
});

it('rejects empty or oversized prompts for both defaults and runs', function (mixed $prompt) {
    Queue::fake();

    $this->postJson('/api/admin/worker/runs', ['article_count' => 1, 'prompt' => $prompt], ['X-Admin-Key' => 'admin-key'])->assertUnprocessable()->assertJsonValidationErrors('prompt');
    $this->postJson('/api/admin/worker/providers/ollama', ['prompt' => $prompt], ['X-Admin-Key' => 'admin-key'])->assertUnprocessable()->assertJsonValidationErrors('prompt');

    Queue::assertNothingPushed();
    $this->assertDatabaseCount('worker_runs', 0);
    $this->assertDatabaseCount('llm_providers', 0);
})->with(['empty' => [''], 'whitespace' => ['   '], 'too long' => [str_repeat('a', 10001)]]);

it('keeps the queued prompt unchanged even if the provider default is edited later', function () {
    Queue::fake([FetchArticles::class]);
    $savedPrompt = 'Gebruik precies drie korte zinnen.';
    $response = $this->postJson('/api/admin/worker/runs', ['article_count' => 1, 'prompt' => $savedPrompt], ['X-Admin-Key' => 'admin-key'])->assertAccepted();
    LlmProvider::create(['slug' => 'ollama', 'prompt' => 'A different later default.']);
    $run = WorkerRun::findOrFail($response->json('id'));
    $run->update(['status' => 'translating', 'fetched_at' => now()]);
    $item = WorkerRunArticle::factory()->create(['worker_run_id' => $run->id]);
    Http::fake(['http://llm:11434/api/generate' => Http::response(['done' => true, 'response' => '{"title":"Een park","body":"Het park is open."}'])]);

    (new ProcessArticle($item->payload, $item->id))->handle(app(SimplifyArticle::class));

    Http::assertSent(fn (Request $request) => $request['system'] === SimplifyArticle::systemPrompt($savedPrompt));
    $this->getJson('/api/admin/worker?run_id='.$run->id, ['X-Admin-Key' => 'admin-key'])->assertOk()
        ->assertJsonPath('run.prompt', $savedPrompt)->assertJsonPath('run.system_prompt', SimplifyArticle::systemPrompt($savedPrompt));
});

it('sends the saved system prompt through every provider adapter', function (string $provider) {
    LlmProvider::factory()->create();
    LlmProvider::create(['slug' => 'gemini', 'api_key' => 'gemini-secret']);
    $systemPrompt = SimplifyArticle::systemPrompt('Herschrijf voor een Nederlandse A2-lezer.');
    Http::fake([
        'http://llm:11434/api/generate' => Http::response(['done' => true, 'response' => '{"title":"Park","body":"Een park."}']),
        'https://generativelanguage.googleapis.com/v1beta/models/test:generateContent' => Http::response(['candidates' => [['finishReason' => 'STOP', 'content' => ['parts' => [['text' => '{"title":"Park","body":"Een park."}']]]]]]),
        'https://llm.example.com/v1/chat/completions' => Http::response(['choices' => [['finish_reason' => 'stop', 'message' => ['content' => '{"title":"Park","body":"Een park."}']]]]),
    ]);

    app(SimplifyArticle::class)->simplify('Park', 'Een park.', $provider, 'test', $systemPrompt);

    Http::assertSent(fn (Request $request) => match ($provider) {
        'ollama' => $request['system'] === $systemPrompt,
        'gemini' => $request['systemInstruction']['parts'][0]['text'] === $systemPrompt,
        'fontys' => $request['messages'][0]['content'] === $systemPrompt,
    });
})->with(['ollama', 'gemini', 'fontys']);
