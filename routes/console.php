<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Close attendance left open by sessions that expired without the user
// ever coming back, so their Time Out is their last activity.
Schedule::call(fn () => app(\App\Services\AttendanceService::class)->closeIdle())
    ->everyFiveMinutes()
    ->name('attendance:close-idle')
    ->withoutOverlapping();

// Contract Renewal Reminder - tell the Account Manager 6 months before
// a lead's Contract End Date (CED), by email and in the portal.
Artisan::command('contracts:renewal-reminders', function () {
    $sent = app(\App\Services\ContractRenewalReminderService::class)->sendDue();
    $this->info("Contract renewal reminders sent: {$sent}");
})->purpose('Remind Account Managers of contracts ending in 6 months');

Schedule::command('contracts:renewal-reminders')
    ->dailyAt('09:00')
    ->name('contracts:renewal-reminders')
    ->withoutOverlapping();

// Next Review Period (NFS) - on the review date, remind the user who set
// it, by email and in the portal.
Artisan::command('leads:next-review-reminders', function () {
    $sent = app(\App\Services\NextReviewReminderService::class)->sendDue();
    $this->info("Next review reminders sent: {$sent}");
})->purpose('Remind users of NFS leads due for their next review');

Schedule::command('leads:next-review-reminders')
    ->dailyAt('09:00')
    ->name('leads:next-review-reminders')
    ->withoutOverlapping();
