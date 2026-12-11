<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('leads:auto-allocate {--count=100 : Fixed number of leads to allocate per run (0 for all unallocated)} {--wait-minutes=120 : Minimum waiting period in minutes before a lead can be auto-allocated (0 for no wait)}', function () {
    $this->info('Starting round-robin lead allocation...');
    $requestedCount = (int) $this->option('count');
    $waitMinutes = max(0, (int) $this->option('wait-minutes'));
    $cutoff = $waitMinutes > 0 ? now()->subMinutes($waitMinutes) : null;

    $unallocatedQuery = \Modules\Leads\Models\Lead::where(function ($q) {
        $q->whereNull('empcode')->orWhere('empcode', '0');
    });
    if ($cutoff !== null) {
        $unallocatedQuery->where('log_timestamp', '<=', $cutoff);
    }
    $unallocatedCount = $unallocatedQuery->count();

    if ($unallocatedCount <= 0) {
        $this->comment('No eligible unallocated leads found in queue.');
        return 0;
    }

    $count = $requestedCount > 0 ? min($requestedCount, $unallocatedCount) : $unallocatedCount;

    $res = \Modules\Leads\Services\TelecallerService::autoAllocateRoundRobin(
        $count,
        'CLI_SCHEDULER',
        '127.0.0.1',
        $waitMinutes > 0 ? $waitMinutes : null
    );
    if ($res['success']) {
        $this->info($res['message']);
        return 0;
    } else {
        $this->error($res['message']);
        return 1;
    }
})->purpose('Auto-allocate a fixed batch of unallocated leads across telecallers in ASC round-robin sequence');

Schedule::command('leads:auto-allocate --count=100 --wait-minutes=120')
    ->everyFifteenMinutes()
    ->withoutOverlapping();
