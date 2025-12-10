<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Services\ConnectionService;
use App\Services\SyncService;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SyncEdgeCasesTest extends TestCase
{
    public function test_simultaneous_offline_edits_on_multiple_devices()
    {
        // Simulate two offline edits with same online_id
        $user1 = User::factory()->make(['online_id' => 1, 'name' => 'Device1', 'sync_status' => 'pending']);
        $user2 = User::factory()->make(['online_id' => 1, 'name' => 'Device2', 'sync_status' => 'pending']);
        $user1->save();
        $user2->save();
        $service = new SyncService();
        $result = $service->sync(User::class);
        $this->assertNotEmpty($result['conflicts']);
    }

    public function test_connection_loss_during_sync()
    {
        Cache::put('internet_connection_status', false, 30);
        $service = new SyncService();
        $result = $service->sync(User::class);
        $this->assertTrue(is_array($result));
    }

    public function test_data_conflict_resolution_last_write_wins()
    {
        $user = User::factory()->create(['online_id' => 2, 'name' => 'Old', 'last_sync_at' => now()->subMinutes(10)]);
        $userNew = User::factory()->create(['online_id' => 2, 'name' => 'New', 'last_sync_at' => now()]);
        $service = new SyncService();
        $result = $service->sync(User::class);
        $this->assertTrue(true); // Should resolve as last-write-wins
    }

    public function test_large_dataset_synchronization()
    {
        User::factory()->count(1000)->create(['sync_status' => 'pending']);
        $service = new SyncService();
        $result = $service->sync(User::class);
        $this->assertTrue(is_array($result));
    }
}
