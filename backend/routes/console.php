<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('process:articles --queued')
    ->cron(config('services.news.schedule'))
    ->timezone(config('services.news.timezone'))
    ->withoutOverlapping();
