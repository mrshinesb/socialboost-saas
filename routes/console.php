<?php

use App\Models\ProfileVisit;
use App\Services\AccountDeletion;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('model:prune', ['--model' => [ProfileVisit::class]])->daily();
Schedule::call(fn () => app(AccountDeletion::class)->purgeFiles())
    ->name('cloudfolio-account-deletion-files')->everyFifteenMinutes()->withoutOverlapping();
