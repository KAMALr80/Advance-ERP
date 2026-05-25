<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Verifying | {{ config('app.name', 'ERP Wholesale') }}</title>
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
    </style>
</head>
<body class="min-h-screen text-slate-200 antialiased flex flex-col justify-between py-8 px-4 sm:px-6 lg:px-8">
    <!-- Top Header / Logo -->
    <div class="max-w-xl mx-auto w-full flex justify-between items-center mb-8">
        <div class="flex items-center space-x-3">
            <div class="bg-indigo-600 text-white p-2.5 rounded-xl shadow-lg shadow-indigo-500/20">
                <i class="fa-solid fa-building-columns text-xl"></i>
            </div>
            <div>
                <span class="text-xl font-extrabold tracking-tight text-white block">{{ config('app.name', 'ERP WHOLESALE') }}</span>
                <span class="text-xs uppercase tracking-widest text-slate-400 font-semibold">Secure Merchant Portal</span>
            </div>
        </div>
        <div class="flex items-center space-x-2 text-slate-400 text-sm">
            <i class="fa-solid fa-clock text-amber-500 animate-pulse"></i>
            <span class="font-medium">Verification Pending</span>
        </div>
    </div>

    <!-- Main Container -->
    <main class="max-w-xl mx-auto w-full">
        <div class="glass-panel rounded-2xl p-8 shadow-2xl text-center border-t-4 border-amber-500 relative overflow-hidden">
            <!-- Subtle background glow -->
            <div class="absolute -right-16 -top-16 w-32 h-32 bg-amber-500/10 rounded-full blur-3xl"></div>
            <div class="absolute -left-16 -bottom-16 w-32 h-32 bg-indigo-500/10 rounded-full blur-3xl"></div>

            <!-- Glowing Animating Icon -->
            <div class="relative inline-flex items-center justify-center mb-6">
                <div class="absolute inset-0 rounded-full bg-amber-500/20 animate-ping opacity-40"></div>
                <div class="bg-amber-500/10 text-amber-400 p-6 rounded-full border border-amber-500/30 relative">
                    <i class="fa-solid fa-file-invoice-dollar text-4xl animate-pulse"></i>
                </div>
            </div>

            <!-- Status Headers -->
            <h1 class="text-2xl font-black text-white tracking-tight mb-2">Proof of Payment Received!</h1>
            <p class="text-slate-400 text-sm max-w-sm mx-auto leading-relaxed mb-6">
                Your Zelle transaction is currently being matched against our business bank ledger. This process is typically completed within a few minutes.
            </p>

            <!-- Verification Metadata details -->
            <div class="bg-slate-900/60 rounded-xl p-5 border border-slate-800/80 text-left space-y-3.5 mb-6">
                <div class="flex justify-between items-center text-xs pb-2 border-b border-slate-800/80">
                    <span class="text-slate-400 uppercase tracking-wider font-semibold">Verification Status</span>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-widest bg-amber-500/10 text-amber-300 border border-amber-500/20">Pending Match</span>
                </div>
                <div class="flex justify-between items-center text-sm">
                    <span class="text-slate-400 font-medium">Zelle Matching Memo</span>
                    <strong class="text-white select-all font-mono tracking-wider">{{ $payment_link->zelle_memo ?: 'N/A' }}</strong>
                </div>
                <div class="flex justify-between items-center text-sm">
                    <span class="text-slate-400 font-medium">Amount Submitted</span>
                    <strong class="text-lg text-emerald-400 font-extrabold">${{ number_format($payment_link->total_amount, 2) }}</strong>
                </div>
                <div class="flex justify-between items-start text-sm">
                    <span class="text-slate-400 font-medium pt-0.5">Associated Invoices</span>
                    <div class="text-right space-y-1">
                        @foreach($payment_link->items as $item)
                            <div class="text-white font-semibold text-xs bg-slate-800/60 border border-slate-700/40 px-2 py-0.5 rounded inline-block">
                                {{ $item->transaction->invoice_no }}
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Uploaded Screenshot Image Preview -->
            @if($payment_link->zelle_receipt)
                <div class="space-y-2 mb-6">
                    <span class="text-slate-400 text-xs font-bold uppercase tracking-wider block text-left">Your Uploaded Screenshot</span>
                    <div class="rounded-xl overflow-hidden border border-slate-700/40 bg-slate-950/50 p-2 relative group max-h-48 flex items-center justify-center">
                        @if(strtolower(pathinfo($payment_link->zelle_receipt, PATHINFO_EXTENSION)) === 'pdf')
                            <div class="py-8 text-center text-slate-400 space-y-2 w-full">
                                <i class="fa-regular fa-file-pdf text-4xl text-rose-500"></i>
                                <p class="text-xs font-semibold">Uploaded Document: PDF Receipt</p>
                            </div>
                        @else
                            <img src="{{ asset($payment_link->zelle_receipt) }}" alt="Zelle Proof" class="max-h-44 object-contain rounded-lg shadow-inner">
                        @endif
                    </div>
                </div>
            @endif

            <!-- Safe Zone / Disclaimer -->
            <div class="flex items-center space-x-2.5 bg-indigo-500/5 text-indigo-300 border border-indigo-500/15 p-4 rounded-xl text-xs text-left leading-relaxed">
                <i class="fa-solid fa-shield-halved text-lg text-indigo-400"></i>
                <p>
                    Once our accounts team confirms the transaction matches our ledger, you will receive an automated email confirmation, and your invoice(s) will be instantly marked paid.
                </p>
            </div>
        </div>
    </main>

    <!-- Footer Copyright -->
    <footer class="max-w-xl mx-auto w-full text-center text-slate-500 text-xs border-t border-slate-800/80 pt-6">
        <p>&copy; {{ date('Y') }} {{ config('app.name', 'ERP Wholesale') }}. All rights reserved.</p>
        <p class="mt-1">Powered by Advanced Agentic ERP Payment Protocol.</p>
    </footer>
</body>
</html>
