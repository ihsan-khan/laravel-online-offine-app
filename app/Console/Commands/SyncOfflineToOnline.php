<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\SyncService;

class SyncOfflineToOnline extends Command
{
    protected $signature = 'sync:offline-to-online';
    protected $description = 'Sync all pending offline (SQLite) data to online (MySQL) database.';

    public function handle()
    {
        $this->info('Starting offline-to-online sync...');
        $syncService = app(SyncService::class);
        $results = $syncService->syncAll();
        $this->info('Sync complete.');
        $this->line(print_r($results, true));
    }
}
