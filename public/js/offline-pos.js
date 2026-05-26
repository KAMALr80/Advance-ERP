/**
 * OfflinePOS Module
 * ONLINE  → sab kuch direct server/database se — cache bilkul use nahi
 * OFFLINE → IndexedDB cache se data le
 */

const OfflinePOS = {
    isInitialized: false,
    cachedProducts: [],
    cachedCustomers: [],

    async init() {
        if (this.isInitialized) return;

        // Patch $.ajax to route online/offline correctly
        this.patchAjax();

        // Patch autocomplete search
        this.patchAutocomplete();

        // Patch addToDataTableOne
        this.patchAddToDataTableOne();

        // If offline on load, pre-load cache into memory
        if (!navigator.onLine) {
            await this.loadCachedData();
        }

        // When coming back online — clear any stale cache reference, use live DB
        window.addEventListener('online', () => {
            console.log('[OfflinePOS] Online — switching to live database');
            this.cachedProducts = [];
            this.cachedCustomers = [];
        });

        // When going offline — load cache into memory
        window.addEventListener('offline', () => {
            console.log('[OfflinePOS] Offline — loading cache');
            this.loadCachedData();
        });

        this.isInitialized = true;
        console.log('[OfflinePOS] Initialized. Online:', navigator.onLine);
    },

    async loadCachedData() {
        try {
            if (window.OfflineDBManager) {
                this.cachedProducts = await OfflineDBManager.getProducts();
                this.cachedCustomers = await OfflineDBManager.getCustomers();
                console.log('[OfflinePOS] Cache loaded:', this.cachedProducts.length, 'products,', this.cachedCustomers.length, 'customers');
            }
        } catch (error) {
            console.error('[OfflinePOS] loadCachedData error:', error);
        }
    },

    /**
     * patchAjax — ONLINE: pass through to server. OFFLINE: intercept and use cache.
     */
    patchAjax() {
        const self = this;
        const originalAjax = $.ajax;

        $.ajax = function(arg1, arg2) {
            const options = typeof arg1 === 'object' ? arg1 : (arg2 || {});
            const url = typeof arg1 === 'string' ? arg1 : (options.url || '');

            // ---- ONLINE: let everything go directly to server ----
            if (navigator.onLine) {
                return originalAjax.apply($, arguments);
            }

            // ---- OFFLINE: intercept specific URLs and use cache ----

            // 1. get_product_row — build from cache
            if (url.includes('/sells/pos/get_product_row/')) {
                const parts = url.split('/');
                const variation_id = parts[parts.length - 2];
                self.generateOfflineProductRow(variation_id, options.data || {}).then(result => {
                    if (options.success) options.success(result);
                });
                return { abort: function() {} };
            }

            // 2. products/listone DataTable search — use cache
            if (url.includes('/products/listone')) {
                const termMatch = url.match(/term=([^&]*)/);
                const term = termMatch ? decodeURIComponent(termMatch[1]) : '';
                if (window.OfflineDBManager) {
                    OfflineDBManager.searchProducts(term).then(products => {
                        const dtData = products.map(p => ({
                            qty_available: '<div id="' + p.product_id + '">' + (p.qty_available || 0) + '</div>',
                            name: '<a href="#" class="product-link" onclick="addToDataTableOne(' + p.variation_id + ', ' + p.variation_id + ')">' + p.name + '</a>',
                            item_code: p.item_code || p.sku || '',
                            default_sell_price: p.selling_price || 0
                        }));
                        if (options.success) options.success({ data: dtData });
                    });
                } else {
                    if (options.success) options.success({ data: [] });
                }
                return { abort: function() {} };
            }

            // 3. check_catgeory — allow all when offline
            if (url.includes('/products/check_catgeory')) {
                if (options.success) options.success({ success: true });
                return { abort: function() {} };
            }

            // Everything else — try server (may fail offline, that's ok)
            return originalAjax.apply($, arguments);
        };
    },

    /**
     * patchAutocomplete — ONLINE: server search. OFFLINE: cache search.
     */
    patchAutocomplete() {
        const self = this;
        const selectors = ['#search_product', '#search_product_pos_one'];

        // Wait for autocomplete to be initialized
        setTimeout(() => {
            selectors.forEach(selector => {
                const el = $(selector);
                if (!el.length || !el.data('ui-autocomplete')) return;

                const originalSource = el.autocomplete('option', 'source');

                el.autocomplete('option', 'source', function(request, response) {
                    if (!navigator.onLine && window.OfflineDBManager) {
                        // OFFLINE: search cache
                        OfflineDBManager.searchProducts(request.term).then(products => {
                            const formatted = products.map(p => ({
                                label: p.name + (p.sku ? ' (' + p.sku + ')' : ''),
                                value: p.name,
                                id: p.variation_id,
                                variation_id: p.variation_id,
                                product_id: p.product_id,
                                qty_available: p.qty_available || 0,
                                enable_stock: p.enable_stock,
                                selling_price: p.selling_price,
                                sku: p.sku,
                                sub_sku: p.sub_sku,
                                item_code: p.item_code,
                                unit: p.unit
                            }));
                            response(formatted);
                        }).catch(() => response([]));
                    } else {
                        // ONLINE: use original server source
                        if (typeof originalSource === 'function') {
                            originalSource.call(this, request, response);
                        } else if (originalSource) {
                            $.getJSON(originalSource, { term: request.term }, response);
                        }
                    }
                });
            });
        }, 800);
    },

    /**
     * patchAddToDataTableOne — ONLINE: use original with server check.
     * OFFLINE: bypass server check_catgeory and add directly.
     */
    patchAddToDataTableOne() {
        const original = window.addToDataTableOne;
        window.addToDataTableOne = function(id, variation_id) {
            if (!navigator.onLine) {
                // Offline: skip check_catgeory AJAX, add directly
                if (typeof pos_product_row === 'function') {
                    pos_product_row(variation_id || id);
                }
            } else {
                // Online: use original function (server check_catgeory + pos_product_row)
                if (typeof original === 'function') {
                    original.apply(this, arguments);
                } else if (typeof pos_product_row === 'function') {
                    pos_product_row(variation_id || id);
                }
            }
        };
    },

    async generateOfflineProductRow(variation_id, data) {
        try {
            if (!window.OfflineDBManager) return { success: false };

            const product = await OfflineDBManager.db.products
                .where('variation_id')
                .equals(parseInt(variation_id))
                .first();

            if (!product) {
                toastr.error('Offline: Product not found in cache!');
                return { success: false, message: 'Product not found offline' };
            }

            const rowCount = $('#pos_table tbody tr.product_row').length;
            const unitPrice = product.selling_price || 0;

            const html = `
<tr class="product_row" data-row="${rowCount}">
    <td><img src="${product.product_image ? '/uploads/' + product.product_image : '/img/default.png'}" width="50" height="50"></td>
    <td>
        <span class="product_name">${product.name}</span>
        <input type="hidden" class="product_id" name="products[${rowCount}][product_id]" value="${product.product_id}">
        <input type="hidden" class="row_variation_id" name="products[${rowCount}][variation_id]" value="${variation_id}">
        <input type="hidden" class="pos_product_id" value="${product.product_id}">
        <input type="hidden" class="pos_variation_id" value="${variation_id}">
    </td>
    <td>
        <input type="text" class="form-control input_number pos_unit_price_inc_tax" 
               name="products[${rowCount}][unit_price_inc_tax]" value="${unitPrice}">
        <input type="hidden" class="pos_unit_price" value="${unitPrice}">
    </td>
    <td>
        <input type="text" class="form-control input_number pos_quantity" 
               name="products[${rowCount}][quantity]" value="1">
    </td>
    <td>${product.qty_available || 0}</td>
    <td><input type="hidden" class="pos_line_total" value="${unitPrice}">
        <span class="pos_line_totalamt_text">${unitPrice}</span>
    </td>
    <td><i class="fas fa-times remove-sale-line pos_remove_row text-danger" style="cursor:pointer;"></i></td>
</tr>`;

            return html;
        } catch (e) {
            console.error('[OfflinePOS] generateOfflineProductRow error:', e);
            return { success: false };
        }
    },

    async loadDraftInvoices() {
        if (!window.OfflineDBManager) return;
        try {
            const pending = await OfflineDBManager.getPendingInvoices();
            $('#draft-count').text(pending.length);
            if (pending.length === 0) {
                toastr.info('No offline draft invoices');
                return;
            }
            toastr.info(pending.length + ' offline draft invoice(s) pending sync', 'Drafts');
        } catch (e) {
            console.error('[OfflinePOS] loadDraftInvoices error:', e);
        }
    },

    refreshCache() {
        return this.loadCachedData();
    }
};

$(document).ready(function() {
    setTimeout(() => { OfflinePOS.init(); }, 600);
});

window.OfflinePOS = OfflinePOS;