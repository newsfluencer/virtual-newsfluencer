<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminKeyIsValid
{
    public function handle(Request $request, Closure $next): Response
    {
        $key = (string) config('services.admin.access_key');
        $provided = (string) $request->header('X-Admin-Key');

        if ($key === '' || ! hash_equals($key, $provided)) {
            return response()->json(['message' => 'Invalid admin key.'], 401);
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
