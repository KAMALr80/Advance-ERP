<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Successful | Secure Portal</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Google Fonts: Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- FontAwesome 6 Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 100%);
        }
        .glass-panel {
            background: rgba(30, 41, 59, 0.7);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        @media print {
            .d-print-none {
                display: none !important;
            }
        }
    </style>
</head>
<body class="min-h-screen text-slate-200 antialiased flex flex-col justify-between py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md mx-auto w-full my-auto text-center">
        <!-- Success Animation Icon -->
        <div class="mb-6 inline-flex items-center justify-center w-20 h-20 bg-emerald-500/10 text-emerald-400 rounded-full border border-emerald-500/20 shadow-2xl shadow-emerald-500/10">
            <i class="fa-solid fa-circle-check text-4xl animate-bounce"></i>
        </div>

        <!-- Success Message Header -->
        <h1 class="text-3xl font-extrabold text-white tracking-tight mb-2">Thank You!</h1>
        <p class="text-slate-400 text-sm mb-8 leading-relaxed">
            @if($already_paid)
                This payment was already settled. Thank you for your business!
            @else
                Your payment has been successfully captured and your invoice ledger has been settled.
            @endif
        </p>

        <!-- Transaction Details Card -->
        <div class="glass-panel rounded-2xl p-6 text-left shadow-2xl mb-8 space-y-4">
            <h2 class="text-sm font-bold text-slate-300 uppercase tracking-wider border-b border-slate-700/50 pb-2 mb-3">
                Transaction Receipt
            </h2>
            <div class="flex justify-between text-sm">
                <span class="text-slate-400">Merchant</span>
                <span class="text-white font-semibold">{{ config('app.name', 'ERP Wholesale') }}</span>
            </div>
            <div class="flex justify-between text-sm">
                <span class="text-slate-400">Total Settled</span>
                <span class="text-emerald-400 font-bold">${{ number_format($payment_link->total_amount, 2) }}</span>
            </div>
            <div class="flex justify-between text-sm">
                <span class="text-slate-400">Date Paid</span>
                <span class="text-slate-200 font-medium">{{ date('M d, Y H:i A') }}</span>
            </div>
            <div class="flex justify-between text-sm">
                <span class="text-slate-400">Status</span>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                    <i class="fa-solid fa-shield-halved mr-1 text-[10px]"></i> RECONCILED
                </span>
            </div>

            <!-- Paid Invoices List -->
            @if($payment_link && $payment_link->items->isNotEmpty())
                <div class="pt-4 border-t border-slate-700/50 space-y-2.5 d-print-none">
                    <span class="text-slate-400 text-[10px] font-bold uppercase tracking-wider block mb-1">Settled Invoices</span>
                    @foreach($payment_link->items as $item)
                        @if($item->transaction)
                            <div class="flex justify-between items-center text-xs">
                                <span class="text-slate-300 font-medium">
                                    <i class="fa-solid fa-file-invoice mr-1.5 text-indigo-400/80"></i>
                                    {{ $item->transaction->invoice_no }}
                                </span>
                                <button type="button" onclick="downloadInvoice({{ $item->transaction_id }})" class="text-emerald-400 hover:text-emerald-300 active:text-emerald-500 transition-all font-semibold flex items-center bg-emerald-500/10 px-2.5 py-1.5 rounded text-[11px]">
                                    <i class="fa-solid fa-download mr-1 text-[10px]"></i> Download PDF
                                </button>
                            </div>
                        @endif
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Action buttons -->
        <div class="space-y-3 d-print-none">
            <button onclick="downloadAllInvoices()" class="w-full bg-emerald-600 hover:bg-emerald-500 active:bg-emerald-700 text-white font-bold py-4 px-6 rounded-xl shadow-lg shadow-emerald-600/30 transition-all text-sm flex items-center justify-center space-x-2">
                <i class="fa-solid fa-cloud-arrow-down"></i>
                <span>Download All Invoices (PDF)</span>
            </button>
            <button onclick="window.print()" class="w-full bg-slate-800 hover:bg-slate-700 active:bg-slate-900 text-white font-semibold py-3.5 px-4 rounded-xl border border-slate-700/50 transition-all text-sm">
                <i class="fa-solid fa-print mr-2"></i> Print Confirmation Receipt
            </button>
        </div>
    </div>

    <!-- Copyright -->
    <footer class="text-center text-slate-600 text-xs py-4">
        <p>&copy; {{ date('Y') }} {{ config('app.name', 'ERP Wholesale') }}. All rights reserved.</p>
    </footer>

    <script>
        function downloadInvoice(id) {
            var url = "/v2/invoice-manager/print/" + id + "?download=1";
            var iframe = document.createElement('iframe');
            
            // Offscreen rendering to allow html2canvas to compute layout dimensions (resolves the blank PDF issue)
            iframe.style.position = 'absolute';
            iframe.style.width = '1024px';
            iframe.style.height = '1400px';
            iframe.style.left = '-9999px';
            iframe.style.top = '-9999px';
            iframe.style.border = 'none';
            
            iframe.src = url;
            document.body.appendChild(iframe);
            
            // Clean up the iframe after download completes
            setTimeout(function() {
                if (iframe && iframe.parentNode) {
                    iframe.parentNode.removeChild(iframe);
                }
            }, 10000);
        }

        function downloadAllInvoices() {
            var invoiceIds = @json($payment_link->items->pluck('transaction_id'));
            if (invoiceIds && invoiceIds.length > 0) {
                invoiceIds.forEach(function(id, index) {
                    // Stagger the downloads slightly (1 second apart) to prevent browser from blocking multiple downloads
                    setTimeout(function() {
                        downloadInvoice(id);
                    }, index * 1000);
                });
            }
        }
    </script>
</body>
</html>
