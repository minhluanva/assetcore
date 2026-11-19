<?php

use Illuminate\Support\Facades\Schedule;

// Update asset statuses to Inactive when they reach retirement date
Schedule::command('assets:update-retired-status')
    ->daily()
    ->at('02:00')
    ->name('update-retired-assets-status')
    ->appendOutputTo(storage_path('logs/scheduler.log'))
    ->emailOutputOnFailure(['minhluan@vnmatsuya.com'])
    ->runInBackground();
// Notify managers about assets nearing retirement
Schedule::command('assetcore:check-lifecycle')
    ->daily()
    ->at('01:00')
    ->name('check-asset-lifecycle')
    ->appendOutputTo(storage_path('logs/scheduler.log'))
    ->runInBackground();

// Daily automated reminder for upcoming maintenance schedules
Schedule::command('maintenance:send-reminders')
    ->daily()
    ->at('07:30')
    ->name('send-maintenance-reminders')
    ->appendOutputTo(storage_path('logs/scheduler.log'))
    ->runInBackground();
