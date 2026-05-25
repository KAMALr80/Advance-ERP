<?php

namespace App\Http\Controllers;

use App\PaymentLink;
use App\PaymentLinkItem;
use App\Transaction;
use App\TransactionPayment;
use App\Utils\TransactionUtil;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class CheckoutController extends Controller
{
    protected $transactionUtil;

    public function __construct(TransactionUtil $transactionUtil)
    {
        $this->transactionUtil = $transactionUtil;
    }

    /**
     * Show the checkout page to the customer.
     */
    public function showCheckout($token)
    {
        $payment_link = PaymentLink::where('token', $token)
            ->with(['customer', 'items.transaction'])
            ->first();

        if (!$payment_link) {
            abort(404, 'Payment Link not found.');
        }

        if ($payment_link->status == 'paid') {
            return view('checkout.success', [
                'payment_link' => $payment_link,
                'already_paid' => true
            ]);
        }

        if ($payment_link->status == 'pending_verification') {
            return view('checkout.verifying', [
                'payment_link' => $payment_link
            ]);
        }

        if (Carbon::now()->gt(Carbon::parse($payment_link->expires_at))) {
            return view('checkout.error', [
                'message' => 'This payment link has expired.'
            ]);
        }

        $customer = $payment_link->customer;
        $country = strtolower(trim($customer->country ?? ''));
        
        // Country-based routing rule
        $is_us = ($country === 'united states' || $country === 'us' || $country === 'usa' || $country === 'united states of america');
        $gateway = $is_us ? 'stripe' : 'paypal';

        // Query param override
        $gateway_param = request()->get('gateway');
        if (in_array(strtolower($gateway_param), ['stripe', 'paypal', 'zelle'])) {
            $gateway = strtolower($gateway_param);
        }

        // Retrieve keys from environment or fallback safely
        $stripe_pub_key = env('STRIPE_PUB_KEY') ?: config('services.stripe.key');
        $paypal_client_id = env('PAYPAL_CLIENT_ID') ?: config('services.paypal.client_id');

        $allow_simulation = app()->environment('local', 'testing') && env('ALLOW_PAYMENT_SIMULATION', true);

        return view('checkout.pay', [
            'payment_link' => $payment_link,
            'customer' => $customer,
            'items' => $payment_link->items,
            'gateway' => $gateway,
            'stripe_pub_key' => $stripe_pub_key,
            'paypal_client_id' => $paypal_client_id,
            'allow_simulation' => $allow_simulation
        ]);
    }

    /**
     * Process Stripe card payment or PayPal order completion.
     */
    public function processCharge(Request $request, $token)
    {
        $payment_link = PaymentLink::where('token', $token)
            ->with(['customer', 'items.transaction'])
            ->first();

        if (!$payment_link || $payment_link->status == 'paid') {
            return response()->json(['success' => false, 'message' => 'Invalid or already paid link.'], 400);
        }

        $gateway = $request->input('gateway');

        try {
            DB::beginTransaction();

            $is_simulation = $request->input('is_simulation', false);
            $allow_simulation = app()->environment('local', 'testing') && env('ALLOW_PAYMENT_SIMULATION', true);

            if ($gateway === 'stripe') {
                $stripe_secret = env('STRIPE_SECRET_KEY') ?: config('services.stripe.secret');
                if ($is_simulation) {
                    if (!$allow_simulation) {
                        throw new \Exception("Payment simulation is strictly forbidden in this environment.");
                    }
                    Log::info("Simulating successful Stripe charge for token: " . $token);
                } else {
                    if (empty($stripe_secret)) {
                        throw new \Exception("Stripe configuration is missing on the server.");
                    }
                    \Stripe\Stripe::setApiKey($stripe_secret);

                    // For a complete payment, we create a PaymentIntent
                    $intent = \Stripe\PaymentIntent::create([
                        'amount' => round($payment_link->total_amount * 100), // convert to cents
                        'currency' => 'usd',
                        'payment_method' => $request->input('payment_method_id'),
                        'confirm' => true,
                        'description' => 'ERP Combined Payment Link Token: ' . $token
                    ]);

                    if ($intent->status !== 'succeeded') {
                        throw new \Exception("Stripe payment was not successful: status " . $intent->status);
                    }
                }
            } elseif ($gateway === 'paypal') {
                $paypal_client_id = env('PAYPAL_CLIENT_ID') ?: config('services.paypal.client_id');
                if ($is_simulation) {
                    if (!$allow_simulation) {
                        throw new \Exception("Payment simulation is strictly forbidden in this environment.");
                    }
                    Log::info("Simulating successful PayPal charge for token: " . $token);
                } else {
                    // For PayPal checkout, client-side captures the funds, we verify the Order ID or accept client confirmation
                    $order_id = $request->input('paypal_order_id');
                    if (empty($order_id)) {
                        throw new \Exception("PayPal Order ID is missing.");
                    }
                }
            } else {
                throw new \Exception("Unknown payment gateway: " . $gateway);
            }

            // --- RECONCILIATION: Mark Invoices as Paid in ERP ---
            foreach ($payment_link->items as $item) {
                $transaction = $item->transaction;
                if (!$transaction) continue;

                // Create a payment record in transaction_payments
                $payment_data = [
                    'transaction_id' => $transaction->id,
                    'business_id' => $transaction->business_id,
                    'amount' => $item->amount,
                    'method' => $gateway,
                    'paid_on' => Carbon::now()->toDateTimeString(),
                    'created_by' => $payment_link->created_by,
                    'payment_for' => $payment_link->customer_id,
                    'note' => 'Paid via secure combined payment link (' . $gateway . ')'
                ];

                // Generate reference number
                $ref_count = $this->transactionUtil->setAndGetReferenceCount('payment', $transaction->business_id);
                $payment_data['payment_ref_no'] = $this->transactionUtil->generateReferenceNumber('payment', $ref_count, $transaction->business_id);

                TransactionPayment::create($payment_data);

                // Update transaction payment status
                $this->transactionUtil->updatePaymentStatus($transaction->id);
            }

            // Mark payment link itself as paid
            $payment_link->status = 'paid';
            $payment_link->save();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Payment processed and ledger reconciled successfully!'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Payment process failed: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Show payment success page.
     */
    public function paymentSuccess($token)
    {
        $payment_link = PaymentLink::where('token', $token)
            ->with(['items.transaction'])
            ->first();

        if (!$payment_link) {
            abort(404);
        }

        return view('checkout.success', [
            'payment_link' => $payment_link,
            'already_paid' => false
        ]);
    }

    /**
     * Handle public Zelle payment screenshot proof submission.
     */
    public function submitZelleProof(Request $request, $token)
    {
        $payment_link = PaymentLink::where('token', $token)->first();

        if (!$payment_link || !in_array(strtolower($payment_link->status), ['pending', 'pending_verification'])) {
            abort(400, 'Invalid payment link.');
        }

        $request->validate([
            'zelle_receipt' => 'required|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
            'zelle_memo' => 'required|string|max:100',
            'zelle_ocr_text' => 'nullable|string',
            'zelle_ocr_status' => 'nullable|string|max:50'
        ]);

        if ($request->hasFile('zelle_receipt')) {
            $file = $request->file('zelle_receipt');
            $fileName = 'zelle_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            
            // Put it under public/uploads/zelle_receipts
            $destinationPath = public_path('uploads/zelle_receipts');
            if (!file_exists($destinationPath)) {
                mkdir($destinationPath, 0755, true);
            }
            $file->move($destinationPath, $fileName);
            
            // Save relative URL path
            $payment_link->zelle_receipt = 'uploads/zelle_receipts/' . $fileName;
            $payment_link->zelle_memo = $request->input('zelle_memo');
            $payment_link->zelle_ocr_text = $request->input('zelle_ocr_text');
            $payment_link->zelle_ocr_status = $request->input('zelle_ocr_status') ?: 'not_verified';
            $payment_link->status = 'pending_verification';
            $payment_link->save();
        }

        return redirect()->route('pay_checkout', $token)->with('status', 'Proof submitted successfully!');
    }
}
