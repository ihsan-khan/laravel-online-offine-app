<?php

namespace App\Http\Middleware;

use Closure;
use App\Services\ConnectionService;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Log;

class DetectConnection
{
    public function handle($request, Closure $next)
    {
        try {
            $connectionService = App::make(ConnectionService::class);
            $connectionService->checkConnection();
        } catch (\Exception $e) {
            Log::error('DetectConnection middleware error: ' . $e->getMessage());
        }
        return $next($request);
    }
}
