@extends('layouts.admin')

@section('content')
    <div class="container">
        <h1>Sync Management</h1>
        <div id="sync-status">
            <p>Status: <span id="status-text">Checking...</span></p>
            <button id="manual-sync" class="btn btn-primary">Trigger Sync</button>
        </div>
        <div id="conflicts">
            <h2>Conflicts</h2>
            <ul id="conflict-list"></ul>
        </div>
    </div>
    <script>
        document.getElementById('manual-sync').onclick = function() {
            fetch('/api/sync', {
                    method: 'POST',
                    headers: {
                        'Authorization': 'Bearer ' + window.apiToken
                    }
                })
                .then(res => res.json())
                .then(data => {
                    document.getElementById('status-text').textContent = data.status;
                });
        };
        // Fetch conflicts
        fetch('/api/sync/conflicts', {
                headers: {
                    'Authorization': 'Bearer ' + window.apiToken
                }
            })
            .then(res => res.json())
            .then(data => {
                const list = document.getElementById('conflict-list');
                list.innerHTML = '';
                data.conflicts.forEach(conflict => {
                    const li = document.createElement('li');
                    li.textContent = JSON.stringify(conflict);
                    list.appendChild(li);
                });
            });
    </script>
@endsection
