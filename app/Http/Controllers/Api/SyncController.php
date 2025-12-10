<?php


namespace App\Http\Controllers\Api;

use App\Services\SyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Broadcast;
use App\Models\SyncLog;
use App\Models\ConflictResolution;
use Symfony\Component\HttpFoundation\Response;

class SyncController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:sanctum');
        $this->middleware('throttle:sync-api');
    }

    // Start sync operation
    public function startSync(Request $request)
    {
        $validated = Validator::make($request->all(), [
            'entities' => 'array',
            'entities.*' => 'string',
            'partial' => 'boolean',
            'since' => 'date',
        ]);
        if ($validated->fails()) {
            return response()->json(['error' => $validated->errors()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        try {
            $service = app(SyncService::class);
            $entities = $request->input('entities', []);
            $partial = $request->input('partial', false);
            $since = $request->input('since');
            $result = $service->syncAll($entities, 'timestamp');
            Broadcast::event('sync.progress', ['progress' => 100]);
            return response()->json(['status' => 'success', 'result' => $result], Response::HTTP_OK);
        } catch (\Exception $e) {
            Log::error('SyncController startSync error: ' . $e->getMessage());
            return response()->json(['error' => 'Sync failed'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    // Get sync status
    public function getStatus(Request $request)
    {
        try {
            $status = [
                'pending' => SyncLog::where('status', 'pending')->count(),
                'successful' => SyncLog::where('status', 'successful')->count(),
                'failed' => SyncLog::where('status', 'failed')->count(),
            ];
            return response()->json(['status' => $status], Response::HTTP_OK);
        } catch (\Exception $e) {
            Log::error('SyncController getStatus error: ' . $e->getMessage());
            return response()->json(['error' => 'Status fetch failed'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    // Get sync history
    public function getHistory(Request $request)
    {
        $validated = Validator::make($request->all(), [
            'search' => 'string|nullable',
            'status' => 'string|nullable',
        ]);
        if ($validated->fails()) {
            return response()->json(['error' => $validated->errors()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        try {
            $query = SyncLog::query();
            if ($request->filled('search')) {
                $query->where('entity_type', 'like', '%' . $request->search . '%');
            }
            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }
            $logs = $query->orderByDesc('synced_at')->paginate(50);
            return response()->json(['history' => $logs], Response::HTTP_OK);
        } catch (\Exception $e) {
            Log::error('SyncController getHistory error: ' . $e->getMessage());
            return response()->json(['error' => 'History fetch failed'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    // Resolve conflict
    public function resolveConflict(Request $request, $id)
    {
        $validated = Validator::make($request->all(), [
            'resolution' => 'required|string|in:local,online,manual',
        ]);
        if ($validated->fails()) {
            return response()->json(['error' => $validated->errors()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        try {
            $conflict = ConflictResolution::findOrFail($id);
            $conflict->resolution = $request->resolution;
            $conflict->resolved_at = now();
            $conflict->save();
            Broadcast::event('sync.conflict.resolved', ['id' => $id, 'resolution' => $request->resolution]);
            return response()->json(['status' => 'resolved'], Response::HTTP_OK);
        } catch (\Exception $e) {
            Log::error('SyncController resolveConflict error: ' . $e->getMessage());
            return response()->json(['error' => 'Conflict resolution failed'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
