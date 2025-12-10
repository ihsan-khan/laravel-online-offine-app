
class ConnectionMonitor {
    constructor(options = {}) {
        this.pollInterval = options.pollInterval || 30000;
        this.serverUrl = options.serverUrl || '/api/ping';
        this.syncUrl = options.syncUrl || '/api/sync';
        this.csrfToken = options.csrfToken || document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        this.apiToken = options.apiToken || window.apiToken;
        this.queueKey = 'syncQueue';
        this.online = navigator.onLine;
        this.pollTimer = null;
        this.init();
    }

    init() {
        window.addEventListener('online', () => this.handleOnline());
        window.addEventListener('offline', () => this.handleOffline());
        this.startPolling();
        if (!localStorage.getItem(this.queueKey)) {
            localStorage.setItem(this.queueKey, JSON.stringify([]));
        }
    }

    startPolling() {
        this.pollTimer = setInterval(() => this.checkServer(), this.pollInterval);
        this.checkServer();
    }

    checkServer() {
        fetch(this.serverUrl, {
            method: 'GET',
            headers: {
                'X-CSRF-TOKEN': this.csrfToken,
                'Authorization': 'Bearer ' + this.apiToken
            }
        })
        .then(res => res.ok)
        .then(isOnline => {
            if (isOnline && !this.online) {
                this.handleOnline();
            } else if (!isOnline && this.online) {
                this.handleOffline();
            }
            this.online = isOnline;
        })
        .catch(() => {
            this.handleOffline();
            this.online = false;
        });
    }

    handleOnline() {
        this.notify('Connection restored. Syncing...');
        this.triggerSync();
    }

    handleOffline() {
        this.notify('You are offline. Changes will be queued.');
    }

    notify(message) {
        if (window.Notification && Notification.permission === 'granted') {
            new Notification(message);
        } else {
            alert(message);
        }
    }

    addToQueue(data) {
        const queue = this.getQueue();
        queue.push(data);
        localStorage.setItem(this.queueKey, JSON.stringify(queue));
    }

    triggerSync() {
        const queue = this.getQueue();
        if (queue.length === 0 || !this.online) return;
        this.syncQueue(queue, 0);
    }

    syncQueue(queue, index) {
        if (index >= queue.length) {
            this.clearQueue();
            this.notify('Sync complete.');
            return;
        }
        fetch(this.syncUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': this.csrfToken,
                'Authorization': 'Bearer ' + this.apiToken
            },
            body: JSON.stringify(queue[index])
        })
        .then(res => res.ok)
        .then(success => {
            if (success) {
                this.syncQueue(queue, index + 1);
            } else {
                setTimeout(() => this.syncQueue(queue, index), 5000 * (index + 1)); // Exponential backoff
            }
        })
        .catch(() => {
            setTimeout(() => this.syncQueue(queue, index), 5000 * (index + 1));
        });
    }

    getQueue() {
        return JSON.parse(localStorage.getItem(this.queueKey) || '[]');
    }

    getQueueSize() {
        return this.getQueue().length;
    }

    clearQueue() {
        localStorage.setItem(this.queueKey, JSON.stringify([]));
    }
}

// Usage example:
// const monitor = new ConnectionMonitor({ serverUrl: '/api/ping', syncUrl: '/api/sync', apiToken: window.apiToken });
// monitor.addToQueue({ type: 'sale', data: { ... } });
