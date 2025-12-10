<?php


namespace App\Services;

use Log;
use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use App\Notifications\ConnectionStatusChanged;

class ConnectionService
{
    protected $cacheKey = 'internet_connection_status';
    protected $cacheTtl = 30; // seconds
    protected $endpoints = [
        'Google' => 'https://www.google.com',
        'Cloudflare' => 'https://www.cloudflare.com',
        'Custom' => 'https://your-custom-endpoint.com',
    ];
    protected $lastStatus = null;
    protected $latencyResults = [];

    /**
     * Check all endpoints for connectivity and cache the result.
     * Emits events and notifies admin if status changes.
     * @return bool
     */
    public function forceCheck(): bool
    {
        $results = [];
        $latencies = [];
        $slow = false;
        foreach ($this->endpoints as $name => $url) {
            $start = microtime(true);
            \Log::info('ConnectionService checking endpoint', ['name' => $name, 'url' => $url]);
            $success = $this->httpPing($url);
            $latency = round((microtime(true) - $start) * 1000, 2); // ms
            $results[$name] = $success;
            $latencies[$name] = $latency;
            \Log::info('ConnectionService endpoint result', ['name' => $name, 'success' => $success, 'latency_ms' => $latency]);
            if ($latency > 1000) $slow = true;
        }
        $online = in_array(true, $results);
        $status = [
            'online' => $online,
            'results' => $results,
            'latencies' => $latencies,
            'slow' => $slow,
            'checked_at' => now(),
        ];
        \Log::info('ConnectionService forceCheck summary', ['status' => $status]);
        Cache::put($this->cacheKey, $status, $this->cacheTtl);
        $this->latencyResults = $latencies;
        $this->emitStatusChange($online, $status);
        return $online;
    }

    /**
     * Get cached connection status (online/offline).
     * @return bool
     */
    public function isOnline(): bool
    {
        $status = Cache::get($this->cacheKey);
        \Log::info('ConnectionService isOnline', ['status' => $status]);
        return $status['online'] ?? false;
    }

    /**
     * Get endpoint latencies (ms).
     * @return array
     */
    public function getLatency(): array
    {
        $status = Cache::get($this->cacheKey);
        return $status['latencies'] ?? $this->latencyResults;
    }

    /**
     * Emit event and notify admin if connection status changes.
     */
    protected function emitStatusChange($online, $status)
    {
        if ($this->lastStatus === null) {
            $this->lastStatus = $online;
            return;
        }
        if ($online !== $this->lastStatus) {
            $this->lastStatus = $online;
            Event::dispatch('connection.status.changed', [$online, $status]);
            // Notify admin (assumes User model with is_admin)
            $admins = \App\Models\User::where('is_admin', true)->get();
            Notification::send($admins, new ConnectionStatusChanged($online, $status));
            // Trigger sync when going online
            if ($online) {
                \Log::info('ConnectionService: Online detected, triggering SyncService::syncAll');
                app(\App\Services\SyncService::class)->syncAll();
            }
        }
    }

    /**
     * HTTP ping to endpoint, returns true if reachable.
     */
    protected function httpPing($url): bool
    {
        try {
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_NOBODY, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 2);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);
            \Log::info('httpPing result', ['url' => $url, 'http_code' => $httpCode, 'curl_error' => $curlError]);
            return $httpCode >= 200 && $httpCode < 400;
        } catch (Exception $e) {
            Log::error('httpPing failed', ['url' => $url, 'error' => $e->getMessage()]);
            return false;
        }
    }
}
