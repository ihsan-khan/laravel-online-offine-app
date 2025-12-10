<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Jobs\SyncDataJob;
use App\Models\User;

class ScheduledSync extends Command
{
    protected $signature = 'sync:scheduled';
    protected $description = 'Run scheduled sync for offline/online data';

    public function handle()
    {
        // Dispatch sync job for User model (extend for other models)
        SyncDataJob::dispatch(User::class);
        $this->info('Scheduled sync dispatched.');
    }
}
