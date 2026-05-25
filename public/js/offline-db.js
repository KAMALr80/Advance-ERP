// --- public/js/offline-db.js (原始)
// // Initialize Dexie Offline Database
const offlineDB = new Dexie("POSOfflineDB");

offlineDB.version(1).stores({
    products: "id, product_id, variation_id, name, sku, sub_sku, item_code, barcode_type",
    customers: "id, name, mobile, email",
    invoices: "offline_id, invoice_no, status, final_total, transaction_date, sync_status",
    invoice_items: "++id, offline_id, product_id, variation_id, quantity, unit_price",
    sync_queue: "++id, offline_id, action, retry_count",
    settings: "key"
});

const OfflineDBManager = {
    db: offlineDB,
    async cacheProducts(products) {
        await offlineDB.products.clear();
        await offlineDB.products.bulkPut(products);
    },

    async getProducts() {
        return await offlineDB.products.toArray();
    },

    async searchProducts(query) {
        if (!query) return [];
        query = query.toLowerCase();
        return await offlineDB.products.filter(p =>
            (p.name && p.name.toLowerCase().includes(query)) ||
            (p.sku && p.sku.toLowerCase().includes(query)) ||
            (p.sub_sku && p.sub_sku.toLowerCase().includes(query)) ||
            (p.item_code && p.item_code.toLowerCase().includes(query)) ||
            (p.barcode_type && p.barcode_type.toLowerCase().includes(query))
        ).limit(50).toArray();
    },

    async getProductByVariationId(variationId) {
        return await offlineDB.products.where('variation_id').equals(parseInt(variationId)).first();
    },

    async cacheCustomers(customers) {
        await offlineDB.customers.clear();
        await offlineDB.customers.bulkPut(customers);
    },

    async getCustomers() {
        return await offlineDB.customers.toArray();
    },

    async getCustomerById(id) {
        return await offlineDB.customers.where('id').equals(parseInt(id)).first();
    },

    async saveOfflineInvoice(invoiceData) {
        const offlineId = invoiceData.offline_id || crypto.randomUUID();
        invoiceData.offline_id = offlineId;
        invoiceData.sync_status = 1; // 1 = pending
        invoiceData.transaction_date = invoiceData.transaction_date || new Date().toISOString();

        await offlineDB.invoices.put({
            offline_id: offlineId,
            invoice_no: invoiceData.invoice_no || `OFF-${Date.now()}`,
            status: invoiceData.status || 'final',
            final_total: invoiceData.final_total || 0,
            transaction_date: invoiceData.transaction_date,
            sync_status: 1,
            data: invoiceData
        });

        await offlineDB.sync_queue.put({
            offline_id: offlineId,
            action: 'sync_invoice',
            data: invoiceData,
            retry_count: 0
        });

        return offlineId;
    },

    async getPendingInvoices() {
        return await offlineDB.sync_queue.toArray();
    },

    async removePendingInvoice(id) {
        await offlineDB.sync_queue.delete(id);
    },

    async updateSyncStatus(offlineId, newStatus) {
        await offlineDB.invoices.update(offlineId, { sync_status: newStatus });
    },

    async cacheSettings(settings) {
        for (const [key, value] of Object.entries(settings)) {
            await offlineDB.settings.put({ key, value });
        }
    },

    async getSetting(key) {
        const entry = await offlineDB.settings.get(key);
        return entry ? entry.value : null;
    }
};

window.OfflineDBManager = OfflineDBManager;

// +++ public/js/offline-db.js (修改后)
// Initialize Dexie Offline Database
// const offlineDB = new Dexie("POSOfflineDB");

// offlineDB.version(1).stores({
//     products: "id, product_id, variation_id, name, sku, sub_sku, item_code, barcode_type",
//     customers: "id, name, mobile, email",
//     invoices: "offline_id, invoice_no, status, final_total, transaction_date, sync_status",
//     invoice_items: "++id, offline_id, product_id, variation_id, quantity, unit_price",
//     sync_queue: "++id, offline_id, action, retry_count",
//     settings: "key"
// });

// const OfflineDBManager = {
//     db: offlineDB,
//     async cacheProducts(products) {
//         await offlineDB.products.clear();
//         await offlineDB.products.bulkPut(products);
//     },

//     async getProducts() {
//         return await offlineDB.products.toArray();
//     },

//     async searchProducts(query) {
//         if (!query) return [];
//         query = query.toLowerCase();
//         return await offlineDB.products.filter(p =>
//             (p.name && p.name.toLowerCase().includes(query)) ||
//             (p.sku && p.sku.toLowerCase().includes(query)) ||
//             (p.sub_sku && p.sub_sku.toLowerCase().includes(query)) ||
//             (p.item_code && p.item_code.toLowerCase().includes(query)) ||
//             (p.barcode_type && p.barcode_type.toLowerCase().includes(query))
//         ).limit(50).toArray();
//     },

//     async getProductByVariationId(variationId) {
//         return await offlineDB.products.where('variation_id').equals(parseInt(variationId)).first();
//     },

//     async cacheCustomers(customers) {
//         await offlineDB.customers.clear();
//         await offlineDB.customers.bulkPut(customers);
//     },

//     async getCustomers() {
//         return await offlineDB.customers.toArray();
//     },

//     async getCustomerById(id) {
//         return await offlineDB.customers.where('id').equals(parseInt(id)).first();
//     },

//     async saveOfflineInvoice(invoiceData) {
//         const offlineId = invoiceData.offline_id || crypto.randomUUID();
//         invoiceData.offline_id = offlineId;
//         invoiceData.sync_status = 1; // 1 = pending
//         invoiceData.transaction_date = invoiceData.transaction_date || new Date().toISOString();

//         await offlineDB.invoices.put({
//             offline_id: offlineId,
//             invoice_no: invoiceData.invoice_no || `OFF-${Date.now()}`,
//             status: invoiceData.status || 'final',
//             final_total: invoiceData.final_total || 0,
//             transaction_date: invoiceData.transaction_date,
//             sync_status: 1,
//             data: invoiceData
//         });

//         await offlineDB.sync_queue.put({
//             offline_id: offlineId,
//             action: 'sync_invoice',
//             data: invoiceData,
//             retry_count: 0
//         });

//         return offlineId;
//     },

//     async getPendingInvoices() {
//         return await offlineDB.sync_queue.toArray();
//     },

//     async removePendingInvoice(id) {
//         await offlineDB.sync_queue.delete(id);
//     },

//     async updateSyncStatus(offlineId, newStatus) {
//         await offlineDB.invoices.update(offlineId, { sync_status: newStatus });
//     },

//     async cacheSettings(settings) {
//         for (const [key, value] of Object.entries(settings)) {
//             await offlineDB.settings.put({ key, value });
//         }
//     },

//     async getSetting(key) {
//         const entry = await offlineDB.settings.get(key);
//         return entry ? entry.value : null;
//     }
// };

// window.OfflineDBManager = OfflineDBManager;