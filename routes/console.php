<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Modules\Leads\Models\Lead;
use Modules\Leads\Services\TelecallerService;



Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('leads:auto-allocate {--count=0 : Number of leads to allocate (0 for all unallocated)}', function () {
    $this->info('Starting round-robin lead allocation (10K max bucket)...');
    $count = (int) $this->option('count');
    if ($count <= 0) {
        $count = Lead::where(function ($q) {
            $q->whereNull('empcode')->orWhere('empcode', '0');
        })->count();
    }
    
    if ($count <= 0) {
        $this->comment('No unallocated leads found in queue.');
        return 0;
    }

    $res = TelecallerService::autoAllocateRoundRobin($count, 'CLI_SCHEDULER');
    if ($res['success']) {
        $this->info($res['message']);
        return 0;
    } else {
        $this->error($res['message']);
        return 1;
    }
})->purpose('Auto-allocate unallocated leads across telecallers in ASC round-robin sequence (10K bucket cap)');
