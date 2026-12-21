<?php

declare(strict_types=1);

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function (): void {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('school:backup --keep-days=14')
    ->dailyAt('02:30')
    ->timezone('Europe/Berlin')
    ->withoutOverlapping();

Schedule::command('media-library:clean')
    ->weeklyOn(0, '03:15')
    ->timezone('Europe/Berlin')
    ->withoutOverlapping();
