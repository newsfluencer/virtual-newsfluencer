<?php

use App\Http\Middleware\EnsureApiKeyIsValid;
use Illuminate\Http\Request;

it('returns 401 when the api key is missing', function () {
    config(['services.api.access_key' => 'secret-key']);

    $request = Request::create('/api/articles', 'GET');
    $response = (new EnsureApiKeyIsValid)->handle($request, fn () => response()->json(['ok' => true]));

    expect($response->getStatusCode())->toBe(401)
        ->and($response->getData(true))->toBe(['message' => 'Unauthorized.']);
});

it('returns 401 when the api key is wrong', function () {
    config(['services.api.access_key' => 'secret-key']);

    $request = Request::create('/api/articles', 'GET');
    $request->headers->set('X-Api-Key', 'wrong-key');

    $response = (new EnsureApiKeyIsValid)->handle($request, fn () => response()->json(['ok' => true]));

    expect($response->getStatusCode())->toBe(401)
        ->and($response->getData(true))->toBe(['message' => 'Unauthorized.']);
});

it('returns 401 when no api key is configured', function () {
    config(['services.api.access_key' => '']);

    $request = Request::create('/api/articles', 'GET');
    $request->headers->set('X-Api-Key', '');

    $response = (new EnsureApiKeyIsValid)->handle($request, fn () => response()->json(['ok' => true]));

    expect($response->getStatusCode())->toBe(401);
});

it('lets the request continue when the api key matches', function () {
    config(['services.api.access_key' => 'secret-key']);

    $request = Request::create('/api/articles', 'GET');
    $request->headers->set('X-Api-Key', 'secret-key');

    $response = (new EnsureApiKeyIsValid)->handle($request, fn () => response()->json(['ok' => true]));

    expect($response->getStatusCode())->toBe(200)
        ->and($response->getData(true))->toBe(['ok' => true]);
});
