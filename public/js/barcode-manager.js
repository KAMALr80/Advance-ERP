const BarcodeManager = {
    barcodeBuffer: '',
    lastKeyTime: Date.now(),
    scanTimeout: 50, // ms threshold for barcode scanner input

    init() {
        window.addEventListener('keypress', event => {
            if (event.target.tagName === 'INPUT' || event.target.tagName === 'TEXTAREA') {
                // If focus is already in search input, let it handle autocomplete naturally
                if (event.target.id === 'search_product') return;
            }

            const currentTime = Date.now();
            if (currentTime - this.lastKeyTime > this.scanTimeout) {
                this.barcodeBuffer = '';
            }

            this.lastKeyTime = currentTime;

            if (event.key === 'Enter' && this.barcodeBuffer.length > 2) {
                this.handleScan(this.barcodeBuffer);
                this.barcodeBuffer = '';
                event.preventDefault();
            } else if (event.key !== 'Enter') {
                this.barcodeBuffer += event.key;
            }
        });
    },

    async handleScan(barcode) {
        if (!window.OfflineDBManager) return;

        const products = await OfflineDBManager.searchProducts(barcode);
        if (products && products.length > 0) {
            // Find exact match SKU or item_code
            const match = products.find(p => p.sku === barcode || p.sub_sku === barcode || p.item_code === barcode) || products[0];
            if (window.pos_product_select) {
                window.pos_product_select(match);
            }
        } else {
            console.warn('Barcode not found in offline DB:', barcode);
        }
    }
};

window.BarcodeManager = BarcodeManager;

$(document).ready(function() {
    BarcodeManager.init();
});
