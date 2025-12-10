<?php

namespace App\Jobs;

use App\Services\SyncService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SyncInventoryJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 5;
    public $timeout = 120;

    public function handle()
    {
        try {
            $service = app(SyncService::class);
            $result = $service->syncEntity(\App\Models\Inventory::class);
            Log::info('SyncInventoryJob progress', ['progress' => $result['progress'] ?? 0]);
        } catch (\Exception $e) {
            Log::error('SyncInventoryJob error: ' . $e->getMessage());
            $this->fail($e);
        }
    }
}
