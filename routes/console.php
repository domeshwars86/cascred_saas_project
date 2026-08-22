<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Overdue detection/penalty charging needs to run once a day, not on every
// page load - see MarkOverdueInstallmentsAction for the actual rules
// (docs/domains/loan-emi-calculation.md #8-9). withoutOverlapping() guards
// against a slow run still executing when the next day's run fires.
Schedule::command('loans:mark-overdue')->daily()->withoutOverlapping();
