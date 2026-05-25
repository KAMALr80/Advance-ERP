<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\AICallCampaign;
use App\AICallLog;
use App\AICallQueue;
use App\Contact;
use App\Transaction;

class AICommunicationController extends Controller
{
    public function dashboard()
    {
        $total_calls = AICallLog::count();
        $answered_calls = AICallLog::whereIn('status', ['ended', 'completed'])->count();
        $failed_calls = AICallLog::whereIn('status', ['failed', 'error'])->count();
        $promise_to_pay = AICallLog::where('outcome', 'promise_to_pay')->count();

        $recent_calls = AICallLog::with(['contact'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        return view('ai_communication.dashboard', compact('total_calls', 'answered_calls', 'failed_calls', 'promise_to_pay', 'recent_calls'));
    }

    public function manager()
    {
        $call_logs = AICallLog::with(['contact', 'messages'])
            ->orderBy('created_at', 'desc')
            ->get();

        return view('ai_communication.manager', compact('call_logs'));
    }

    public function duePayments()
    {
        $business_id = request()->session()->get('user.business_id');
        
        // Fetch customers with due payments
        $due_customers = Contact::where('contacts.business_id', $business_id)
            ->whereIn('contacts.type', ['customer', 'both'])
            ->join('transactions as t', 'contacts.id', '=', 't.contact_id')
            ->where('t.payment_status', '!=', 'paid')
            ->select(
                'contacts.id as customer_id',
                'contacts.name',
                'contacts.mobile',
                't.id as transaction_id',
                't.final_total',
                't.payment_status',
                \DB::raw('(t.final_total - IFNULL((SELECT SUM(tp.amount) FROM transaction_payments tp WHERE tp.transaction_id = t.id), 0)) as due_amount')
            )
            ->get();

        return view('ai_communication.due_payments', compact('due_customers'));
    }

    public function liveCalls()
    {
        $live_calls = AICallLog::with(['contact'])
            ->whereNotIn('status', ['ended', 'failed', 'error'])
            ->orderBy('created_at', 'desc')
            ->get();

        return view('ai_communication.live', compact('live_calls'));
    }

    public function analytics()
    {
        // Fetch outcomes data
        $outcomes = AICallLog::select('outcome', \DB::raw('count(*) as count'))
            ->whereNotNull('outcome')
            ->groupBy('outcome')
            ->get();

        // Fetch daily call volume for last 7 days
        $daily_calls = AICallLog::select(\DB::raw('DATE(created_at) as date'), \DB::raw('count(*) as count'))
            ->where('created_at', '>=', now()->subDays(7))
            ->groupBy('date')
            ->get();

        // Calculate average duration
        $avg_duration = AICallLog::where('status', 'ended')->avg('duration') ?? 0;

        // Calculate success rate (percentage of calls with outcome not failed or empty)
        $total_calls = AICallLog::count();
        $successful_calls = AICallLog::whereNotNull('outcome')->where('outcome', '!=', 'failed')->count();
        $success_rate = $total_calls > 0 ? round(($successful_calls / $total_calls) * 100, 2) : 0;

        return view('ai_communication.analytics', compact('outcomes', 'daily_calls', 'avg_duration', 'success_rate'));
    }

    public function triggerCall(Request $request)
    {
        $customer_id = $request->input('customer_id');
        $contact = Contact::find($customer_id);

        if (!$contact || !$contact->mobile) {
            return response()->json(['status' => 'error', 'message' => 'Customer or mobile number not found']);
        }

        $api_key = env('VAPI_API_KEY');
        $assistant_id = env('VAPI_ASSISTANT_ID');

        if (!$api_key || !$assistant_id || $api_key == 'your_vapi_api_key_here') {
            return response()->json(['status' => 'error', 'message' => 'Vapi API Key or Assistant ID not configured properly in .env']);
        }

        // Trigger Vapi call
        $client = new \GuzzleHttp\Client();
        
        $phone = $contact->mobile;
        // Prepend +91 if not present
        if (substr($phone, 0, 1) !== '+') {
            $phone = '+91' . $phone;
        }

        // Due amount: seedha view se aata hai (table mein jo dikha wahi)
        // Agar request mein due_amount aaye to use karo, warna DB se nikalo
        if ($request->has('due_amount') && $request->input('due_amount') !== null) {
            $due_amount = round((float) $request->input('due_amount'), 2);
        } else {
            $transaction = \App\Transaction::where('contact_id', $customer_id)
                ->where('payment_status', '!=', 'paid')
                ->orderBy('id', 'desc')
                ->first();
            $due_amount = 0;
            if ($transaction) {
                $paid_amount = \App\TransactionPayment::where('transaction_id', $transaction->id)->sum('amount');
                $due_amount = max(0, round((float)$transaction->final_total - (float)$paid_amount, 2));
            }
        }

        // Amount ko voice ke liye format karo - no commas, no currency symbol, no unnecessary decimals
        // 54.5000 → "54.5"  |  100.0000 → "100"  |  $50.5 → "50.5"
        $amount_for_voice = rtrim(rtrim(number_format($due_amount, 2, '.', ''), '0'), '.');
        // Currency symbol hata do agar aa jaye ($, ₹, etc.)
        $amount_for_voice = preg_replace('/[^0-9.]/', '', $amount_for_voice);

        $payload = [
            'assistantId' => $assistant_id,
            'customer' => [
                'number' => $phone,
            ],
            'assistantOverrides' => [
                'variableValues' => [
                    'name' => $this->formatNameForVoice($contact->name),
                    'amount' => $amount_for_voice,
                ]
            ]
        ];

        $phone_number_id = env('VAPI_PHONE_NUMBER_ID');
        if ($phone_number_id) {
            $payload['phoneNumberId'] = $phone_number_id;
        }

        try {
            $response = $client->post('https://api.vapi.ai/call', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $api_key,
                    'Content-Type' => 'application/json',
                ],
                'json' => $payload,
            ]);

            $result = json_decode($response->getBody()->getContents(), true);
            \Log::info('Vapi Response: ' . json_encode($result));
            $call_id = $result['id'] ?? '';

            // Log the call
            try {
                AICallLog::create([
                    'customer_id' => $customer_id,
                    'status' => 'queued',
                    'call_id' => $call_id,
                ]);
            } catch (\Exception $e) {
                \Log::error('Failed to create call log in DB: ' . $e->getMessage());
                // We still return success because the call was triggered in Vapi
            }

            return response()->json(['status' => 'success', 'message' => 'Call triggered successfully', 'call_id' => $call_id]);
        } catch (\Exception $e) {
            \Log::error('Failed to trigger Vapi call: ' . $e->getMessage());
            return response()->json(['status' => 'error', 'message' => 'Failed to trigger call: ' . $e->getMessage()]);
        }
    }

    public function bulkCall(Request $request)
    {
        $customer_ids = $request->input('customer_ids');
        
        foreach ($customer_ids as $id) {
            $contact = Contact::find($id);
            if ($contact && $contact->mobile) {
                try {
                    AICallQueue::create([
                        'customer_id' => $id,
                        'status' => 'pending',
                    ]);
                } catch (\Exception $e) {
                    \Log::error('Failed to queue call: ' . $e->getMessage());
                }
            }
        }

        return response()->json(['status' => 'success', 'message' => 'Bulk calls queued successfully']);
    }

    /**
     * Convert a customer name into a TTS-friendly form.
     *
     * Example: TEST86 -> Test 86
     */
    private function formatNameForVoice(string $name): string
    {
        $name = trim($name);

        if (empty($name)) {
            return 'customer';
        }

        $name = preg_replace('/([a-zA-Z])([0-9])/', '$1 $2', $name);
        $name = preg_replace('/([0-9])([a-zA-Z])/', '$1 $2', $name);
        $name = mb_convert_case($name, MB_CASE_TITLE, 'UTF-8');

        return $name;
    }

    public function getContactAICalls($id)
    {
        $contact = \App\Contact::find($id);
        $call_logs = \App\AICallLog::where('customer_id', $id)
            ->with('messages')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('ai_communication.contact_profile_tab', compact('call_logs', 'contact'));
    }
}