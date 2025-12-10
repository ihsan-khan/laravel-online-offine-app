<?php


namespace App\Models\Traits;

use App\Services\ConnectionService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Log;

trait DualDatabase
{
    public static function bootDualDatabase()
    {
        static::retrieved(function (Model $model) {
            $model->switchConnection();
        });
        static::saving(function (Model $model) {
            $model->switchConnection();
            $model->ensureSyncColumns();
        });
        static::creating(function (Model $model) {
            $model->switchConnection();
            $model->sync_status = $model->getConnectionName() === 'mysql' ? 'synced' : 'pending';
            $model->ensureSyncColumns();
        });
        static::updating(function (Model $model) {
            $model->switchConnection();
            $model->ensureSyncColumns();
        });
    }

    public function switchConnection()
    {
        $connectionService = App::make(ConnectionService::class);
        $online = $connectionService->isOnline();
        $this->setConnection($online ? 'mysql' : 'sqlite_offline');
    }

    public function ensureSyncColumns()
    {
        if (!isset($this->sync_status)) $this->sync_status = 'pending';
        if (!isset($this->last_sync_at)) $this->last_sync_at = null;
        if (!isset($this->online_id)) $this->online_id = null;
        if (!isset($this->local_id)) $this->local_id = null;
        if (!isset($this->sync_metadata)) $this->sync_metadata = null;
    }

    public function save(array $options = [])
    {
        $this->switchConnection();
        $this->ensureSyncColumns();
        if ($this->getConnectionName() === 'sqlite_offline') {
            $this->sync_status = 'pending';
        } else {
            $this->sync_status = 'synced';
            $this->last_sync_at = now();
        }
        return parent::save($options);
    }

    public function getSyncStatus()
    {
        return $this->sync_status;
    }

    public function markAsSynced()
    {
        $this->sync_status = 'synced';
        $this->last_sync_at = now();
        $this->save();
    }

    public static function getUnsyncedCount()
    {
        return static::on('sqlite_offline')->where('sync_status', 'pending')->count();
    }
}
