<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Long-lived Instagram tokens expire after 60 days; refresh daily so the bot
// never goes dark because of a lapsed credential.
Schedule::command('instagram:refresh-tokens')
    ->dailyAt('03:15')
    ->withoutOverlapping();

// Assistant retention: public visitor threads are not kept forever.
Schedule::command('assistant:prune-conversations')
    ->dailyAt('04:15')
    ->withoutOverlapping();

// Error monitoring retention: keeps the panel useful without letting the
// table grow forever. The window is editable in the monitoring settings.
Schedule::command('errors:prune')
    ->dailyAt('03:45')
    ->withoutOverlapping();
