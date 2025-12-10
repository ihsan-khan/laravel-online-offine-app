<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use App\Models\SyncLog;
use App\Services\SyncService;

class RetryFailedSyncJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 5;
    public $timeout = 120;

    public function handle()
    {
        try {
            $failed = SyncLog::where('status', 'failed')->get();
            $service = app(SyncService::class);
            foreach ($failed as $log) {
                $result = $service->syncEntity($log->entity_type);
                Log::info('RetryFailedSyncJob progress', ['entity' => $log->entity_type, 'progress' => $result['progress'] ?? 0]);
            }
        } catch (\Exception $e) {
            Log::error('RetryFailedSyncJob error: ' . $e->getMessage());
            $this->fail($e);
        }
    }
}
