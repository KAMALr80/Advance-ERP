const PrinterManager = {
    settings: {
        width: '80mm', // or '58mm'
        autoPrint: true
    },

    async init() {
        if (window.OfflineDBManager) {
            const posSettings = await OfflineDBManager.getSetting('pos_settings');
            if (posSettings) {
                this.settings.width = posSettings.printer_width || '80mm';
                this.settings.autoPrint = posSettings.auto_print ?? true;
            }
        }
    },

    printReceipt(htmlContent) {
        const printWindow = window.open('', '_blank', `width=400,height=600`);
        if (!printWindow) {
            alert('Popup blocked. Allow popups to print receipts.');
            return;
        }

        const widthStyle = this.settings.width === '58mm' ? 'width: 58mm;' : 'width: 80mm;';

        printWindow.document.write(`
            <html>
            <head>
                <title>Receipt</title>
                <style>
                    @page { margin: 0; }
                    body { font-family: monospace; ${widthStyle} margin: auto; padding: 10px; font-size: 12px; }
                    table { width: 100%; border-collapse: collapse; }
                    td, th { text-align: left; padding: 2px 0; }
                    .text-right { text-align: right; }
                    .text-center { text-align: center; }
                    .divider { border-bottom: 1px dashed #000; margin: 5px 0; }
                </style>
            </head>
            <body>
                ${htmlContent}
            </body>
            </html>
        `);

        printWindow.document.close();
        printWindow.focus();

        setTimeout(() => {
            printWindow.print();
            printWindow.close();
        }, 500);
    },

    generateInvoiceHTML(invoiceData, businessData) {
        let itemsHTML = '';
        if (invoiceData.products) {
            invoiceData.products.forEach(item => {
                const qty = item.quantity || 1;
                const price = item.unit_price || 0;
                itemsHTML += `
                    <tr>
                        <td>${item.product_name || item.name}</td>
                        <td class="text-center">${qty}</td>
                        <td class="text-right">${(qty * price).toFixed(2)}</td>
                    </tr>
                `;
            });
        }

        return `
            <div class="text-center">
                <h2>${businessData ? businessData.name : 'Offline Store'}</h2>
                <p>${businessData ? businessData.address : ''}</p>
            </div>
            <div class="divider"></div>
            <div>Invoice: ${invoiceData.invoice_no || 'OFFLINE'}</div>
            <div>Date: ${new Date().toLocaleString()}</div>
            <div class="divider"></div>
            <table>
                <thead>
                    <tr>
                        <th>Item</th>
                        <th class="text-center">Qty</th>
                        <th class="text-right">Total</th>
                    </tr>
                </thead>
                <tbody>
                    ${itemsHTML}
                </tbody>
            </table>
            <div class="divider"></div>
            <div class="text-right">
                <strong>Grand Total: ${(invoiceData.final_total || 0).toFixed(2)}</strong>
            </div>
            <div class="divider"></div>
            <div class="text-center">
                <p>Thank you for your visit!</p>
            </div>
        `;
    }
};

window.PrinterManager = PrinterManager;

$(document).ready(function() {
    PrinterManager.init();
});
