<?php


namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Database\Eloquent\Model;
use Exception;

class SyncService
{
    protected $entities = [
        'Products' => \App\Models\Product::class,
        // 'Inventory' => \App\Models\Inventory::class,
    ];

    protected $progress = [];
    protected $batchSize = 100;
    protected $maxRetries = 5;

    /**
     * Main entry for two-way sync of all entities.
     * @param array $entities
     * @param string $conflictStrategy
     * @return array
     */
    public function syncAll(array $entities = [], string $conflictStrategy = 'timestamp'): array
    {
        $entities = $entities ?: $this->entities;
        $results = [];
        foreach ($entities as $name => $modelClass) {
            $results[$name] = $this->syncEntity($modelClass, $conflictStrategy);
        }
        return $results;
    }

    /**
     * Sync a single entity with batch, retry, compression, rollback, and progress tracking.
     */
    public function syncEntity(string $modelClass, string $conflictStrategy = 'timestamp'): array
    {
        $results = ['synced' => [], 'conflicts' => [], 'failed' => [], 'progress' => 0];
        $rollback = [];
        try {
            $localQuery = $modelClass::on('sqlite_offline')->where('sync_status', 'pending');
            $onlineQuery = $modelClass::on('mysql')->where('sync_status', 'pending');
            $localCount = $localQuery->count();
            $onlineCount = $onlineQuery->count();
            $total = $localCount + $onlineCount;
            $processed = 0;

            // Batch process local to online
            for ($i = 0; $i < $localCount; $i += $this->batchSize) {
                $batch = $localQuery->skip($i)->take($this->batchSize)->get();
                foreach ($batch as $localModel) {
                    \Log::info('SyncService: Attempting to sync local to online', ['sku' => $localModel->sku, 'id' => $localModel->id]);
                    $compressed = $this->compressData($localModel->toArray());
                    $success = $this->retrySync(function () use ($localModel, $modelClass, $conflictStrategy, &$results, &$rollback) {
                        $conflict = $this->detectConflict($localModel, $modelClass, $conflictStrategy);
                        if ($conflict) {
                            \Log::warning('SyncService: Conflict detected', ['sku' => $localModel->sku, 'id' => $localModel->id, 'conflict' => $conflict]);
                            $results['conflicts'][] = $conflict;
                            return false;
                        }
                        $this->syncToOnline($localModel, $modelClass);
                        $rollback[] = ['direction' => 'online', 'id' => $localModel->local_id];
                        $results['synced'][] = $localModel->local_id;
                        \Log::info('SyncService: Synced local to online', ['sku' => $localModel->sku, 'id' => $localModel->id]);
                        return true;
                    });
                    if (!$success) {
                        \Log::error('SyncService: Failed to sync local to online', ['sku' => $localModel->sku, 'id' => $localModel->id]);
                        $results['failed'][] = $localModel->local_id;
                    }
                    $processed++;
                    $results['progress'] = round($processed / $total * 100, 2);
                }
            }

            // Batch process online to local
            for ($i = 0; $i < $onlineCount; $i += $this->batchSize) {
                $batch = $onlineQuery->skip($i)->take($this->batchSize)->get();
                foreach ($batch as $onlineModel) {
                    $compressed = $this->compressData($onlineModel->toArray());
                    $success = $this->retrySync(function () use ($onlineModel, $modelClass, $conflictStrategy, &$results, &$rollback) {
                        $conflict = $this->detectConflict($onlineModel, $modelClass, $conflictStrategy, false);
                        if ($conflict) {
                            $results['conflicts'][] = $conflict;
                            return false;
                        }
                        $this->syncToLocal($onlineModel, $modelClass);
                        $rollback[] = ['direction' => 'local', 'id' => $onlineModel->online_id];
                        $results['synced'][] = $onlineModel->online_id;
                        return true;
                    });
                    if (!$success) $results['failed'][] = $onlineModel->online_id;
                    $processed++;
                    $results['progress'] = round($processed / $total * 100, 2);
                }
            }
        } catch (Exception $e) {
            Log::error('SyncService error: ' . $e->getMessage());
            $this->rollback($rollback, $modelClass);
        }
        return $results;
    }

    /**
     * Retry logic with exponential backoff.
     */
    protected function retrySync(callable $callback)
    {
        $attempts = 0;
        $delay = 100; // ms
        while ($attempts < $this->maxRetries) {
            if ($callback()) return true;
            usleep($delay * 1000);
            $delay *= 2;
            $attempts++;
        }
        return false;
    }

    /**
     * Compress data for network efficiency.
     */
    protected function compressData(array $data): string
    {
        return gzcompress(json_encode($data));
    }

    /**
     * Conflict resolution: timestamp, manual, or custom.
     */
    protected function detectConflict(Model $model, string $modelClass, string $strategy = 'timestamp', bool $localToOnline = true)
    {
        // Always compare by SKU as unique key
        $other = $localToOnline
            ? $modelClass::on('mysql')->where('sku', $model->sku)->first()
            : $modelClass::on('sqlite_offline')->where('sku', $model->sku)->first();
        if ($other) {
            if ($strategy === 'timestamp') {
                if ($other->last_sync_at > $model->last_sync_at) {
                    return [
                        'local' => $localToOnline ? $model : $other,
                        'online' => $localToOnline ? $other : $model,
                        'type' => 'conflict',
                        'resolution' => 'timestamp',
                    ];
                }
            } elseif ($strategy === 'manual') {
                return [
                    'local' => $localToOnline ? $model : $other,
                    'online' => $localToOnline ? $other : $model,
                    'type' => 'conflict',
                    'resolution' => 'manual',
                ];
            } elseif ($strategy === 'custom') {
                // Implement custom rules here
                // ...
                return [
                    'local' => $localToOnline ? $model : $other,
                    'online' => $localToOnline ? $other : $model,
                    'type' => 'conflict',
                    'resolution' => 'custom',
                ];
            }
        }
        return null;
    }

    /**
     * Sync local model to online DB.
     */
    protected function syncToOnline(Model $localModel, string $modelClass)
    {
        // Use online_id if present, otherwise use sku as unique key
        $match = $localModel->online_id
            ? ['online_id' => $localModel->online_id]
            : ['sku' => $localModel->sku];

        \Log::info('SyncService: syncToOnline - matching', ['match' => $match, 'attributes' => $localModel->toArray()]);
        $onlineModel = $modelClass::on('mysql')->updateOrCreate(
            $match,
            $localModel->toArray()
        );

        // After syncing, set online_id in SQLite if not set
        if (empty($localModel->online_id)) {
            $localModel->online_id = $onlineModel->id;
            \Log::info('SyncService: Set online_id after sync', ['sku' => $localModel->sku, 'online_id' => $onlineModel->id]);
        }
        $attributes = $localModel->toArray();
        $attributes['sync_status'] = 'synced';
        $attributes['last_sync_at'] = now();
        $attributes['online_id'] = $localModel->online_id;
        $modelClass::on('sqlite_offline')->updateOrCreate(
            ['sku' => $localModel->sku],
            $attributes
        );
        \Log::info('SyncService: Updated localModel after sync', ['sku' => $localModel->sku, 'sync_status' => 'synced', 'online_id' => $localModel->online_id]);
    }

    /**
     * Sync online model to local DB.
     */
    protected function syncToLocal(Model $onlineModel, string $modelClass)
    {
        $localModel = $modelClass::on('sqlite_offline')->updateOrCreate(
            ['local_id' => $onlineModel->local_id],
            $onlineModel->toArray()
        );
        $localModel->sync_status = 'synced';
        $localModel->last_sync_at = now();
        $localModel->save();
    }

    /**
     * Rollback failed sync operations.
     */
    protected function rollback(array $rollback, string $modelClass)
    {
        foreach ($rollback as $op) {
            if ($op['direction'] === 'online') {
                $modelClass::on('mysql')->where('online_id', $op['id'])->delete();
            } else {
                $modelClass::on('sqlite_offline')->where('local_id', $op['id'])->delete();
            }
        }
        Log::warning('SyncService rollback executed.');
    }
}
