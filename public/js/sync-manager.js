// --- public/js/sync-manager.js (原始)
const SyncManager = {
    isSyncing: false,

    init() {
        this.updateNetworkStatus();

        window.addEventListener('online', () => {
            this.updateNetworkStatus();
            this.startSync();
            this.fetchAndCacheAll();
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

        // Periodic check
        setInterval(() => {
            if (navigator.onLine && !this.isSyncing) {
                this.startSync();
            }
            this.updateUI();
        }, 10000);

        if (navigator.onLine) {
            this.fetchAndCacheAll();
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

        const pending = await OfflineDBManager.getPendingInvoices();
        const countElem = document.getElementById('pending-sync-count');
        if (countElem) {
            countElem.innerText = pending.length;
        }
        
        // Also update draft count
        const draftCountElem = document.getElementById('draft-count');
        if (draftCountElem) {
            draftCountElem.innerText = pending.length;
        }

        const lastSyncElem = document.getElementById('last-sync-time');
        const lastSyncTime = localStorage.getItem('last_sync_time');
        if (lastSyncElem && lastSyncTime) {
            lastSyncElem.innerText = new Date(lastSyncTime).toLocaleTimeString();
        }
    },

    async fetchAndCacheAll() {
        if (!navigator.onLine) return;

        try {
            const location_id = $('#location_id').val();
            
            // Show loading indicator
            toastr.info('Refreshing offline cache...', 'Sync');
            
            // Fetch Products
            const prodRes = await fetch(`/offline-sync/products?location_id=${location_id}`);
            const prodData = await prodRes.json();
            if (prodData.success) {
                await OfflineDBManager.cacheProducts(prodData.data);
                console.log('[Sync] Cached', prodData.data.length, 'products');
            }

            // Fetch Customers
            const custRes = await fetch('/offline-sync/customers');
            const custData = await custRes.json();
            if (custData.success) {
                await OfflineDBManager.cacheCustomers(custData.data);
                console.log('[Sync] Cached', custData.data.length, 'customers');
            }

            // Fetch Settings
            const setRes = await fetch('/offline-sync/settings');
            const setData = await setRes.json();
            if (setData.success) {
                await OfflineDBManager.cacheSettings(setData.data);
                console.log('[Sync] Cached settings');
            }
            
            // Update UI with new counts
            if (window.OfflinePOS) {
                await OfflinePOS.loadCachedData();
            }
            
            toastr.success('Offline cache refreshed successfully!', 'Sync Complete');
        } catch (e) {
            console.error('Error fetching cache data:', e);
            toastr.error('Failed to refresh cache: ' + e.message);
        }
    },

    async startSync() {
        if (this.isSyncing || !navigator.onLine) return;
        this.isSyncing = true;

        const progressElem = document.getElementById('sync-progress-bar');
        const errorElem = document.getElementById('sync-error-log');

        try {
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
                    // Remove from queue
                    const qItem = pendingQueue.find(q => q.offline_id === syncedItem.offline_id);
                    if (qItem) {
                        await OfflineDBManager.removePendingInvoice(qItem.id);
                        await OfflineDBManager.updateSyncStatus(syncedItem.offline_id, 0);
                    }
                }
                localStorage.setItem('last_sync_time', new Date().toISOString());
            }

            if (result.errors && result.errors.length > 0) {
                if (errorElem) {
                    errorElem.innerHTML = result.errors.map(err => `<div>Error (${err.offline_id}): ${err.error}</div>`).join('');
                }
            } else {
                if (errorElem) errorElem.innerHTML = '';
            }

            if (progressElem) progressElem.style.width = '100%';
        } catch (e) {
            console.error('Sync execution error:', e);
            if (errorElem) errorElem.innerHTML = `<div>Network error during sync: ${e.message}</div>`;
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

// +++ public/js/sync-manager.js (修改后)
// const SyncManager = {
//     isSyncing: false,

//     init() {
//         this.updateNetworkStatus();

//         window.addEventListener('online', () => {
//             this.updateNetworkStatus();
//             this.startSync();
//             this.fetchAndCacheAll();
//         });

//         window.addEventListener('offline', () => {
//             this.updateNetworkStatus();
//         });

//         if (navigator.serviceWorker) {
//             navigator.serviceWorker.addEventListener('message', event => {
//                 if (event.data && event.data.action === 'trigger_invoice_sync') {
//                     this.startSync();
//                 }
//             });
//         }

//         // Periodic check
//         setInterval(() => {
//             if (navigator.onLine && !this.isSyncing) {
//                 this.startSync();
//             }
//             this.updateUI();
//         }, 10000);

//         if (navigator.onLine) {
//             this.fetchAndCacheAll();
//             this.startSync();
//         }
//     },

//     updateNetworkStatus() {
//         const badge = document.getElementById('offline-status-badge');
//         if (!badge) return;

//         if (navigator.onLine) {
//             badge.className = 'badge badge-success';
//             badge.innerHTML = '<i class="fa fa-wifi"></i> Online';
//         } else {
//             badge.className = 'badge badge-danger';
//             badge.innerHTML = '<i class="fa fa-exclamation-triangle"></i> Offline Mode';
//         }
//         this.updateUI();
//     },

//     async updateUI() {
//         if (!window.OfflineDBManager) return;

//         const pending = await OfflineDBManager.getPendingInvoices();
//         const countElem = document.getElementById('pending-sync-count');
//         if (countElem) {
//             countElem.innerText = pending.length;
//         }

//         // Also update draft count
//         const draftCountElem = document.getElementById('draft-count');
//         if (draftCountElem) {
//             draftCountElem.innerText = pending.length;
//         }

//         const lastSyncElem = document.getElementById('last-sync-time');
//         const lastSyncTime = localStorage.getItem('last_sync_time');
//         if (lastSyncElem && lastSyncTime) {
//             lastSyncElem.innerText = new Date(lastSyncTime).toLocaleTimeString();
//         }
//     },

//     async fetchAndCacheAll() {
//         if (!navigator.onLine) return;

//         try {
//             const location_id = $('#location_id').val();

//             // Show loading indicator
//             toastr.info('Refreshing offline cache...', 'Sync');

//             // Fetch Products
//             const prodRes = await fetch(`/offline-sync/products?location_id=${location_id}`);
//             const prodData = await prodRes.json();
//             if (prodData.success) {
//                 await OfflineDBManager.cacheProducts(prodData.data);
//                 console.log('[Sync] Cached', prodData.data.length, 'products');
//             }

//             // Fetch Customers
//             const custRes = await fetch('/offline-sync/customers');
//             const custData = await custRes.json();
//             if (custData.success) {
//                 await OfflineDBManager.cacheCustomers(custData.data);
//                 console.log('[Sync] Cached', custData.data.length, 'customers');
//             }

//             // Fetch Settings
//             const setRes = await fetch('/offline-sync/settings');
//             const setData = await setRes.json();
//             if (setData.success) {
//                 await OfflineDBManager.cacheSettings(setData.data);
//                 console.log('[Sync] Cached settings');
//             }

//             // Update UI with new counts
//             if (window.OfflinePOS) {
//                 await OfflinePOS.loadCachedData();
//             }

//             toastr.success('Offline cache refreshed successfully!', 'Sync Complete');
//         } catch (e) {
//             console.error('Error fetching cache data:', e);
//             toastr.error('Failed to refresh cache: ' + e.message);
//         }
//     },

//     async startSync() {
//         if (this.isSyncing || !navigator.onLine) return;
//         this.isSyncing = true;

//         const progressElem = document.getElementById('sync-progress-bar');
//         const errorElem = document.getElementById('sync-error-log');

//         try {
//             const pendingQueue = await OfflineDBManager.getPendingInvoices();
//             if (pendingQueue.length === 0) {
//                 this.isSyncing = false;
//                 if (progressElem) progressElem.style.width = '100%';
//                 return;
//             }

//             if (progressElem) progressElem.style.width = '30%';

//             const invoicesToSync = pendingQueue.map(item => ({
//                 offline_id: item.offline_id,
//                 data: item.data
//             }));

//             const response = await fetch('/offline-sync/invoices/sync', {
//                 method: 'POST',
//                 headers: {
//                     'Content-Type': 'application/json',
//                     'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') || ''
//                 },
//                 body: JSON.stringify({ invoices: invoicesToSync })
//             });

//             const result = await response.json();

//             if (progressElem) progressElem.style.width = '80%';

//             if (result.synced && result.synced.length > 0) {
//                 for (const syncedItem of result.synced) {
//                     // Remove from queue
//                     const qItem = pendingQueue.find(q => q.offline_id === syncedItem.offline_id);
//                     if (qItem) {
//                         await OfflineDBManager.removePendingInvoice(qItem.id);
//                         await OfflineDBManager.updateSyncStatus(syncedItem.offline_id, 0);
//                     }
//                 }
//                 localStorage.setItem('last_sync_time', new Date().toISOString());
//             }

//             if (result.errors && result.errors.length > 0) {
//                 if (errorElem) {
//                     errorElem.innerHTML = result.errors.map(err => `<div>Error (${err.offline_id}): ${err.error}</div>`).join('');
//                 }
//             } else {
//                 if (errorElem) errorElem.innerHTML = '';
//             }

//             if (progressElem) progressElem.style.width = '100%';
//         } catch (e) {
//             console.error('Sync execution error:', e);
//             if (errorElem) errorElem.innerHTML = `<div>Network error during sync: ${e.message}</div>`;
//         } finally {
//             this.isSyncing = false;
//             this.updateUI();
//         }
//     }
// };

// window.SyncManager = SyncManager;

// $(document).ready(function() {
//     SyncManager.init();
// });