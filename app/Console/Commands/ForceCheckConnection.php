<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\ConnectionService;

class ForceCheckConnection extends Command
{
    protected $signature = 'connection:force-check';
    protected $description = 'Force a connectivity check and log the result';

    public function handle(ConnectionService $service)
    {
        $result = $service->forceCheck();
        $this->info('forceCheck result: ' . ($result ? 'ONLINE' : 'OFFLINE'));
    }
}
