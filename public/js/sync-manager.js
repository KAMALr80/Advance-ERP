/**
 * SyncManager - Online: direct DB, Offline: local cache
 * When online: all data comes directly from server/database
 * When offline: use IndexedDB cache
 */
const SyncManager = {
    isSyncing: false,

    init() {
        this.updateNetworkStatus();

        window.addEventListener('online', () => {
            this.updateNetworkStatus();
            // Only sync pending offline invoices - NO cache refresh when online
            this.startSync();
        });

        window.addEventListener('offline', () => {
            this.updateNetworkStatus();
        });

        if (navigator.serviceWorker) {
            navigator.serviceWorker.addEventListener('message', event => {
                if (event.data && event.data.action === 'trigger_invoice_sync') {
                    this.startSync();
                }
            });
        }

        // Periodic check - only sync pending invoices, never refresh product cache
        setInterval(() => {
            if (navigator.onLine && !this.isSyncing) {
                this.startSync();
            }
            this.updateUI();
        }, 30000);

        // On page load: if online, just sync pending - don't cache products
        if (navigator.onLine) {
            this.startSync();
        }
    },

    updateNetworkStatus() {
        const badge = document.getElementById('offline-status-badge');
        if (!badge) return;

        if (navigator.onLine) {
            badge.className = 'badge badge-success';
            badge.innerHTML = '<i class="fa fa-wifi"></i> Online';
        } else {
            badge.className = 'badge badge-danger';
            badge.innerHTML = '<i class="fa fa-exclamation-triangle"></i> Offline Mode';
        }
        this.updateUI();
    },

    async updateUI() {
        if (!window.OfflineDBManager) return;

        try {
            const pending = await OfflineDBManager.getPendingInvoices();
            const countElem = document.getElementById('pending-sync-count');
            if (countElem) {
                countElem.innerText = pending.length;
            }

            const draftCountElem = document.getElementById('draft-count');
            if (draftCountElem) {
                draftCountElem.innerText = pending.length;
            }

            const lastSyncElem = document.getElementById('last-sync-time');
            const lastSyncTime = localStorage.getItem('last_sync_time');
            if (lastSyncElem) {
                lastSyncElem.innerText = lastSyncTime
                    ? new Date(lastSyncTime).toLocaleTimeString()
                    : 'Never';
            }
        } catch(e) {}
    },

    /**
     * fetchAndCacheAll - Only runs when user is OFFLINE and needs fresh cache.
     * When ONLINE, products come directly from database - no caching needed.
     */
    async fetchAndCacheAll() {
        // If online, NO need to cache - data comes directly from server
        if (navigator.onLine) {
            console.log('[SyncManager] Online - skipping cache refresh, using live DB');
            return;
        }

        // Only cache when offline mode is needed
        if (!navigator.onLine) {
            try {
                const location_id = $('#location_id').val() || $('#select_location_id').val();
                console.log('[SyncManager] Offline - refreshing cache for offline use');

                const prodRes = await fetch(`/offline-sync/products?location_id=${location_id}`);
                const prodData = await prodRes.json();
                if (prodData.success) {
                    await OfflineDBManager.cacheProducts(prodData.data);
                }

                const custRes = await fetch('/offline-sync/customers');
                const custData = await custRes.json();
                if (custData.success) {
                    await OfflineDBManager.cacheCustomers(custData.data);
                }

                const setRes = await fetch('/offline-sync/settings');
                const setData = await setRes.json();
                if (setData.success) {
                    await OfflineDBManager.cacheSettings(setData.data);
                }

                if (window.OfflinePOS) {
                    await OfflinePOS.loadCachedData();
                }
            } catch (e) {
                console.error('[SyncManager] Cache refresh failed:', e);
            }
        }
    },

    async startSync() {
        if (this.isSyncing || !navigator.onLine) return;
        this.isSyncing = true;

        const progressElem = document.getElementById('sync-progress-bar');
        const errorElem = document.getElementById('sync-error-log');

        try {
            if (!window.OfflineDBManager) {
                this.isSyncing = false;
                return;
            }

            const pendingQueue = await OfflineDBManager.getPendingInvoices();
            if (pendingQueue.length === 0) {
                this.isSyncing = false;
                if (progressElem) progressElem.style.width = '100%';
                return;
            }

            if (progressElem) progressElem.style.width = '30%';

            const invoicesToSync = pendingQueue.map(item => ({
                offline_id: item.offline_id,
                data: item.data
            }));

            const response = await fetch('/offline-sync/invoices/sync', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') || ''
                },
                body: JSON.stringify({ invoices: invoicesToSync })
            });

            const result = await response.json();

            if (progressElem) progressElem.style.width = '80%';

            if (result.synced && result.synced.length > 0) {
                for (const syncedItem of result.synced) {
                    const qItem = pendingQueue.find(q => q.offline_id === syncedItem.offline_id);
                    if (qItem) {
                        await OfflineDBManager.removePendingInvoice(qItem.id);
                        await OfflineDBManager.updateSyncStatus(syncedItem.offline_id, 0);
                    }
                }
                localStorage.setItem('last_sync_time', new Date().toISOString());
                toastr.success(result.synced.length + ' offline invoice(s) synced!', 'Sync Complete');
            }

            if (result.errors && result.errors.length > 0) {
                if (errorElem) {
                    errorElem.innerHTML = result.errors
                        .map(err => `<div>Error (${err.offline_id}): ${err.error}</div>`)
                        .join('');
                }
            } else {
                if (errorElem) errorElem.innerHTML = '';
            }

            if (progressElem) progressElem.style.width = '100%';
        } catch (e) {
            console.error('[SyncManager] Sync error:', e);
            if (errorElem) errorElem.innerHTML = `<div>Network error: ${e.message}</div>`;
        } finally {
            this.isSyncing = false;
            this.updateUI();
        }
    }
};

window.SyncManager = SyncManager;

$(document).ready(function() {
    SyncManager.init();
});