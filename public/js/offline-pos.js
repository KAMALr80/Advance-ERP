/**
 * Enhanced Offline POS Module
 * Handles all POS functionality in offline mode
 */

const OfflinePOS = {
    isInitialized: false,
    cachedProducts: [],
    cachedCustomers: [],
    
    async init() {
        if (this.isInitialized) return;
        
        console.log('[OfflinePOS] Initializing...');
        
        // Load cached data on initialization
        await this.loadCachedData();
        
        // Setup event listeners for offline-specific functionality
        this.setupEventListeners();
        
        this.isInitialized = true;
        console.log('[OfflinePOS] Initialized successfully');
    },
    
    async loadCachedData() {
        try {
            if (window.OfflineDBManager) {
                this.cachedProducts = await OfflineDBManager.getProducts();
                this.cachedCustomers = await OfflineDBManager.getCustomers();
                console.log('[OfflinePOS] Loaded', this.cachedProducts.length, 'products and', this.cachedCustomers.length, 'customers');
            }
        } catch (error) {
            console.error('[OfflinePOS] Error loading cached data:', error);
        }
    },
    
    setupEventListeners() {
        // Override product search when offline
        if ($('#search_product').length) {
            this.overrideProductSearch();
        }
        
        // Override customer selection when offline
        if ($('#customer_id').length) {
            this.overrideCustomerSelection();
        }
        
        // Listen for online/offline events to refresh cache
        window.addEventListener('online', () => {
            console.log('[OfflinePOS] Back online, refreshing cache...');
            setTimeout(() => this.loadCachedData(), 1000);
        });
    },
    
    overrideProductSearch() {
        const self = this;
        
        $('#search_product').autocomplete('option', 'source', function(request, response) {
            if (!navigator.onLine && window.OfflineDBManager) {
                // Use offline search
                OfflineDBManager.searchProducts(request.term).then(products => {
                    const formattedProducts = products.map(p => ({
                        id: p.variation_id,
                        variation_id: p.variation_id,
                        product_id: p.product_id,
                        label: p.name + (p.variation ? ' - ' + p.variation : ''),
                        value: p.name,
                        sku: p.sku,
                        sub_sku: p.sub_sku,
                        item_code: p.item_code,
                        barcode_type: p.barcode_type,
                        enable_stock: p.enable_stock,
                        qty_available: p.qty_available || 0,
                        selling_price: p.selling_price,
                        tax_id: p.tax_id,
                        unit: p.unit
                    }));
                    response(formattedProducts);
                }).catch(err => {
                    console.error('[OfflinePOS] Search error:', err);
                    response([]);
                });
            } else {
                // Use online search (default behavior)
                var price_group = '';
                var search_fields = [];
                $('.search_fields:checked').each(function(i) {
                    search_fields[i] = $(this).val();
                });
                search_fields.push("item_code");
                
                if ($('#price_group').length > 0) {
                    price_group = $('#price_group').val();
                }
                
                $.getJSON('/products/list', {
                    price_group: price_group,
                    location_id: $('input#location_id').val(),
                    term: request.term,
                    not_for_selling: 0,
                    search_fields: search_fields
                }, response);
            }
        });
        
        // Override select callback for offline stock validation
        $('#search_product').autocomplete('option', 'select', function(event, ui) {
            if (ui.item) {
                if (!navigator.onLine) {
                    // Validate stock offline before adding
                    if (!self.validateStockOffline(ui.item)) {
                        toastr.error('Out of stock! Available: ' + (ui.item.qty_available || 0));
                        return false;
                    }
                }
                // Call original pos_product_row function
                if (typeof pos_product_row === 'function') {
                    pos_product_row(ui.item.variation_id);
                }
            }
        });
        
        console.log('[OfflinePOS] Product search overridden for offline mode');
    },
    
    overrideCustomerSelection() {
        const self = this;
        
        // Store original ajax settings
        const originalSelect2Settings = $('#customer_id').data('select2-options');
        
        $('#customer_id').on('select2:opening', function(e) {
            if (!navigator.onLine && window.OfflineDBManager) {
                // Prevent AJAX call and use cached customers
                e.preventDefault();
                
                OfflineDBManager.getCustomers().then(customers => {
                    const select2Data = customers.map(c => ({
                        id: c.id,
                        text: c.name,
                        supplier_business_name: c.supplier_business_name,
                        address_line_1: c.address_line_1,
                        address_line_2: c.address_line_2,
                        city: c.city,
                        state: c.state,
                        zip_code: c.zip_code,
                        mobile: c.mobile,
                        email: c.email,
                        total_rp: c.total_rp,
                        balance: c.balance,
                        opening_balance: c.opening_balance,
                        opening_balance_paid: c.opening_balance_paid,
                        new_calc_balance: c.new_calc_balance,
                        customer_group_id: c.customer_group_id,
                        pay_term_number: c.pay_term_number,
                        pay_term_type: c.pay_term_type
                    }));
                    
                    // Populate dropdown with cached data
                    const $this = $(this);
                    $this.empty();
                    
                    select2Data.forEach(customer => {
                        const option = new Option(
                            customer.text, 
                            customer.id, 
                            false, 
                            false
                        );
                        $(option).data('customer-data', customer);
                        $this.append(option);
                    });
                    
                    // Trigger change to update UI
                    $this.trigger('change');
                    
                    // Close and reopen to show results
                    $this.select2('close');
                    $this.select2('open');
                });
            }
        });
        
        console.log('[OfflinePOS] Customer selection configured for offline mode');
    },
    
    validateStockOffline(product) {
        if (!product) return false;
        
        if (product.enable_stock == 0) {
            return true; // Stock tracking disabled
        }
        
        // Check if overselling is allowed
        const isOversellingAllowed = $('input#is_overselling_allowed').length > 0;
        
        if (product.qty_available > 0) {
            return true;
        }
        
        if (isOversellingAllowed && product.qty_available < 0) {
            return true;
        }
        
        return false;
    },
    
    calculatePriceOffline(product, customerGroup = null) {
        if (!product) return 0;
        
        let price = product.selling_price || 0;
        
        // Apply customer group pricing if available in cache
        if (customerGroup && product.group_prices) {
            const groupPrice = product.group_prices.find(gp => gp.price_group_id == customerGroup);
            if (groupPrice && groupPrice.price) {
                price = groupPrice.price;
            }
        }
        
        return parseFloat(price);
    },
    
    async addToCart(variationId) {
        if (!variationId) {
            toastr.error('Product not found');
            return false;
        }
        
        // Find product in cache
        const product = this.cachedProducts.find(p => p.variation_id == variationId);
        
        if (!product) {
            toastr.error('Product not found in cache');
            return false;
        }
        
        // Validate stock
        if (!this.validateStockOffline(product)) {
            toastr.error('Out of stock! Available: ' + (product.qty_available || 0));
            return false;
        }
        
        // Get customer group for pricing
        const customerGroupId = $('#customer_id').length ? $('#customer_id').val() : null;
        const price = this.calculatePriceOffline(product, customerGroupId);
        
        // Add to cart using existing function with calculated price
        if (typeof pos_product_row === 'function') {
            pos_product_row(variationId);
            
            // Update price if different from default
            if (price > 0 && price !== product.selling_price) {
                setTimeout(() => {
                    const row = $(`input.pos_variation_id[value="${variationId}"]`).closest('tr');
                    if (row.length) {
                        row.find('.pos_unit_price').val(price).trigger('change');
                    }
                }, 100);
            }
            return true;
        }
        
        return false;
    },
    
    getCartTotal() {
        let total = 0;
        $('table#pos_table tbody tr').each(function() {
            const lineTotal = __read_number($(this).find('input.pos_line_total'));
            total += lineTotal;
        });
        return total;
    },
    
    async loadDraftInvoices() {
        if (!window.OfflineDBManager) {
            toastr.error('Offline database not initialized');
            return;
        }
        
        try {
            const pendingInvoices = await OfflineDBManager.getPendingInvoices();
            
            if (pendingInvoices.length === 0) {
                toastr.info('No draft invoices found');
                return;
            }
            
            // Update draft count in UI
            $('#draft-count').text(pendingInvoices.length);
            
            // Show list of pending invoices
            let invoiceList = '<ul style="max-height: 300px; overflow-y: auto;">';
            pendingInvoices.forEach(inv => {
                const data = inv.data || {};
                const date = new Date(data.transaction_date || inv.created_at).toLocaleString();
                const total = parseFloat(data.final_total || 0).toFixed(2);
                invoiceList += `<li style="padding: 5px; border-bottom: 1px solid #eee;">
                    <strong>${data.invoice_no || 'DRAFT'}</strong> - ${date} - ₹${total}
                    <br><small>Items: ${(data.products || []).length}, Customer ID: ${data.contact_id || 'N/A'}</small>
                </li>`;
            });
            invoiceList += '</ul>';
            
            toastr.info(invoiceList, `Pending Invoices (${pendingInvoices.length})`, { 
                timeOut: 0, 
                extendedTimeOut: 0,
                closeButton: true,
                allowHtml: true
            });
            
        } catch (error) {
            console.error('[OfflinePOS] Error loading drafts:', error);
            toastr.error('Failed to load draft invoices');
        }
    },
    
    refreshCache() {
        return this.loadCachedData();
    }
};

// Initialize when document is ready
$(document).ready(function() {
    // Wait for other modules to initialize first
    setTimeout(() => {
        OfflinePOS.init();
    }, 500);
});

// Export for global access
window.OfflinePOS = OfflinePOS;
