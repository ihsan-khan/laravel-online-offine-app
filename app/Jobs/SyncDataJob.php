<?php

namespace App\Jobs;

use App\Services\SyncService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SyncDataJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $modelClass;

    public function __construct(string $modelClass)
    {
        $this->modelClass = $modelClass;
    }

    public function handle()
    {
        try {
            $syncService = app(SyncService::class);
            $result = $syncService->sync($this->modelClass);
            Log::info('SyncDataJob result', $result);
        } catch (\Exception $e) {
            Log::error('SyncDataJob error: ' . $e->getMessage());
        }
    }
}
