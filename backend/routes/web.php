<?php

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->withoutMiddleware('web');
Route::get('/admin', function (): Response {
    return response()->view('admin.worker')->withHeaders([
        'Cache-Control' => 'no-store, private',
        'X-Frame-Options' => 'DENY',
        'Referrer-Policy' => 'same-origin',
        'Content-Security-Policy' => "default-src 'self'; style-src 'self'; script-src 'self'; connect-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'",
    ]);
})->withoutMiddleware('web')->name('admin.worker');
