<?php

namespace App\Helpers\APIServices;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Carbon\Carbon;

use App\Account;
use App\Contact;
use App\Business;
use App\Variation;
use App\Transaction;
use App\InvoiceScheme;
use App\ReferenceCount;
use App\BusinessLocation;
use App\TransactionSellLine;
use App\Models\NeatTxnLog;
use App\Models\NeatTxnProLog;
use App\Models\NeatTxnInfoLogs;

class InvoiceService extends APIBaseService
{
    public function create(Request $request): JsonResponse
    {
        $validated = $this->validate($request->all(), [
            'userID'             => 'required|integer|exists:users,id',
            'contactID'          => 'required|integer|exists:contacts,id',
            'transactionDate'    => 'present|date_format:Y-m-d H:i:s',
            'transactionStatus'  => 'present|in:draft,final',
            'shippingCharge'     => 'present|numeric',
            'discountAmount'     => 'present|numeric',
            'transactionType'    => 'present|in:expense,purchase,sell,sell_return',
            'paymentStatus'      => 'present|in:paid,due,partial',
            'priceGroupId'       => 'present|integer',
            'taxDeal'            => 'present|in:on,off',
            'staffNote'          => 'nullable|string',
            'productLines'       => 'present|array|min:1',
            'productLines.*.productID'  => 'present|integer|exists:products,id',
            'productLines.*.quantity'   => 'present|integer|min:1',
            'productLines.*.priceAmount'=> 'present|numeric',
            'productLines.*.taxAmount'  => 'present|numeric',
        ]);
        if ($validated instanceof JsonResponse) {
        return $validated;
        }
        $data = $validated;

        DB::beginTransaction();
    
        try {
            $contact = DB::table('contacts')
                ->where('id', $data['contactID'])
                ->first(['id']);
            if (! $contact) {
                return $this->respondNotFound("Customer {$data['contactID']} not found");
            }
            $businessId = 4;
    
            $lines = collect($data['productLines'])->map(function($line){
                $product = DB::table('products')->where('id', $line['productID'])->first(['id']);
                if (! $product) {
                    throw new \Illuminate\Http\Exceptions\HttpResponseException(
                        $this->respondNotFound("Product {$line['productID']} not found")
                    );
                }
                $variation = DB::table('variations')
                    ->where('product_id', $product->id)
                    ->value('id');
    
                $total = ($line['priceAmount'] + $line['taxAmount']) * $line['quantity'];
    
                return [
                    'product_id'   => $product->id,
                    'variation_id' => $variation,
                    'quantity'     => $line['quantity'],
                    'unit_price'   => $line['priceAmount'],
                    'unit_tax'     => $line['taxAmount'],
                    'total'        => $total,
                ];
            });
            
            $subtotal = $lines->sum(fn($l) => $l['unit_price'] * $l['quantity']);
            $totalTax = $lines->sum(fn($l) => $l['unit_tax']   * $l['quantity']);
            $finalTotal = $subtotal + $totalTax + $data['shippingCharge'] - $data['discountAmount'];
            
            $transaction = Transaction::create([
                'business_id'         => $businessId,
                'location_id'         => $businessId,
                'contact_id'          => $data['contactID'],
                'transaction_date'    => $data['transactionDate'],
                'total_before_tax'    => $subtotal,
                'final_total'         => $finalTotal,
                'status'              => $data['transactionStatus'],
                'payment_status'      => $data['paymentStatus'],
                'discount_amount'     => $data['discountAmount'],
                'shipping_charges'    => $data['shippingCharge'],
                'type'                => $data['transactionType'],
                'selling_price_group_id' => $data['priceGroupId'],
                'created_by'          => $data['userID'] ?? 6,
                'invoice_no'          => $this->getInvoiceNumber($businessId, $data['transactionStatus'], $businessId),
                'additional_notes'    => $data['staffNote'] ?? '',
            ]);
    
            $lines->each(fn($l) => TransactionSellLine::create([
                'transaction_id'             => $transaction->id,
                'product_id'                 => $l['product_id'],
                'variation_id'               => $l['variation_id'],
                'quantity'                   => $l['quantity'],
                'unit_price'                 => $l['unit_price'],
                'unit_price_inc_tax'         => $l['unit_price'] + $l['unit_tax'],
                'unit_price_before_discount' => $l['unit_price'],
                'purchase_price'             => DB::table('variations')->where('id', $l['variation_id'])->value('default_purchase_price'),
            ]));
    
            DB::commit();
    
            return $this->respondSuccess(
                ['order_id' => $transaction->id],
                'Order created successfully',
                201
            );
            //$this->logTransactionActivity($transaction->id, $data, $processedData, $processedItems);            
        } catch (\Illuminate\Http\Exceptions\HttpResponseException $e) {
            DB::rollBack();
            return $e->getResponse();
    
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Create API error', ['e' => $e->getMessage()]);
            return $this->respondException($e);
        }
    }
    
    private function logTransactionActivity($transactionId, $requestData, $processedData, $processedItems)
    {
        $ntl = NeatTxnLog::logActivity($transactionId, 'Created');
    
        $productsForLog = array_map(function($item) {
            return [
                'product_id'          => (int)   $item['product_data']['id'],
                'quantity'            => (int)   $item['qty'],
                'unit_price'          => (float) $item['price'],
                'pos_line_tax_amount' => (float) $item['tax'],
                'last_sell_price'     => null,
            ];
        }, $processedItems);
        NeatTxnProLog::logActivity($ntl->id, $transactionId, $productsForLog);
    
        $input = [
            'contact_id'             => $processedData['customer_id'],
            'transaction_date'       => $processedData['date'],
            'selling_price_group_id' => $processedData['price_tier'],
            'tax_deal'               => $requestData['tax_deal']           ?? 'off',
            'status'                 => $processedData['status'],
            'shipping_status'        => $requestData['shipping_status']    ?? null,
            'delivery_method'        => $requestData['delivery_method']    ?? null,
            'discount_type'          => $requestData['discount_type']      ?? null,
            'sale_note'              => $requestData['sale_note']          ?? null,
            'staff_note'             => $requestData['staff_note']         ?? null,
            'notpickpack'            => $requestData['notpickpack']        ?? 0,
            'tax_applicable'         => $requestData['tax_applicable']     ?? 0,
            'final_total'            => $processedData['total_amount'],
            'discount_amount'        => $processedData['discount'],
            'shipping_charges'       => $processedData['shipping_charge'],
        ];
    
        NeatTxnInfoLogs::logActivity($ntl->id, $input, $transactionId, 'Created');
    }
    
    public function getInvoiceNumber($business_id, $status, $location_id, $invoice_scheme_id = null)
    {
        createInvoice:
        if ($status == 'final') {
            if (empty($invoice_scheme_id)) {
                $scheme = $this->getInvoiceScheme($business_id, $location_id);
            } else {
                $scheme = InvoiceScheme::where('business_id', $business_id)->find($invoice_scheme_id);
            }
            if ($scheme->scheme_type == 'blank') {
                $prefix = $scheme->prefix;
            } else {
                $prefix = date('Y') . '-';
            }
            $count = $scheme->start_number + $scheme->invoice_count;
            $count = str_pad($count, $scheme->total_digits, '0', STR_PAD_LEFT);
            $invoice_no = $prefix . $count;
            $exist_invoice = Transaction::where('invoice_no', $invoice_no)->get();
            if (count($exist_invoice) > 0)
                goto createInvoice;
            $scheme->invoice_count = $scheme->invoice_count + 1;
            $scheme->save();
            return $invoice_no;
        } else if ($status == 'draft') {
            $ref_count = $this->setAndGetReferenceCount('draft', $business_id);
            $invoice_no = $this->generateReferenceNumber('draft', $ref_count, $business_id);
            $exist_invoice = Transaction::where('invoice_no', $invoice_no)->get();
            if (count($exist_invoice) > 0)
                goto createInvoice;
            return $invoice_no;
        } else {
            return Str::random(5);
        }
    }

    private function getInvoiceScheme($business_id, $location_id)
    {
        $scheme_id = BusinessLocation::where('business_id', $business_id)->where('id', $location_id)->first()->invoice_scheme_id;
        if (!empty($scheme_id) && $scheme_id != 0) {
            $scheme = InvoiceScheme::find($scheme_id);
        }
        if (empty($scheme)) {
            $scheme = InvoiceScheme::where('business_id', $business_id)->where('is_default', 1)->first();
        }
        return $scheme;
    }
    
        public function setAndGetReferenceCount($type, $business_id = null)
    {
        if (empty($business_id)) {
            $business_id = request()->session()->get('user.business_id');
        }

        $ref = ReferenceCount::where('ref_type', $type)
            ->where('business_id', $business_id)
            ->first();
        if (!empty($ref)) {
            $ref->ref_count += 1;
            $ref->save();
            return $ref->ref_count;
        } else {
            $new_ref = ReferenceCount::create([
                'ref_type' => $type,
                'business_id' => $business_id,
                'ref_count' => 1
            ]);
            return $new_ref->ref_count;
        }
    }

    public function generateReferenceNumber($type, $ref_count, $business_id = null, $default_prefix = null)
    {
        $prefix = '';

        if (session()->has('business') && !empty(request()->session()->get('business.ref_no_prefixes')[$type])) {
            $prefix = request()->session()->get('business.ref_no_prefixes')[$type];
        }
        if (!empty($business_id)) {
            $business = Business::find($business_id);
            $prefixes = $business->ref_no_prefixes;
            $prefix = !empty($prefixes[$type]) ? $prefixes[$type] : '';
        }

        if (!empty($default_prefix)) {
            $prefix = $default_prefix;
        }

        $ref_digits =  str_pad($ref_count, 4, 0, STR_PAD_LEFT);

        if (!in_array($type, ['contacts', 'business_location', 'username'])) {
            $ref_year = \Carbon::now()->year;
            $ref_number = $prefix . $ref_year . '/' . $ref_digits;
        } else {
            $ref_number = $prefix . $ref_digits;
        }

        return $ref_number;
    }
}