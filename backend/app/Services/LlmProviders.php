<?php

namespace App\Services;

use App\Models\LlmProvider;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class LlmProviders
{
    public const LABELS = ['ollama' => 'Ollama (local)', 'gemini' => 'Google Gemini', 'fontys' => 'Fontys (OpenAI compatible)'];

    /** @return array{provider: string, base_url: string, model: string, api_key: string, prompt: string} */
    public function connection(string $provider): array
    {
        if (! array_key_exists($provider, self::LABELS)) {
            throw ValidationException::withMessages(['provider' => 'Select Ollama, Gemini, or Fontys.']);
        }

        $saved = LlmProvider::where('slug', $provider)->first();

        return [
            'provider' => $provider,
            'base_url' => $saved?->base_url ?? (string) config("services.{$provider}.base_url"),
            'prompt' => $saved?->prompt ?? SimplifyArticle::DEFAULT_PROMPT,
            'model' => $saved?->model ?? (string) config("services.{$provider}.model"),
            'api_key' => $saved?->api_key ?? (string) config("services.{$provider}.api_key"),
        ];
    }

    public function summaries(): array
    {
        $result = [];
        foreach (self::LABELS as $slug => $label) {
            $connection = $this->connection($slug);
            $result[] = [
                'id' => $slug,
                'label' => $label,
                'base_url' => $connection['base_url'],
                'model' => $connection['model'],
                'prompt' => $connection['prompt'],
                'has_api_key' => $connection['api_key'] !== '',
                'ready' => $connection['base_url'] !== '' && ($slug === 'ollama' || $connection['api_key'] !== ''),
            ];
        }

        return $result;
    }

    public function selection(string $provider, ?string $model): array
    {
        $connection = $this->connection($provider);
        $model = trim($model ?? $connection['model']);

        if (! preg_match('~^[a-zA-Z0-9][a-zA-Z0-9._:/-]{0,199}$~', $model)) {
            throw ValidationException::withMessages(['model' => 'Enter a valid model ID, for example the name shown by your provider.']);
        }
        if ($connection['base_url'] === '' || ($provider !== 'ollama' && $connection['api_key'] === '')) {
            throw ValidationException::withMessages(['provider' => 'Configure this provider’s base URL and API key before starting a run.']);
        }

        return ['provider' => $provider, 'model' => $model];
    }

    public function models(string $provider): array
    {
        $connection = $this->connection($provider);
        $url = rtrim($connection['base_url'], '/');
        if ($url === '' || ($provider !== 'ollama' && $connection['api_key'] === '')) {
            throw new RuntimeException('Configure this provider before loading its model list.');
        }

        $http = Http::acceptJson()->connectTimeout(5)->timeout(15)->withOptions(['allow_redirects' => false]);
        $models = [];
        $pageToken = null;
        for ($page = 0; $page < ($provider === 'gemini' ? 5 : 1); $page++) {
            $response = match ($provider) {
                'ollama' => $http->get($url.'/api/tags'),
                'gemini' => $http->withHeaders(['x-goog-api-key' => $connection['api_key']])->get($url.'/models', array_filter(['pageSize' => 100, 'pageToken' => $pageToken])),
                'fontys' => $http->withToken($connection['api_key'])->get($url.'/models'),
            };
            if (! $response->successful()) {
                throw new RuntimeException('The provider could not list models. Check its URL and key, or enter a model ID manually.');
            }
            $data = $response->json();
            foreach (($provider === 'fontys' ? $data['data'] ?? [] : $data['models'] ?? []) as $model) {
                if ($provider === 'gemini' && ! in_array('generateContent', $model['supportedGenerationMethods'] ?? [], true)) {
                    continue;
                }
                $name = $provider === 'fontys' ? ($model['id'] ?? null) : ($model['name'] ?? null);
                if (is_string($name)) {
                    $models[] = $provider === 'gemini' ? preg_replace('~^models/~', '', $name) : $name;
                }
            }
            $pageToken = $data['nextPageToken'] ?? null;
            if ($pageToken === null) {
                break;
            }
        }
        sort($models);

        return array_values(array_unique($models));
    }
}
