<?php

namespace App\Http\Controllers;

use App\Transaction;
use App\Utils\TransactionUtil;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class OfflineInvoiceController extends Controller
{
    protected $transactionUtil;

    public function __construct(TransactionUtil $transactionUtil)
    {
        $this->transactionUtil = $transactionUtil;
    }

    /**
     * Get details of an offline synced invoice by its offline_id UUID.
     */
    public function showByOfflineId($offline_id)
    {
        if (!auth()->check()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $business_id = request()->session()->get('user.business_id');

        $transaction = Transaction::where('business_id', $business_id)
            ->where('offline_id', $offline_id)
            ->with(['sell_lines', 'payment_lines', 'contact'])
            ->first();

        if (!$transaction) {
            return response()->json(['success' => false, 'message' => 'Invoice not found'], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $transaction
        ]);
    }

    /**
     * Resolve conflict between offline invoice and server state.
     */
    public function resolveConflict(Request $request, $offline_id)
    {
        if (!auth()->user()->can('sell.update')) {
            return response()->json(['success' => false, 'message' => 'Unauthorized action'], 403);
        }

        $business_id = $request->session()->get('user.business_id');

        $transaction = Transaction::where('business_id', $business_id)
            ->where('offline_id', $offline_id)
            ->first();

        if (!$transaction) {
            return response()->json(['success' => false, 'message' => 'Transaction not found'], 404);
        }

        // Apply resolution strategy (e.g. update status, override items)
        $resolution = $request->input('resolution_strategy', 'server_master');

        if ($resolution == 'override_status') {
            $transaction->status = $request->input('status', $transaction->status);
            $transaction->sync_status = 0;
            $transaction->save();
        }

        return response()->json([
            'success' => true,
            'message' => 'Conflict resolved successfully',
            'data' => $transaction
        ]);
    }
}
