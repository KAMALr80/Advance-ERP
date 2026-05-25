<?php

namespace App\Http\Controllers;

use App\Business;
use App\BusinessLocation;
use App\Contact;
use App\Product;
use App\TaxRate;
use App\Printer;
use App\Transaction;
use App\VariationGroupPrice;
use App\Utils\BusinessUtil;
use App\Utils\CashRegisterUtil;
use App\Utils\ContactUtil;
use App\Utils\ProductUtil;
use App\Utils\TransactionUtil;
use App\Services\InventorySyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SyncController extends Controller
{
    protected $contactUtil;
    protected $productUtil;
    protected $businessUtil;
    protected $transactionUtil;
    protected $cashRegisterUtil;
    protected $inventorySyncService;

    public function __construct(
        ContactUtil $contactUtil,
        ProductUtil $productUtil,
        BusinessUtil $businessUtil,
        TransactionUtil $transactionUtil,
        CashRegisterUtil $cashRegisterUtil,
        InventorySyncService $inventorySyncService
    ) {
        $this->contactUtil = $contactUtil;
        $this->productUtil = $productUtil;
        $this->businessUtil = $businessUtil;
        $this->transactionUtil = $transactionUtil;
        $this->cashRegisterUtil = $cashRegisterUtil;
        $this->inventorySyncService = $inventorySyncService;
    }

    /**
     * Fetch products for offline IndexedDB cache.
     */
    public function getProducts(Request $request)
    {
        $user = auth()->user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $business_id = $request->session()->get('user.business_id') ?? $user->business_id;
        $location_id = $request->input('location_id');

        $products_query = Product::where('business_id', $business_id)
            ->where('is_inactive', 0)
            ->where('not_for_selling', 0)
            ->with(['variations' => function ($query) use ($location_id) {
                $query->with(['variation_location_details' => function ($q) use ($location_id) {
                    if ($location_id) {
                        $q->where('location_id', $location_id);
                    }
                }, 'group_prices']);
            }, 'unit', 'brand', 'category', 'sub_category']);

        $products = $products_query->get();

        $formatted_products = [];
        foreach ($products as $product) {
            foreach ($product->variations as $variation) {
                $qty_available = 0;
                foreach ($variation->variation_location_details as $vld) {
                    $qty_available += $vld->qty_available;
                }

                $selling_price = $variation->sell_price_inc_tax;

                $formatted_products[] = [
                    'id' => $product->id . '-' . $variation->id,
                    'product_id' => $product->id,
                    'variation_id' => $variation->id,
                    'name' => $product->name,
                    'type' => $product->type,
                    'variation' => $variation->name,
                    'sku' => $product->sku,
                    'sub_sku' => $variation->sub_sku,
                    'enable_stock' => $product->enable_stock,
                    'qty_available' => $qty_available,
                    'unit' => $product->unit ? $product->unit->short_name : 'pc',
                    'selling_price' => $selling_price,
                    'tax_id' => $product->tax,
                    'item_code' => $product->item_code,
                    'barcode_type' => $product->barcode_type,
                    'brand' => $product->brand ? $product->brand->name : '',
                    'category_id' => $product->category_id,
                    'catName' => $product->category ? $product->category->name : '',
                    'subCatName' => $product->sub_category ? $product->sub_category->name : '',
                    'product_image' => $product->image,
                    'updated_at' => $product->updated_at->toDateTimeString()
                ];
            }
        }

        return response()->json([
            'success' => true,
            'data' => $formatted_products
        ]);
    }

    /**
     * Fetch customers for offline IndexedDB cache.
     */
    public function getCustomers(Request $request)
    {
        $user = auth()->user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $business_id = $request->session()->get('user.business_id') ?? $user->business_id;

        $customers = Contact::where('business_id', $business_id)
            ->whereIn('type', ['customer', 'both'])
            ->get();

        return response()->json([
            'success' => true,
            'data' => $customers
        ]);
    }

    /**
     * Fetch invoices for offline lookup.
     */
    public function getInvoices(Request $request)
    {
        $user = auth()->user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $business_id = $request->session()->get('user.business_id') ?? $user->business_id;

        $invoices = Transaction::where('business_id', $business_id)
            ->where('type', 'sell')
            ->orderBy('id', 'desc')
            ->limit(100)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $invoices
        ]);
    }

    /**
     * Fetch settings, locations, printers, tax rates for offline cache.
     */
    public function getSettings(Request $request)
    {
        $user = auth()->user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $business_id = $request->session()->get('user.business_id') ?? $user->business_id;

        $business = Business::find($business_id);
        $locations = BusinessLocation::where('business_id', $business_id)->get();
        $tax_rates = TaxRate::where('business_id', $business_id)->get();
        $printers = Printer::where('business_id', $business_id)->get();

        return response()->json([
            'success' => true,
            'data' => [
                'business' => $business,
                'locations' => $locations,
                'tax_rates' => $tax_rates,
                'printers' => $printers,
                'pos_settings' => empty($business->pos_settings) ? $this->businessUtil->defaultPosSettings() : json_decode($business->pos_settings, true)
            ]
        ]);
    }

    /**
     * Sync pending offline invoices to Laravel server.
     */
    public function syncInvoices(Request $request)
    {
        $user = auth()->user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $business_id = $request->session()->get('user.business_id') ?? $user->business_id;
        $user_id = $user->id;

        $invoices = $request->input('invoices', []);
        $synced_invoices = [];
        $errors = [];

        foreach ($invoices as $offline_invoice) {
            DB::beginTransaction();

            try {
                $offline_id = $offline_invoice['offline_id'] ?? null;

                // Prevent duplicate sync
                if ($offline_id) {
                    $existing = Transaction::where('business_id', $business_id)
                        ->where('offline_id', $offline_id)
                        ->first();

                    if ($existing) {
                        $synced_invoices[] = [
                            'offline_id' => $offline_id,
                            'invoice_no' => $existing->invoice_no,
                            'id' => $existing->id
                        ];
                        DB::commit();
                        continue;
                    }
                }

                $input = $offline_invoice['data'] ?? [];
                $input['status'] = $input['status'] ?? 'final';
                $input['location_id'] = $input['location_id'] ?? null;
                $input['contact_id'] = $input['contact_id'] ?? null;
                $input['final_total'] = $input['final_total'] ?? 0;
                $input['discount_type'] = $input['discount_type'] ?? null;
                $input['discount_amount'] = $input['discount_amount'] ?? 0;
                $input['tax_rate_id'] = $input['tax_rate_id'] ?? null;
                $input['transaction_date'] = $input['transaction_date'] ?? \Carbon::now();
                $input['priority_order'] = $input['priority_order'] ?? 0;

                $products = $input['products'] ?? [];
                $payments = $input['payment'] ?? [];

                $discount = [
                    'discount_type' => $input['discount_type'],
                    'discount_amount' => $input['discount_amount']
                ];

                $invoice_total = $this->productUtil->calculateInvoiceTotal($products, $input['tax_rate_id'], $discount);

                $transaction = $this->transactionUtil->createSellTransaction(
                    $business_id,
                    $input,
                    $invoice_total,
                    $user_id,
                    count($products),
                    true,
                    0
                );

                $transaction->offline_id = $offline_id;
                $transaction->sync_status = 0;
                $transaction->save();

                $price_group_id = $input['selling_price_group_id'] ?? 0;

                $this->transactionUtil->createOrUpdateSellLines(
                    $transaction,
                    $products,
                    $input['location_id'],
                    false,
                    null,
                    [],
                    true,
                    $price_group_id
                );

                if (!empty($payments)) {
                    $this->cashRegisterUtil->addSellPayments($transaction, $payments);
                    $this->transactionUtil->createOrUpdatePaymentLines($transaction, $payments);
                }

                // Deduct inventory stock if final
                if ($transaction->status == 'final') {
                    foreach ($products as $product) {
                        $decrease_qty = $this->productUtil->num_uf($product['quantity']);
                        if (!empty($product['base_unit_multiplier'])) {
                            $decrease_qty = $decrease_qty * $product['base_unit_multiplier'];
                        }

                        if ($product['enable_stock'] ?? 1) {
                            $this->productUtil->decreaseProductQuantity(
                                $product['product_id'],
                                $product['variation_id'],
                                $input['location_id'],
                                $decrease_qty
                            );
                        }
                    }

                    // Update payment status
                    $this->transactionUtil->updatePaymentStatus($transaction->id, null, 0, 0, $transaction->final_total);
                }

                DB::commit();

                $synced_invoices[] = [
                    'offline_id' => $offline_id,
                    'invoice_no' => $transaction->invoice_no,
                    'id' => $transaction->id
                ];
            } catch (\Exception $e) {
                DB::rollBack();
                Log::error("SyncController Error syncing invoice {$offline_id}: " . $e->getMessage() . "\n" . $e->getTraceAsString());
                $errors[] = [
                    'offline_id' => $offline_invoice['offline_id'] ?? null,
                    'error' => $e->getMessage()
                ];
            }
        }

        return response()->json([
            'success' => empty($errors),
            'synced' => $synced_invoices,
            'errors' => $errors
        ]);
    }
}
