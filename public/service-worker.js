const CACHE_NAME = 'pos-offline-cache-v4';
const DYNAMIC_CACHE = 'pos-dynamic-cache-v4';

console.log('[SW] Service Worker v4 booting up...');

const STATIC_ASSETS = [
    '/pos/create',
    '/manifest.json',
    'https://cdn.jsdelivr.net/npm/dexie@3.2.3/dist/dexie.min.js',
    '/js/offline-db.js',
    '/js/sync-manager.js',
    '/js/printer-manager.js',
    '/js/barcode-manager.js',
    '/js/pos.js',
    '/js/printer.js',
    '/js/product.js',
    '/js/opening_stock.js'
];

self.addEventListener('install', event => {
    console.log('[SW] Install event triggered');
    self.skipWaiting();
    
    event.waitUntil(
        caches.open(CACHE_NAME).then(cache => {
            console.log('[SW] Opened cache, fetching static assets...');
            return Promise.all(STATIC_ASSETS.map(url => {
                return new Promise((resolve) => {
                    const timeoutId = setTimeout(() => {
                        console.warn('[SW] Timeout fetching:', url);
                        resolve(); // Resolve anyway so install doesn't fail
                    }, 3000);

                    fetch(url, { credentials: 'same-origin' }).then(res => {
                        clearTimeout(timeoutId);
                        if (res.status === 200) {
                            console.log('[SW] Cached successfully:', url);
                            cache.put(url, res).then(resolve).catch(resolve);
                        } else {
                            console.warn('[SW] Failed to cache (non-200):', url, res.status);
                            resolve();
                        }
                    }).catch(err => {
                        clearTimeout(timeoutId);
                        console.error('[SW] Network error caching:', url, err.message);
                        resolve();
                    });
                });
            })).then(() => {
                console.log('[SW] Install phase caching complete.');
            });
        }).catch(err => {
            console.error('[SW] Cache open failed during install:', err);
        })
    );
});

self.addEventListener('activate', event => {
    console.log('[SW] Activate event triggered');
    event.waitUntil(
        caches.keys().then(keys => {
            return Promise.all(
                keys.filter(key => key !== CACHE_NAME && key !== DYNAMIC_CACHE)
                    .map(key => {
                        console.log('[SW] Deleting old cache:', key);
                        return caches.delete(key);
                    })
            );
        }).then(() => {
            console.log('[SW] Claiming clients...');
            return self.clients.claim();
        })
    );
});

self.addEventListener('fetch', event => {
    if (event.request.method !== 'GET') return;
    if (event.request.url.includes('/offline-sync/invoices/sync')) return;

    const isNavigate = event.request.mode === 'navigate' || event.request.url.includes('/pos/create');

    if (isNavigate) {
        event.respondWith(
            new Promise((resolve, reject) => {
                const timeoutId = setTimeout(() => reject(new Error('Network timeout')), 3000);
                
                fetch(event.request).then(networkResponse => {
                    clearTimeout(timeoutId);
                    if (networkResponse.ok) {
                        const clonedResponse = networkResponse.clone();
                        caches.open(CACHE_NAME).then(cache => {
                            cache.put('/pos/create', clonedResponse);
                        });
                        resolve(networkResponse);
                    } else {
                        reject(new Error('Server returned ' + networkResponse.status));
                    }
                }).catch(err => {
                    clearTimeout(timeoutId);
                    reject(err);
                });
            }).catch(err => {
                console.warn('[SW] Navigation fetch failed, falling back to cache. Reason:', err.message);
                return caches.match('/pos/create', { ignoreSearch: true }).then(cachedResponse => {
                    if (cachedResponse) {
                        console.log('[SW] Served /pos/create from cache.');
                        return cachedResponse;
                    }
                    console.error('[SW] /pos/create not found in cache!');
                    return new Response('Offline mode not ready. Please connect to internet to cache POS.', {
                        status: 503,
                        headers: { 'Content-Type': 'text/plain' }
                    });
                });
            })
        );
        return;
    }

    event.respondWith(
        caches.match(event.request, { ignoreSearch: true }).then(cachedResponse => {
            if (cachedResponse) {
                if (navigator.onLine) {
                    fetch(event.request).then(networkResponse => {
                        if (networkResponse.ok) {
                            caches.open(DYNAMIC_CACHE).then(cache => cache.put(event.request, networkResponse));
                        }
                    }).catch(() => {});
                }
                return cachedResponse;
            }

            return fetch(event.request).then(networkResponse => {
                if (networkResponse.ok) {
                    const clonedResponse = networkResponse.clone();
                    caches.open(DYNAMIC_CACHE).then(cache => cache.put(event.request, clonedResponse));
                }
                return networkResponse;
            }).catch(() => {
                return new Response('', { status: 503 });
            });
        })
    );
});

self.addEventListener('sync', event => {
    if (event.tag === 'sync-offline-invoices') {
        event.waitUntil(
            self.clients.matchAll().then(clients => {
                clients.forEach(client => client.postMessage({ action: 'trigger_invoice_sync' }));
            })
        );
    }
});
