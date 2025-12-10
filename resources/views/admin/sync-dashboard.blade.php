@extends('layouts.admin')

@section('content')
    <div class="container mx-auto p-4">
        <h1 class="text-2xl font-bold mb-4">Sync Dashboard</h1>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
            <div class="bg-white rounded shadow p-4">
                <div class="text-gray-500">Pending</div>
                <div class="text-3xl font-bold">{{ $stats['pending'] ?? 0 }}</div>
            </div>
            <div class="bg-white rounded shadow p-4">
                <div class="text-gray-500">Successful</div>
                <div class="text-3xl font-bold text-green-600">{{ $stats['successful'] ?? 0 }}</div>
            </div>
            <div class="bg-white rounded shadow p-4">
                <div class="text-gray-500">Failed</div>
                <div class="text-3xl font-bold text-red-600">{{ $stats['failed'] ?? 0 }}</div>
            </div>
        </div>
        <div class="flex items-center mb-6">
            <span class="mr-2">Connection Status:</span>
            <span id="connection-status" class="px-2 py-1 rounded text-white bg-gray-400">Checking...</span>
        </div>
        <div class="mb-6">
            <button id="manual-sync" class="bg-blue-600 text-white px-4 py-2 rounded shadow">Trigger Sync</button>
            <div class="w-full bg-gray-200 rounded h-4 mt-2">
                <div id="sync-progress" class="bg-blue-500 h-4 rounded" style="width:0%"></div>
            </div>
        </div>
        <div class="mb-6">
            <h2 class="text-xl font-semibold mb-2">Sync History</h2>
            <input type="text" id="history-search" class="border rounded px-2 py-1 mb-2 w-full"
                placeholder="Search history...">
            <table class="min-w-full bg-white rounded shadow">
                <thead>
                    <tr>
                        <th class="px-2 py-1">Entity</th>
                        <th class="px-2 py-1">Operation</th>
                        <th class="px-2 py-1">Status</th>
                        <th class="px-2 py-1">Timestamp</th>
                    </tr>
                </thead>
                <tbody id="history-table">
                    @foreach ($history as $log)
                        <tr>
                            <td class="px-2 py-1">{{ $log->entity_type }}</td>
                            <td class="px-2 py-1">{{ $log->operation }}</td>
                            <td class="px-2 py-1">{{ $log->status }}</td>
                            <td class="px-2 py-1">{{ $log->synced_at }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mb-6">
            <h2 class="text-xl font-semibold mb-2">Conflict Resolution</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full bg-white rounded shadow">
                    <thead>
                        <tr>
                            <th class="px-2 py-1">Local Data</th>
                            <th class="px-2 py-1">Online Data</th>
                            <th class="px-2 py-1">Resolution</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($conflicts as $conflict)
                            <tr>
                                <td class="px-2 py-1">{{ json_encode($conflict->local_data) }}</td>
                                <td class="px-2 py-1">{{ json_encode($conflict->online_data) }}</td>
                                <td class="px-2 py-1">
                                    <form method="POST" action="{{ route('admin.sync.resolve', $conflict->id) }}">
                                        @csrf
                                        <select name="resolution" class="border rounded px-2 py-1">
                                            <option value="local">Use Local</option>
                                            <option value="online">Use Online</option>
                                            <option value="manual">Manual Edit</option>
                                        </select>
                                        <button type="submit"
                                            class="bg-green-500 text-white px-2 py-1 rounded">Resolve</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div class="mb-6">
            <h2 class="text-xl font-semibold mb-2">Sync Settings</h2>
            <form method="POST" action="{{ route('admin.sync.settings') }}" class="bg-white rounded shadow p-4">
                @csrf
                <div class="mb-2">
                    <label class="block mb-1">Batch Size</label>
                    <input type="number" name="batch_size" value="{{ $settings['batch_size'] ?? 100 }}"
                        class="border rounded px-2 py-1 w-full">
                </div>
                <div class="mb-2">
                    <label class="block mb-1">Retry Limit</label>
                    <input type="number" name="retry_limit" value="{{ $settings['retry_limit'] ?? 5 }}"
                        class="border rounded px-2 py-1 w-full">
                </div>
                <div class="mb-2">
                    <label class="block mb-1">Conflict Strategy</label>
                    <select name="conflict_strategy" class="border rounded px-2 py-1 w-full">
                        <option value="timestamp" @if (($settings['conflict_strategy'] ?? '') == 'timestamp') selected @endif>Timestamp</option>
                        <option value="manual" @if (($settings['conflict_strategy'] ?? '') == 'manual') selected @endif>Manual</option>
                        <option value="custom" @if (($settings['conflict_strategy'] ?? '') == 'custom') selected @endif>Custom</option>
                    </select>
                </div>
                <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded">Save Settings</button>
            </form>
        </div>
        <div class="mb-6">
            <h2 class="text-xl font-semibold mb-2">Queue Monitoring</h2>
            <table class="min-w-full bg-white rounded shadow">
                <thead>
                    <tr>
                        <th class="px-2 py-1">Entity</th>
                        <th class="px-2 py-1">Operation</th>
                        <th class="px-2 py-1">Status</th>
                        <th class="px-2 py-1">Queued At</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($queue as $op)
                        <tr>
                            <td class="px-2 py-1">{{ $op->entity_type }}</td>
                            <td class="px-2 py-1">{{ $op->operation }}</td>
                            <td class="px-2 py-1">{{ $op->status }}</td>
                            <td class="px-2 py-1">{{ $op->queued_at }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <script>
        // Real-time connection status
        function updateConnectionStatus(status) {
            const el = document.getElementById('connection-status');
            el.textContent = status ? 'Online' : 'Offline';
            el.className = status ? 'px-2 py-1 rounded text-white bg-green-500' : 'px-2 py-1 rounded text-white bg-red-500';
        }
        // Example: listen to custom event
        window.addEventListener('connection.status.changed', e => {
            updateConnectionStatus(e.detail.status);
        });
        // Manual sync trigger
        document.getElementById('manual-sync').onclick = function() {
            document.getElementById('sync-progress').style.width = '0%';
            fetch('/api/sync', {
                    method: 'POST',
                    headers: {
                        'Authorization': 'Bearer ' + window.apiToken
                    }
                })
                .then(res => res.json())
                .then(data => {
                    let progress = 0;
                    const interval = setInterval(() => {
                        progress += 10;
                        document.getElementById('sync-progress').style.width = progress + '%';
                        if (progress >= 100) clearInterval(interval);
                    }, 100);
                });
        };
        // History search filter
        document.getElementById('history-search').oninput = function() {
            const val = this.value.toLowerCase();
            document.querySelectorAll('#history-table tr').forEach(row => {
                row.style.display = row.textContent.toLowerCase().includes(val) ? '' : 'none';
            });
        };
    </script>
@endsection
