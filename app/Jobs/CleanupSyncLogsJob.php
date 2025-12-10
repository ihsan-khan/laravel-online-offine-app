<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use App\Models\SyncLog;

class CleanupSyncLogsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $timeout = 60;

    public function handle()
    {
        try {
            $deleted = SyncLog::where('created_at', '<', now()->subDays(30))->delete();
            Log::info('CleanupSyncLogsJob deleted records', ['count' => $deleted]);
        } catch (\Exception $e) {
            Log::error('CleanupSyncLogsJob error: ' . $e->getMessage());
            $this->fail($e);
        }
    }
}
