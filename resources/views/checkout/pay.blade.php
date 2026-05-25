<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Secure Checkout | {{ config('app.name', 'ERP Wholesale') }}</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Google Fonts: Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- FontAwesome 6 Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Stripe.js -->
    <script src="https://js.stripe.com/v3/"></script>
    <!-- Tesseract OCR JS Engine -->
    <script src="https://unpkg.com/tesseract.js@5.0.3/dist/tesseract.min.js"></script>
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
        .input-dark {
            background: rgba(15, 23, 42, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: #fff;
        }
        .input-dark:focus {
            border-color: #6366f1;
            box-shadow: 0 0 0 2px rgba(99, 102, 241, 0.2);
        }
    </style>
</head>
<body class="min-h-screen text-slate-200 antialiased flex flex-col justify-between py-2 px-4 sm:px-6 lg:px-8">
    <!-- Top Header / Logo -->
    <div class="max-w-6xl mx-auto w-full flex justify-between items-center mb-3">
        <div class="flex items-center space-x-2">
            <div class="bg-indigo-600 text-white p-2 rounded-xl shadow-lg shadow-indigo-500/20">
                <i class="fa-solid fa-building-columns text-base"></i>
            </div>
            <div>
                <span class="text-lg font-extrabold tracking-tight text-white block leading-tight">{{ config('app.name', 'ERP WHOLESALE') }}</span>
                <span class="text-[9px] uppercase tracking-widest text-slate-400 font-bold block">Secure Merchant Portal</span>
            </div>
        </div>
        <div class="flex items-center space-x-1.5 text-slate-400 text-xs">
            <i class="fa-solid fa-lock text-emerald-500"></i>
            <span class="font-medium">256-bit SSL Encryption</span>
        </div>
    </div>

    <!-- Main Container -->
    <main class="max-w-6xl mx-auto w-full grid grid-cols-1 lg:grid-cols-12 gap-4 items-start mb-4">
        <!-- Left Side: Customer & Invoice Details -->
        <div class="lg:col-span-7 space-y-3">
            <!-- Customer Details Card -->
            <div class="glass-panel rounded-xl p-4 shadow-xl">
                <h2 class="text-sm font-bold text-white mb-2.5 flex items-center">
                    <i class="fa-regular fa-user text-indigo-400 mr-2"></i> Customer Information
                </h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <div>
                        <span class="text-slate-400 block text-[10px] font-semibold uppercase tracking-wider">Company / Name</span>
                        <span class="text-white font-semibold">{{ $customer->supplier_business_name ?: $customer->name }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[10px] font-semibold uppercase tracking-wider">Email Address</span>
                        <span class="text-slate-300 font-medium">{{ $customer->email ?: 'N/A' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[10px] font-semibold uppercase tracking-wider">Mobile / Phone</span>
                        <span class="text-slate-300 font-medium">{{ $customer->mobile }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[10px] font-semibold uppercase tracking-wider">Billing Address</span>
                        <span class="text-slate-300 font-medium truncate block">
                            {{ $customer->landmark ? $customer->landmark . ', ' : '' }}
                            {{ $customer->city ? $customer->city . ', ' : '' }}
                            {{ $customer->state ? $customer->state . ', ' : '' }}
                            {{ $customer->country ?: 'United States' }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Invoices List Card -->
            <div class="glass-panel rounded-xl p-4 shadow-xl">
                <h2 class="text-sm font-bold text-white mb-2.5 flex items-center">
                    <i class="fa-regular fa-file-lines text-indigo-400 mr-2"></i> Outstanding Invoices
                </h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-slate-700/50 text-slate-400 text-[10px] font-bold uppercase tracking-wider">
                                <th class="pb-2">Invoice No</th>
                                <th class="pb-2">Due Date</th>
                                <th class="pb-2 text-right">Balance Due</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-700/30 text-xs">
                            @foreach($items as $item)
                                <tr>
                                    <td class="py-2 font-semibold text-white">
                                        <i class="fa-solid fa-receipt text-slate-500 mr-1.5"></i> {{ $item->transaction->invoice_no }}
                                    </td>
                                    <td class="py-2 text-slate-300">
                                        {{ $item->transaction->pay_term_number ? Carbon\Carbon::parse($item->transaction->transaction_date)->addDays($item->transaction->pay_term_number)->format('M d, Y') : 'Due on Receipt' }}
                                    </td>
                                    <td class="py-2 text-right font-bold text-white">
                                        ${{ number_format($item->amount, 2) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Right Side: Pay Widget / Gateways -->
        <div class="lg:col-span-5">
            <div class="glass-panel rounded-xl p-4 shadow-xl border-t-4 border-indigo-500">
                <div class="pb-2.5 border-b border-slate-700/50 mb-3 flex items-center justify-between">
                    <div>
                        <span class="text-slate-400 text-[9px] font-bold uppercase tracking-widest block">Total Outstanding Due</span>
                        <span class="text-3xl font-extrabold text-white">${{ number_format($payment_link->total_amount, 2) }}</span>
                    </div>
                    <div class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-indigo-500/10 text-indigo-300 border border-indigo-500/20">
                        <i class="fa-regular fa-clock mr-1"></i> {{ Carbon\Carbon::parse($payment_link->expires_at)->format('M d, Y') }}
                    </div>
                </div>

                <!-- Payment Method Selection -->
                <div class="mb-3">
                    <label class="text-slate-400 text-[10px] font-bold uppercase tracking-wider block mb-2">Select Payment Method</label>
                    <div class="grid grid-cols-3 gap-2">
                        <!-- Stripe / Credit Card Selection -->
                        <button type="button" id="tab-stripe" onclick="switchGateway('stripe')" 
                            class="flex flex-col items-center justify-center p-2 rounded-lg border transition-all duration-200 {{ $gateway === 'stripe' ? 'border-indigo-500 bg-indigo-500/10 text-white' : 'border-slate-700 hover:border-slate-600 text-slate-400' }}">
                            <i class="fa-regular fa-credit-card text-base mb-1"></i>
                            <span class="text-[11px] font-semibold">Credit Card</span>
                        </button>
                        <!-- PayPal Selection -->
                        <button type="button" id="tab-paypal" onclick="switchGateway('paypal')" 
                            class="flex flex-col items-center justify-center p-2 rounded-lg border transition-all duration-200 {{ $gateway === 'paypal' ? 'border-indigo-500 bg-indigo-500/10 text-white' : 'border-slate-700 hover:border-slate-600 text-slate-400' }}">
                            <i class="fa-brands fa-paypal text-base mb-1"></i>
                            <span class="text-[11px] font-semibold">PayPal</span>
                        </button>
                        <!-- Zelle Selection -->
                        <button type="button" id="tab-zelle" onclick="switchGateway('zelle')" 
                            class="flex flex-col items-center justify-center p-2 rounded-lg border transition-all duration-200 {{ $gateway === 'zelle' ? 'border-indigo-500 bg-indigo-500/10 text-white' : 'border-slate-700 hover:border-slate-600 text-slate-400' }}">
                            <i class="fa-solid fa-money-bill-transfer text-base mb-1 text-emerald-400"></i>
                            <span class="text-[11px] font-semibold">Zelle (0%)</span>
                        </button>
                    </div>
                </div>

                <!-- Gateway Containers -->
                <!-- Stripe Container -->
                <div id="stripe-container" class="{{ $gateway === 'stripe' ? '' : 'hidden' }} space-y-3">
                    <form id="stripe-payment-form">
                        <div class="space-y-3">
                            <div>
                                <label class="text-slate-400 text-[10px] font-semibold block mb-1">Cardholder Name</label>
                                <input type="text" id="stripe-cardholder" required class="w-full input-dark rounded-lg px-3 py-2 text-xs focus:outline-none transition-all" placeholder="John Doe">
                            </div>
                            <div>
                                <label class="text-slate-400 text-[10px] font-semibold block mb-1">Card Details</label>
                                @if(!empty($stripe_pub_key))
                                    <div id="stripe-card-element" class="w-full input-dark rounded-lg px-3 py-2.5 focus:outline-none">
                                        <!-- Stripe Card Element Inject -->
                                    </div>
                                    <div id="card-errors" class="text-rose-500 text-[11px] mt-1 font-medium" role="alert"></div>
                                @elseif($allow_simulation)
                                    <div class="p-3 bg-indigo-500/5 rounded-lg border border-indigo-500/15 space-y-2">
                                        <div class="flex items-center space-x-1.5 text-indigo-400 text-[10px] font-semibold uppercase tracking-wider">
                                            <i class="fa-solid fa-flask text-xs"></i>
                                            <span>Simulation / Sandbox Mode Active</span>
                                        </div>
                                        <div class="grid grid-cols-1 gap-2">
                                            <input type="text" readonly class="w-full input-dark rounded-lg px-3 py-2 text-xs cursor-not-allowed text-slate-400" value="4242 •••• •••• 4242">
                                            <div class="grid grid-cols-2 gap-2">
                                                <input type="text" readonly class="w-full input-dark rounded-lg px-3 py-2 text-xs cursor-not-allowed text-slate-400" value="12 / 29">
                                                <input type="text" readonly class="w-full input-dark rounded-lg px-3 py-2 text-xs cursor-not-allowed text-slate-400" value="123">
                                            </div>
                                        </div>
                                    </div>
                                @else
                                    <div class="p-3 bg-rose-500/10 text-rose-300 border border-rose-500/20 rounded-lg text-[11px] font-semibold leading-relaxed">
                                        <i class="fa-solid fa-triangle-exclamation mr-1.5 text-rose-400"></i>
                                        Stripe Gateway is not configured.
                                    </div>
                                @endif
                            </div>

                            @if(!empty($stripe_pub_key) || $allow_simulation)
                                <button type="submit" id="stripe-submit-btn" class="w-full bg-indigo-600 hover:bg-indigo-500 active:bg-indigo-700 text-white font-bold py-2.5 px-4 rounded-lg shadow-lg shadow-indigo-600/30 transition-all flex items-center justify-center text-xs">
                                    <i class="fa-solid fa-lock mr-1.5"></i> Securely Pay ${{ number_format($payment_link->total_amount, 2) }}
                                </button>
                            @else
                                <button type="button" disabled class="w-full bg-slate-800 text-slate-500 font-bold py-2.5 px-4 rounded-lg cursor-not-allowed flex items-center justify-center text-xs">
                                    <i class="fa-solid fa-ban mr-1.5"></i> Payment Unavailable
                                </button>
                            @endif
                        </div>
                    </form>
                </div>

                <!-- PayPal Container -->
                <div id="paypal-container" class="{{ $gateway === 'paypal' ? '' : 'hidden' }} space-y-3">
                    <div class="p-3 bg-slate-800/40 rounded-lg border border-slate-700/50 flex items-start space-x-2">
                        <i class="fa-solid fa-circle-info text-sky-400 text-base mt-0.5"></i>
                        <p class="text-[11px] text-slate-300 leading-normal">
                            You will be redirected to PayPal's secure portal to complete your transaction with Credit/Debit card or PayPal balance.
                        </p>
                    </div>
                    <!-- PayPal SDK Script Loader -->
                    @if(!empty($paypal_client_id))
                        <script src="https://www.paypal.com/sdk/js?client-id={{ $paypal_client_id }}&currency=USD"></script>
                        <div id="paypal-button-container" class="w-full"></div>
                    @elseif($allow_simulation)
                        <div class="p-3 bg-indigo-500/5 rounded-lg border border-indigo-500/15 space-y-2 text-center">
                            <div class="flex items-center justify-center space-x-1.5 text-indigo-400 text-[10px] font-semibold uppercase tracking-wider">
                                <i class="fa-solid fa-flask text-xs"></i>
                                <span>Simulation / Sandbox Mode Active</span>
                            </div>
                            <button type="button" id="paypal-simulate-btn" onclick="processSimulatedPayment('paypal')" class="w-full bg-[#ffc439] hover:bg-[#f2ba36] text-[#111] font-bold py-2.5 px-4 rounded-lg transition-all flex items-center justify-center space-x-1.5 text-xs">
                                <i class="fa-brands fa-paypal"></i>
                                <span>Simulate PayPal Payment</span>
                            </button>
                        </div>
                    @else
                        <div class="p-3 bg-rose-500/10 text-rose-300 border border-rose-500/20 rounded-lg text-center text-[11px] font-semibold leading-relaxed">
                            <i class="fa-solid fa-triangle-exclamation mr-1.5 text-rose-400"></i>
                            PayPal Gateway is not configured.
                        </div>
                    @endif
                </div>

                <!-- Zelle Container -->
                <div id="zelle-container" class="{{ $gateway === 'zelle' ? '' : 'hidden' }} space-y-3">
                    <form id="zelle-payment-form" action="{{ route('pay_checkout_zelle_submit', $payment_link->token) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="p-3 bg-emerald-500/5 rounded-lg border border-emerald-500/15 space-y-3 text-xs">
                            <div class="flex items-center space-x-1.5 text-emerald-400 font-bold uppercase tracking-wider text-[10px]">
                                <i class="fa-solid fa-bolt-lightning text-xs"></i>
                                <span>Zero-Fee Zelle Transfer Instructions</span>
                            </div>
                            
                            <!-- Zelle account parameters in 2-column layout -->
                            <div class="grid grid-cols-2 gap-2">
                                <div class="flex items-center justify-between p-2 bg-slate-900/40 rounded-lg border border-slate-800">
                                    <div class="overflow-hidden">
                                        <span class="text-slate-400 block text-[9px] font-semibold uppercase tracking-wider leading-none mb-1">Business Name</span>
                                        <span class="text-white text-xs font-semibold block truncate" title="{{ config('app.name', 'ERP Wholesale') }}">{{ config('app.name', 'ERP Wholesale') }}</span>
                                    </div>
                                    <button type="button" onclick="copyToClipboard('{{ config('app.name', 'ERP Wholesale') }}', this)" class="px-2 py-1 rounded bg-slate-800 text-slate-300 hover:text-white transition-all text-[10px] flex items-center space-x-1 shrink-0">
                                        <i class="fa-regular fa-copy"></i> <span>Copy</span>
                                    </button>
                                </div>

                                <div class="flex items-center justify-between p-2 bg-slate-900/40 rounded-lg border border-slate-800">
                                    <div class="overflow-hidden">
                                        <span class="text-slate-400 block text-[9px] font-semibold uppercase tracking-wider leading-none mb-1">Zelle Email</span>
                                        <span class="text-white text-xs font-semibold block truncate select-all">billing@preview-29-10.test</span>
                                    </div>
                                    <button type="button" onclick="copyToClipboard('billing@preview-29-10.test', this)" class="px-2 py-1 rounded bg-slate-800 text-slate-300 hover:text-white transition-all text-[10px] flex items-center space-x-1 shrink-0">
                                        <i class="fa-regular fa-copy"></i> <span>Copy</span>
                                    </button>
                                </div>

                                <div class="flex items-center justify-between p-2 bg-slate-900/40 rounded-lg border border-slate-800">
                                    <div class="overflow-hidden">
                                        <span class="text-slate-400 block text-[9px] font-semibold uppercase tracking-wider leading-none mb-1">Zelle Phone</span>
                                        <span class="text-white text-xs font-semibold block truncate select-all">+1 (234) 567-8900</span>
                                    </div>
                                    <button type="button" onclick="copyToClipboard('+1 (234) 567-8900', this)" class="px-2 py-1 rounded bg-slate-800 text-slate-300 hover:text-white transition-all text-[10px] flex items-center space-x-1 shrink-0">
                                        <i class="fa-regular fa-copy"></i> <span>Copy</span>
                                    </button>
                                </div>

                                <div class="flex items-center justify-between p-2 bg-emerald-500/5 rounded-lg border border-emerald-500/20">
                                    <div class="overflow-hidden">
                                        <span class="text-emerald-400/80 block text-[9px] font-semibold uppercase tracking-wider leading-none mb-1">Amount to Pay</span>
                                        <span class="text-emerald-400 text-xs font-extrabold block truncate select-all">${{ number_format($payment_link->total_amount, 2) }}</span>
                                    </div>
                                    <button type="button" onclick="copyToClipboard('{{ number_format($payment_link->total_amount, 2) }}', this)" class="px-2 py-1 rounded bg-emerald-500/10 text-emerald-300 hover:text-white transition-all text-[10px] flex items-center space-x-1 shrink-0">
                                        <i class="fa-regular fa-copy"></i> <span>Copy</span>
                                    </button>
                                </div>
                            </div>

                            <!-- Unique Memo Reference -->
                            @php
                                $memo_code = 'ZELLE-' . strtoupper(substr($payment_link->token, 0, 8));
                            @endphp
                            <div class="p-2 bg-slate-900/80 rounded-lg border border-slate-700/40 flex items-center justify-between">
                                <div class="text-left">
                                    <span class="text-slate-400 text-[9px] uppercase font-bold tracking-wider block leading-none mb-1">Mandatory Memo</span>
                                    <strong class="text-xs text-emerald-400 font-extrabold select-all tracking-wider">{{ $memo_code }}</strong>
                                </div>
                                <button type="button" onclick="copyToClipboard('{{ $memo_code }}', this)" class="px-2 py-1 rounded bg-emerald-500/10 text-emerald-400 hover:text-white transition-all text-[10px] font-semibold flex items-center space-x-1">
                                    <i class="fa-regular fa-copy"></i> <span>Copy Memo</span>
                                </button>
                                <input type="hidden" name="zelle_memo" value="{{ $memo_code }}">
                                <input type="hidden" name="zelle_ocr_text" id="zelle_ocr_text_input" value="">
                                <input type="hidden" name="zelle_ocr_status" id="zelle_ocr_status_input" value="not_verified">
                            </div>

                            <!-- Image Screenshot Upload box -->
                            <div class="space-y-1">
                                <div class="relative border border-dashed border-slate-700 hover:border-emerald-500/50 rounded-lg p-2 text-center cursor-pointer transition-colors bg-slate-900/40" id="drop-zone">
                                    <input type="file" name="zelle_receipt" id="zelle_receipt" accept="image/*,application/pdf" required class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
                                    <div class="flex items-center justify-center space-x-1.5 text-slate-400 text-[11px]" id="upload-container">
                                        <i class="fa-solid fa-cloud-arrow-up text-slate-500 text-sm" id="upload-icon"></i>
                                        <span class="font-medium text-slate-300 truncate" id="upload-text">Upload payment screenshot receipt</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Submit button -->
                            <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-500 active:bg-emerald-700 text-white font-bold py-2.5 px-4 rounded-lg shadow-lg shadow-emerald-600/25 transition-all flex items-center justify-center text-xs">
                                <i class="fa-solid fa-paper-plane mr-1.5"></i> Submit Payment Proof for Verification
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Footer disclaimer inside widget -->
                <p class="text-center text-[11px] text-slate-400 mt-3 leading-tight">
                    By clicking to complete payment, you authorize the charge of ${{ number_format($payment_link->total_amount, 2) }} for the settled invoices.
                </p>
            </div>
        </div>
    </main>

    <!-- Footer Copyright -->
    <footer class="max-w-6xl mx-auto w-full text-center text-slate-500 text-[11px] border-t border-slate-800/80 pt-2 pb-1">
        <p>&copy; {{ date('Y') }} {{ config('app.name', 'ERP Wholesale') }}. All rights reserved.</p>
        <p class="mt-0.5">Powered by Advanced Agentic ERP Payment Protocol.</p>
    </footer>

    <!-- Frontend Payment Handling Engine -->
    <script>
        var activeGateway = "{{ $gateway }}";

        function switchGateway(gateway) {
            activeGateway = gateway;
            
            // Toggle view visibility
            var stripeContainer = document.getElementById('stripe-container');
            var paypalContainer = document.getElementById('paypal-container');
            var zelleContainer = document.getElementById('zelle-container');
            
            var tabStripe = document.getElementById('tab-stripe');
            var tabPaypal = document.getElementById('tab-paypal');
            var tabZelle = document.getElementById('tab-zelle');

            if (gateway === 'stripe') {
                stripeContainer.classList.remove('hidden');
                paypalContainer.classList.add('hidden');
                zelleContainer.classList.add('hidden');
                
                tabStripe.className = "flex flex-col items-center justify-center p-3 rounded-xl border-2 transition-all duration-200 border-indigo-500 bg-indigo-500/10 text-white";
                tabPaypal.className = "flex flex-col items-center justify-center p-3 rounded-xl border-2 transition-all duration-200 border-slate-700 hover:border-slate-600 text-slate-400";
                tabZelle.className = "flex flex-col items-center justify-center p-3 rounded-xl border-2 transition-all duration-200 border-slate-700 hover:border-slate-600 text-slate-400";
            } else if (gateway === 'paypal') {
                stripeContainer.classList.add('hidden');
                paypalContainer.classList.remove('hidden');
                zelleContainer.classList.add('hidden');
                
                tabStripe.className = "flex flex-col items-center justify-center p-3 rounded-xl border-2 transition-all duration-200 border-slate-700 hover:border-slate-600 text-slate-400";
                tabPaypal.className = "flex flex-col items-center justify-center p-3 rounded-xl border-2 transition-all duration-200 border-indigo-500 bg-indigo-500/10 text-white";
                tabZelle.className = "flex flex-col items-center justify-center p-3 rounded-xl border-2 transition-all duration-200 border-slate-700 hover:border-slate-600 text-slate-400";
            } else if (gateway === 'zelle') {
                stripeContainer.classList.add('hidden');
                paypalContainer.classList.add('hidden');
                zelleContainer.classList.remove('hidden');
                
                tabStripe.className = "flex flex-col items-center justify-center p-3 rounded-xl border-2 transition-all duration-200 border-slate-700 hover:border-slate-600 text-slate-400";
                tabPaypal.className = "flex flex-col items-center justify-center p-3 rounded-xl border-2 transition-all duration-200 border-slate-700 hover:border-slate-600 text-slate-400";
                tabZelle.className = "flex flex-col items-center justify-center p-3 rounded-xl border-2 transition-all duration-200 border-emerald-500 bg-emerald-500/10 text-white";
            }
        }

        // Zelle file selection visual feedback
        document.addEventListener("DOMContentLoaded", function() {
            var fileInput = document.getElementById('zelle_receipt');
            var uploadText = document.getElementById('upload-text');
            var uploadIcon = document.getElementById('upload-icon');

            if (fileInput) {
                fileInput.addEventListener('change', function() {
                    if (fileInput.files.length > 0) {
                        var fileName = fileInput.files[0].name;
                        uploadText.textContent = "Selected: " + fileName;
                        uploadText.className = "text-xs font-semibold text-emerald-400";
                        uploadIcon.className = "fa-solid fa-circle-check text-2xl text-emerald-400 mb-1";
                    }
                });
            }
        });

        // --- STRIPE ELEMENTS INTEGRATION ---
        @if(!empty($stripe_pub_key))
            var stripe = Stripe("{{ $stripe_pub_key }}");
            var elements = stripe.elements();
            var style = {
                base: {
                    color: '#fff',
                    fontFamily: '"Inter", sans-serif',
                    fontSmoothing: 'antialiased',
                    fontSize: '14px',
                    '::placeholder': {
                        color: '#94a3b8'
                    }
                },
                invalid: {
                    color: '#f43f5e',
                    iconColor: '#f43f5e'
                }
            };
            var card = elements.create('card', { style: style });
            card.mount('#stripe-card-element');

            // Handle errors
            card.on('change', function(event) {
                var displayError = document.getElementById('card-errors');
                if (event.error) {
                    displayError.textContent = event.error.message;
                } else {
                    displayError.textContent = '';
                }
            });

            // Handle form submission
            var form = document.getElementById('stripe-payment-form');
            form.addEventListener('submit', function(event) {
                event.preventDefault();
                
                var submitBtn = document.getElementById('stripe-submit-btn');
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin mr-2"></i> Processing Charge...';

                @if(!empty($stripe_pub_key))
                    var name = document.getElementById('stripe-cardholder').value;

                    stripe.createPaymentMethod({
                        type: 'card',
                        card: card,
                        billing_details: {
                            name: name
                        }
                    }).then(function(result) {
                        if (result.error) {
                            var errorElement = document.getElementById('card-errors');
                            errorElement.textContent = result.error.message;
                            submitBtn.disabled = false;
                            submitBtn.innerHTML = '<i class="fa-solid fa-lock mr-2"></i> Securely Pay ${{ number_format($payment_link->total_amount, 2) }}';
                        } else {
                            fetchPayment('stripe', result.paymentMethod.id, false);
                        }
                    });
                @else
                    // Simulate Stripe Payment call
                    setTimeout(function() {
                        fetchPayment('stripe', 'mock_payment_method_id', true);
                    }, 1200);
                @endif
            });

            function fetchPayment(gateway, paymentMethodIdOrOrderId, isSimulation) {
                fetch("{{ route('pay_checkout_charge', $payment_link->token) }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        gateway: gateway,
                        payment_method_id: paymentMethodIdOrOrderId,
                        paypal_order_id: paymentMethodIdOrOrderId,
                        is_simulation: isSimulation
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        window.location.href = "{{ route('pay_checkout_success', $payment_link->token) }}";
                    } else {
                        alert("Payment failed: " + data.message);
                        resetButtons();
                    }
                })
                .catch(err => {
                    console.error(err);
                    alert("Network error: " + err.message);
                    resetButtons();
                });
            }

            function resetButtons() {
                var submitBtn = document.getElementById('stripe-submit-btn');
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = '<i class="fa-solid fa-lock mr-2"></i> Securely Pay ${{ number_format($payment_link->total_amount, 2) }}';
                }
                var simulateBtn = document.getElementById('paypal-simulate-btn');
                if (simulateBtn) {
                    simulateBtn.disabled = false;
                    simulateBtn.innerHTML = '<i class="fa-brands fa-paypal mr-2"></i> Simulate PayPal Payment';
                }
            }

            function processSimulatedPayment(gateway) {
                var simulateBtn = document.getElementById('paypal-simulate-btn');
                if (simulateBtn) {
                    simulateBtn.disabled = true;
                    simulateBtn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin mr-2"></i> Processing PayPal...';
                }
                setTimeout(function() {
                    fetchPayment(gateway, 'mock_paypal_order_id', true);
                }, 1200);
            }
        @else
            // Fallback functions when Stripe is completely absent
            function fetchPayment(gateway, paymentMethodIdOrOrderId, isSimulation) {
                fetch("{{ route('pay_checkout_charge', $payment_link->token) }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        gateway: gateway,
                        payment_method_id: paymentMethodIdOrOrderId,
                        paypal_order_id: paymentMethodIdOrOrderId,
                        is_simulation: isSimulation
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        window.location.href = "{{ route('pay_checkout_success', $payment_link->token) }}";
                    } else {
                        alert("Payment failed: " + data.message);
                        resetButtons();
                    }
                })
                .catch(err => {
                    console.error(err);
                    alert("Network error: " + err.message);
                    resetButtons();
                });
            }

            function resetButtons() {
                var submitBtn = document.getElementById('stripe-submit-btn');
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = '<i class="fa-solid fa-lock mr-2"></i> Securely Pay ${{ number_format($payment_link->total_amount, 2) }}';
                }
                var simulateBtn = document.getElementById('paypal-simulate-btn');
                if (simulateBtn) {
                    simulateBtn.disabled = false;
                    simulateBtn.innerHTML = '<i class="fa-brands fa-paypal mr-2"></i> Simulate PayPal Payment';
                }
            }

            function processSimulatedPayment(gateway) {
                var simulateBtn = document.getElementById('paypal-simulate-btn');
                if (simulateBtn) {
                    simulateBtn.disabled = true;
                    simulateBtn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin mr-2"></i> Processing PayPal...';
                }
                setTimeout(function() {
                    fetchPayment(gateway, 'mock_paypal_order_id', true);
                }, 1200);
            }

            // Simple form submission for simulation mode
            var form = document.getElementById('stripe-payment-form');
            if (form) {
                form.addEventListener('submit', function(event) {
                    event.preventDefault();
                    var submitBtn = document.getElementById('stripe-submit-btn');
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin mr-2"></i> Processing simulated card...';
                    setTimeout(function() {
                        fetchPayment('stripe', 'mock_payment_method_id', true);
                    }, 1200);
                });
            }
        @endif

        // --- PAYPAL CHECKOUT INTEGRATION ---
        @if(!empty($paypal_client_id))
            paypal.Buttons({
                createOrder: function(data, actions) {
                    return actions.order.create({
                        purchase_units: [{
                            amount: {
                                value: "{{ number_format($payment_link->total_amount, 2, '.', '') }}"
                            },
                            description: "Payment for Invoices: {{ $payment_link->items->map(function($item){ return $item->transaction->invoice_no; })->join(', ') }}"
                        }]
                    });
                },
                onApprove: function(data, actions) {
                    return actions.order.capture().then(function(details) {
                        // Notify local backend to reconcile database
                        return fetch("{{ route('pay_checkout_charge', $payment_link->token) }}", {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({
                                gateway: 'paypal',
                                paypal_order_id: data.orderID
                            })
                        })
                        .then(response => response.json())
                        .then(res => {
                            if (res.success) {
                                window.location.href = "{{ route('pay_checkout_success', $payment_link->token) }}";
                            } else {
                                alert("Database reconciliation failed: " + res.message);
                            }
                        });
                    });
                }
            }).render('#paypal-button-container');
        @endif

        function copyToClipboard(text, element) {
            if (navigator.clipboard) {
                navigator.clipboard.writeText(text).then(function() {
                    showCopiedFeedback(element);
                }, function() {
                    fallbackCopy(text, element);
                });
            } else {
                fallbackCopy(text, element);
            }
        }

        function showCopiedFeedback(element) {
            var original_html = element.innerHTML;
            element.classList.remove('bg-slate-800', 'bg-emerald-500/10', 'text-slate-300', 'text-emerald-300');
            element.classList.add('bg-emerald-600', 'text-white', 'border-emerald-600');
            element.innerHTML = '<i class="fa-solid fa-check"></i> <span>Copied!</span>';
            setTimeout(function() {
                element.classList.remove('bg-emerald-600', 'text-white', 'border-emerald-600');
                element.innerHTML = original_html;
            }, 1500);
        }

        function fallbackCopy(text, element) {
            var textarea = document.createElement("textarea");
            textarea.value = text;
            document.body.appendChild(textarea);
            textarea.select();
            try {
                document.execCommand("copy");
                showCopiedFeedback(element);
            } catch (err) {
                console.error("Fallback copy failed", err);
            }
            document.body.removeChild(textarea);
        }

        // Drag and drop / file change handler with real-time Tesseract OCR Scan!
        var dropZone = document.getElementById('drop-zone');
        var fileInput = document.getElementById('zelle_receipt');
        var uploadContainer = document.getElementById('upload-container');

        if (dropZone && fileInput) {
            // Prevent default drag behaviors
            ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
                dropZone.addEventListener(eventName, preventDefaults, false);
            });

            function preventDefaults(e) {
                e.preventDefault();
                e.stopPropagation();
            }

            // Highlight drop zone when item is dragged over
            ['dragenter', 'dragover'].forEach(eventName => {
                dropZone.addEventListener(eventName, () => dropZone.classList.add('border-emerald-500'), false);
            });

            ['dragleave', 'drop'].forEach(eventName => {
                dropZone.addEventListener(eventName, () => dropZone.classList.remove('border-emerald-500'), false);
            });

            // Handle dropped files
            dropZone.addEventListener('drop', handleDrop, false);

            function handleDrop(e) {
                var dt = e.dataTransfer;
                var files = dt.files;
                if (files.length) {
                    fileInput.files = files;
                    handleFileSelected(files[0]);
                }
            }

            // Handle standard file selection
            fileInput.addEventListener('change', function(e) {
                if (this.files && this.files.length) {
                    handleFileSelected(this.files[0]);
                }
            });

            function handleFileSelected(file) {
                if (file.type.startsWith('image/')) {
                    runOCR(file);
                } else {
                    // PDF Support without OCR text extraction
                    if (uploadContainer) {
                        uploadContainer.innerHTML = '<i class="fa-solid fa-file-pdf text-amber-500 text-sm"></i> <span class="text-amber-300 font-semibold truncate">' + file.name + ' loaded</span>';
                    }
                    var ocrStatusInput = document.getElementById('zelle_ocr_status_input');
                    if (ocrStatusInput) ocrStatusInput.value = 'not_verified';
                }
            }

            function runOCR(file) {
                if (uploadContainer) {
                    uploadContainer.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin text-emerald-400 text-sm"></i> <span class="text-emerald-400 font-semibold">AI Scan reading receipt...</span>';
                }
                
                var reader = new FileReader();
                reader.readAsDataURL(file);
                reader.onloadend = function() {
                    var base64data = reader.result;
                    
                    Tesseract.recognize(
                        base64data,
                        'eng',
                        { logger: m => console.log(m) }
                    ).then(({ data: { text } }) => {
                        console.log("OCR Result text:", text);
                        var ocrTextInput = document.getElementById('zelle_ocr_text_input');
                        if (ocrTextInput) ocrTextInput.value = text;
                        
                        var cleanText = text.toLowerCase().replace(/[^a-z0-9]/g, '');
                        var expectedMemo = "{{ strtolower($memo_code) }}".replace(/[^a-z0-9]/g, '');
                        var expectedAmount = "{{ number_format($payment_link->total_amount, 2, '.', '') }}";
                        var expectedAmountInt = "{{ number_format($payment_link->total_amount, 0, '', '') }}";
                        
                        var memoMatched = cleanText.includes(expectedMemo);
                        var amountMatched = cleanText.includes(expectedAmount) || cleanText.includes(expectedAmountInt);

                        var ocrStatusInput = document.getElementById('zelle_ocr_status_input');
                        if (ocrStatusInput) {
                            if (memoMatched && amountMatched) {
                                ocrStatusInput.value = 'matched';
                                uploadContainer.innerHTML = '<i class="fa-solid fa-circle-check text-emerald-400 text-base"></i> <span class="text-emerald-400 font-extrabold truncate">Verified! Memo & Amount matched.</span>';
                                dropZone.classList.add('bg-emerald-500/10', 'border-emerald-500');
                            } else if (memoMatched) {
                                ocrStatusInput.value = 'memo_matched';
                                uploadContainer.innerHTML = '<i class="fa-solid fa-circle-check text-indigo-400 text-base"></i> <span class="text-indigo-300 font-extrabold truncate">Verified! Memo code matched.</span>';
                                dropZone.classList.add('bg-indigo-500/10', 'border-indigo-500');
                            } else {
                                ocrStatusInput.value = 'mismatched';
                                uploadContainer.innerHTML = '<i class="fa-solid fa-triangle-exclamation text-amber-500 text-base"></i> <span class="text-amber-400 font-semibold truncate">Loaded. Verification pending review.</span>';
                                dropZone.classList.add('bg-slate-900/40', 'border-slate-700');
                            }
                        }
                    }).catch(err => {
                        console.error("OCR recognition error", err);
                        var ocrStatusInput = document.getElementById('zelle_ocr_status_input');
                        if (ocrStatusInput) ocrStatusInput.value = 'failed';
                        if (uploadContainer) {
                            uploadContainer.innerHTML = '<i class="fa-solid fa-file-image text-slate-400 text-sm"></i> <span class="text-slate-300 truncate">' + file.name + ' uploaded</span>';
                        }
                    });
                };
            }
        }
    </script>
</body>
</html>
