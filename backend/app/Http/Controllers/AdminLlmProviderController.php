<?php

namespace App\Http\Controllers;

use App\Models\LlmProvider;
use App\Models\WorkerRun;
use App\Services\LlmProviders;
use App\Services\SimplifyArticle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use Throwable;

class AdminLlmProviderController extends Controller
{
    public function index(LlmProviders $providers): JsonResponse
    {
        return response()->json(['providers' => $providers->summaries(), 'default_provider' => config('services.llm.provider', 'ollama'), 'built_in_prompt' => SimplifyArticle::DEFAULT_PROMPT]);
    }

    public function update(Request $request, string $provider, LlmProviders $providers): JsonResponse
    {
        abort_unless(array_key_exists($provider, LlmProviders::LABELS), 404);
        $data = $request->validate([
            'model' => ['nullable', 'string', 'max:200', 'regex:~^[a-zA-Z0-9][a-zA-Z0-9._:/-]*$~'],
            'base_url' => ['sometimes', 'nullable', 'url:https', 'max:1000'],
            'api_key' => ['sometimes', 'nullable', 'string', 'max:4000', 'not_regex:/[\r\n]/'],
            'clear_key' => ['sometimes', 'boolean'],
            'prompt' => ['sometimes', 'required', 'string', 'max:10000'],
        ]);
        if (! empty($data['base_url'])) {
            $parts = parse_url($data['base_url']);
            if (isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) {
                throw ValidationException::withMessages(['base_url' => 'Use an HTTPS API base URL without credentials, query parameters, or a fragment.']);
            }
        }

        return Cache::lock('worker-run-start', 10)->block(3, function () use ($data, $provider, $providers): JsonResponse {
            if (WorkerRun::where('provider', $provider)->whereIn('status', WorkerRun::ACTIVE_STATUSES)->exists()) {
                return response()->json(['message' => 'Wait until this provider’s active run finishes before changing its settings.'], 409);
            }
            $saved = LlmProvider::firstOrNew(['slug' => $provider]);
            $saved->model = $data['model'] ?? $saved->model;
            if (array_key_exists('prompt', $data)) {
                $saved->prompt = trim($data['prompt']);
            }
            if ($provider === 'fontys' && array_key_exists('base_url', $data)) {
                $saved->base_url = rtrim($data['base_url'] ?? '', '/');
            }
            if (($data['clear_key'] ?? false) && $provider !== 'ollama') {
                $saved->api_key = '';
            } elseif (! empty($data['api_key']) && $provider !== 'ollama') {
                $saved->api_key = $data['api_key'];
            }
            $saved->save();
            Cache::forget('llm-models-'.$provider);

            return response()->json(['providers' => $providers->summaries(), 'message' => 'Provider settings saved.']);
        });
    }

    public function models(string $provider, LlmProviders $providers): JsonResponse
    {
        abort_unless(array_key_exists($provider, LlmProviders::LABELS), 404);
        try {
            $models = Cache::remember('llm-models-'.$provider, 60, fn () => $providers->models($provider));
        } catch (Throwable) {
            return response()->json(['message' => 'Could not load models. Check the provider configuration, or enter a model ID manually.'], 502);
        }

        return response()->json(['models' => $models]);
    }
}
