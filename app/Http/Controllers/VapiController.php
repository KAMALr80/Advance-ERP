<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\AICallLog;
use App\AICallMessage;
use App\Contact;
use Illuminate\Support\Facades\Log;

class VapiController extends Controller
{
    public function webhook(Request $request)
    {
        if ($request->isMethod('get')) {
            return response()->json([
                'status' => 'active',
                'message' => 'Vapi Webhook endpoint is running. Please use POST to send webhook events.'
            ]);
        }

        $data = $request->all();
        Log::info('Vapi Webhook received:', $data);

        // Extract message block and type
        $message = $data['message'] ?? [];
        $event_type = $message['type'] ?? '';

        // Extract call metadata robustly from various possible payload formats
        $call = $message['call'] ?? ($data['call'] ?? []);
        $call_id = $call['id'] ?? ($data['callId'] ?? '');
        $status = $call['status'] ?? ($message['status'] ?? '');
        $duration = $call['duration'] ?? 0;

        $artifact = $message['artifact'] ?? ($data['artifact'] ?? []);
        $recording_url = $artifact['recordingUrl'] ?? ($call['recordingUrl'] ?? '');
        $transcript = $artifact['transcript'] ?? ($call['transcript'] ?? '');

        if (empty($call_id)) {
            Log::warning('Vapi Webhook: No Call ID found in payload.');
            return response()->json(['status' => 'error', 'message' => 'No call ID provided']);
        }

        // Try to find the matching Call Log in ERP
        $call_log = AICallLog::where('call_id', $call_id)->first();

        // Fallback: If not found by Call ID, try finding contact by customer phone number
        if (!$call_log) {
            $phone = $call['customer']['number'] ?? ($message['customer']['number'] ?? ($data['customer']['number'] ?? ''));
            if (!empty($phone)) {
                $clean_phone = ltrim($phone, '+');
                if (strlen($clean_phone) > 10) {
                    $clean_phone = substr($clean_phone, -10); // get last 10 digits
                }
                $contact = Contact::where('mobile', 'like', '%' . $clean_phone)->first();
                if ($contact) {
                    $call_log = AICallLog::create([
                        'customer_id' => $contact->id,
                        'status' => 'queued',
                        'call_id' => $call_id,
                    ]);
                    Log::info("Vapi Webhook: Created missing call log for contact ID {$contact->id}");
                }
            }
        }

        if ($call_log) {
            // Update call status
            if (!empty($status)) {
                $call_log->status = $status;
            }

            // Force status to ended/completed on end-of-call-report
            if ($event_type == 'end-of-call-report') {
                $call_log->status = 'ended';
            }

            // Update other metadata if available
            if ($duration > 0) {
                $call_log->duration = $duration;
            }

            if (!empty($recording_url)) {
                $call_log->recording_url = $recording_url;
            }

            if (!empty($transcript)) {
                $call_log->transcript = $transcript;
            }

            $call_log->save();

            // Extract messages list from all possible formats
            $messages_list = [];
            if (isset($message['conversation']) && is_array($message['conversation'])) {
                // OpenAI formatted list
                foreach ($message['conversation'] as $msg) {
                    $role = $msg['role'] ?? '';
                    $content = $msg['content'] ?? '';
                    if ($role && $content) {
                        $messages_list[] = [
                            'role' => $role,
                            'message' => $content
                        ];
                    }
                }
            } elseif (isset($message['messages']) && is_array($message['messages'])) {
                // Vapi format in message block
                foreach ($message['messages'] as $msg) {
                    $role = $msg['role'] ?? '';
                    $content = $msg['message'] ?? ($msg['content'] ?? '');
                    if ($role && $content) {
                        $messages_list[] = [
                            'role' => $role,
                            'message' => $content
                        ];
                    }
                }
            } elseif (isset($artifact['messages']) && is_array($artifact['messages'])) {
                // Vapi format in artifact block
                foreach ($artifact['messages'] as $msg) {
                    $role = $msg['role'] ?? '';
                    $content = $msg['message'] ?? ($msg['content'] ?? '');
                    if ($role && $content) {
                        $messages_list[] = [
                            'role' => $role,
                            'message' => $content
                        ];
                    }
                }
            }

            // Sync messages to database without duplicates
            if (!empty($messages_list)) {
                // Clear existing messages for this log to prevent duplicate entries
                AICallMessage::where('call_log_id', $call_log->id)->delete();

                // Save fresh chronological list
                foreach ($messages_list as $msg) {
                    AICallMessage::create([
                        'call_log_id' => $call_log->id,
                        'role' => $msg['role'],
                        'message' => $msg['message'],
                    ]);
                }

                // Analyze outcome automatically using customer responses
                $outcome = $this->analyzeOutcome($transcript ?? $call_log->transcript, $messages_list);
                if ($outcome) {
                    $call_log->outcome = $outcome;
                    $call_log->save();
                }
            }
        }

        return response()->json(['status' => 'success']);
    }

    /**
     * Analyze user/customer responses to automatically detect "Promise to Pay" commitments.
     */
    private function analyzeOutcome($transcript, $messages)
    {
        $user_text = '';

        if (!empty($messages)) {
            foreach ($messages as $msg) {
                $role = $msg['role'] ?? '';
                $content = $msg['message'] ?? ($msg['content'] ?? '');
                // Check messages from customer/user
                if (($role === 'user' || $role === 'customer') && !empty($content)) {
                    $user_text .= ' ' . strtolower($content);
                }
            }
        }

        if (empty($user_text) && !empty($transcript)) {
            $user_text = strtolower($transcript);
        }

        if (empty($user_text)) {
            return null;
        }

        // Keywords representing a customer's commitment/promise to pay
        $promise_keywords = [
            'pay tomorrow',
            'will pay',
            'promise to pay',
            'pay on',
            'pay by',
            'after tomorrow',
            'send the payment',
            'clear the due',
            'clear the balance',
            'send the money',
            'pay next week',
            'okay tomorrow',
            'ok tomorrow',
            'pay soon',
            'make payment',
            'paying'
        ];

        foreach ($promise_keywords as $keyword) {
            if (strpos($user_text, $keyword) !== false) {
                return 'promise_to_pay';
            }
        }

        // Regex for patterns like "pay on Monday", "send it tomorrow", etc.
        if (preg_match('/(pay|send|clear|deposit).*(monday|tuesday|wednesday|thursday|friday|saturday|sunday|tomorrow|week|month|date)/', $user_text)) {
            return 'promise_to_pay';
        }

        return 'completed';
    }
}
