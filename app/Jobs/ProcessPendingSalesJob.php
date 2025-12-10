<?php

namespace App\Jobs;

use App\Services\SyncService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessPendingSalesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 5;
    public $timeout = 120;

    public function handle()
    {
        try {
            $service = app(SyncService::class);
            $result = $service->syncEntity(\App\Models\Sales::class);
            Log::info('ProcessPendingSalesJob progress', ['progress' => $result['progress'] ?? 0]);
        } catch (\Exception $e) {
            Log::error('ProcessPendingSalesJob error: ' . $e->getMessage());
            $this->fail($e);
        }
    }
}
