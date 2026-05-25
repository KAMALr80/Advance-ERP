<?php

namespace App\Http\Controllers;

use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\App;

use Carbon\Carbon;

use App\User;
use App\Product;
use App\Account;
use App\Contact;
use App\Business;
use App\Variation;
use App\Transaction;
use App\InvoiceScheme;
use App\BusinessLocation;
use App\ReferenceCount;
use App\TransactionPayment;
use App\TransactionSellLine;
use App\Utils\TransactionUtil;
use App\Utils\ProductUtil;
use App\Models\NeatTxnLog;
use App\Models\NeatTxnProLog;
use App\Models\NeatTxnInfoLogs;

class POSProductController extends Controller
{
    protected $productUtil;

    /**
     * Constructor
     *
     * @param ProductUtils $product
     * @return void
     */
    public function __construct(ProductUtil $productUtil)
    {
        $this->productUtil = $productUtil;
    }


    private function formatApiInput(array $apiData)
    {
        $formatted = [
            'customer_name' => $apiData['customer_id'],
            'invoice_no' => 'API-' . strtoupper(Str::random(6)),
            'transaction_date' => !empty($apiData['date']) ? Carbon::parse($apiData['date'])->format('m/d/Y h:i A') : Carbon::now()->format('m/d/Y h:i A'),
            'sell_quantity' => null,
            'search_key' => null,
            'products' => [],
            'discount_type' => 'fixed',
            'discount_amount' => (float) $apiData['discount'],
            'box_qty' => 0,
            'note' => 'Created from App',
            'tax_id' => null,
            'tax_amount' => 0.00,
            'tax_percent' => 0,
            'net_return_amount' => (float) $apiData['total_amount'],
            'net_tax' => 0.00,
            'tax_flag' => 0,
        ];

        foreach ($apiData['items'] as $item) {
            $product = Product::find($item['id']);
            if (!$product) {
                \Log::warning("Product not found", ['product_id' => $item['id']]);
                continue;
            }

            $variationId = DB::table('variations')
                ->where('product_id', $product->id)
                ->value('id');

            if (!$variationId) {
                \Log::warning("Variation not found for product", ['product_id' => $product->id]);
                continue;
            }

            $formatted['products'][$product->id] = [
                'note' => null,
                'unit_price_inc_tax' => (float) $item['price'],
                'quantity' => (float) $item['qty'],
                'unit_price' => (float) $item['price'],
                'sell_line_id' => $product->id,
                'product_id' => $product->id,
                'variation_id' => $variationId,
                'gar_box_return_qty' => isset($item['gar_box_return_qty']) ? (float) $item['gar_box_return_qty'] : 0.00,
                'gar_piece_return_qty' => isset($item['gar_piece_return_qty']) ? (float) $item['gar_piece_return_qty'] : 0.00,
                'gar_piece_return_price' => isset($item['gar_piece_return_price']) ? (float) $item['gar_piece_return_price'] : 0.00,
                'state_tax_id' => null,
                'state_actual_tax' => 0.00,
                'state_tax' => 0.00,
                'city_tax_id' => null,
                'city_actual_tax' => 0.00,
                'city_tax' => 0,
            ];
        }

        return $formatted;
    }

    public function teststore(Request $request)
    {
        $apiData = json_decode($request->getContent(), true);
        $json = '{
                "data": {
                    "customer_id": "1",
                    "items": [
                        {
                            "id": "1",
                            "price": 2,
                            "qty": 1,
                            "tax": 0,
                            "total": 2
                        }
                    ],
                    "subtotal": "2.00",
                    "discount": "0.00",
                    "total_amount": "2.00",
                    "date": "2025-04-16T16:18:42",
                    "price_tier": "Tier 1",
                    "status": "final",
                    "app_version": "1.0.0"
                },
                "user_id": "6"
        }';
        //$apiData = json_decode($json, true);

        \Log::info('Incoming Credit Memo Request:', [
            'api_data' => $apiData,
        ]);

        $userId = $apiData['user_id'] ?? $request->query('user_id');
        $businessId = 4;
        $input = $this->formatApiInput($apiData['data']);
        \Log::info('Incoming Credit Memo Formatted Request:', [
            'formatted_input' => $input,
        ]);

        $this->creditmemostore($businessId, $userId, $input);

        return response()->json([
            'success' => true,
            'message' => 'Credit memo stored successfully.',
        ]);
    }


    public function creditmemostore($business_id, $user_id, $input)
    {
        try {
            DB::beginTransaction();

            $transactionUtil = App::make(TransactionUtil::class);
            if (isset($input['transaction_id']) && $input['transaction_id']) {
                $transactionUtil->UpdateSellReturnLog($input, $business_id, $user_id, '', $input['transaction_id']);
                $sell_return = $transactionUtil->addSellReturn($input, $business_id, $user_id);
            } else {
                $sell_return = $transactionUtil->addSellReturn($input, $business_id, $user_id);
                $transaction = Transaction::latest('id')->first();
                $transaction_id = $transaction->id;
                $transactionUtil->CreditmemoActivityLog('added', $user_id, $transaction_id);
            }
            DB::commit();

            return response()->json([
                'success' => 1,
                'msg' => 'Sell return added successfully',
                'sell_return' => $sell_return
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();

            Log::emergency("File: " . $e->getFile() . " Line: " . $e->getLine() . " Message: " . $e->getMessage());
            return response()->json([
                'success' => 0,
                'msg' => 'An error occurred',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    
    // search products
    public function searchProductsOld(Request $request)
    {
        try {
            $term       = $request->query('term', '');
            $customerId = $request->query('customer_id', null);
    
            if (trim($term) === '') {
                return response()->json([], 200);
            }
    
            $query = Product::active()
                ->where('products.not_for_selling', 0)
                ->join('variations', 'products.id', '=', 'variations.product_id')
                ->leftJoin('variation_location_details', 'variations.id', '=', 'variation_location_details.variation_id')
                ->when($customerId, function ($q) use ($customerId) {
                    return $q->join('contacts', 'contacts.id', '=', DB::raw((int)$customerId));
                })
                ->when($customerId, function ($q) {
                    return $q
                        ->leftJoin('variation_group_prices', function ($join) {
                            $join->on('variation_group_prices.variation_id', '=', 'variations.id')
                                 ->on('variation_group_prices.price_group_id', '=', 'contacts.customer_group_id');
                        })
                        ->leftJoin('selling_price_groups', 'selling_price_groups.id', '=', 'variation_group_prices.price_group_id');
                })
                ->select([
                    'products.id',
                    'products.name',
                    'products.sku',
                    'products.item_code',
                    'products.main_image as image',
                    DB::raw("CONCAT('https://gothcloud.com/uploads', products.main_image) as image_url"),
                    'variations.id as variation_id',
                    // pick group price if available, else default
                    DB::raw('COALESCE(variation_group_prices.price_inc_tax, variations.sell_price_inc_tax) as price'),
                    DB::raw('GREATEST(variations.dpp_inc_tax, variations.default_purchase_price) as cost_price'),
                    'selling_price_groups.name as price_group',
                    DB::raw('COALESCE(variation_location_details.qty_available, 0) as stock'),
                ])
                ->where(function ($q) use ($term) {
                    $words = preg_split('/\s+/', trim($term));
                    foreach ($words as $word) {
                        $q->where(function ($q2) use ($word) {
                            $q2->where('products.name', 'like', "%{$word}%")
                               ->orWhere('products.sku', 'like', "%{$word}%")
                               ->orWhere('products.sku2', 'like', "%{$word}%")
                               ->orWhere('products.sku3', 'like', "%{$word}%")
                               ->orWhere('products.item_code', 'like', "%{$word}%")
                               ->orWhere('variations.sub_sku', 'like', "%{$word}%");
                        });
                    }
                });
    
            if ($customerId) {
                \Log::info("POS search for customer_id: {$customerId}");
            }
    
            $products = $query->get();
    
            return response()->json($products, 200);
        } catch (\Exception $e) {
            \Log::error('POS Product Search Error: ' . $e->getMessage());
    
            return response()->json([
                'error'   => 'Failed to search products',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    
    public function searchProducts(Request $request)
    {
        try {
            $term = $request->query('term', '');
            $customerId = $request->query('customer_id', null);
    
            if (trim($term) === '') {
                return response()->json([], 200);
            }
    
            // Fetch business ID and customer's price group
            $business_id = 4; 
            $price_group_id = null;
            $location_id = 4;
    
            // If customer is provided, get their price group
            if ($customerId) {
                $customer = Contact::findOrFail($customerId);
                $price_group_id = $customer->customer_group_id;
                
            }
    
            // Prepare search fields
            $search_fields = ['name', 'sku', 'sub_sku', 'sku2', 'sku3', 'item_code'];
            
            // Replace spaces with % for broader search
            $search_term = str_replace(' ', '%', $term);
    
            // Use filterPosProduct method
            $products = $this->productUtil->filterPosProduct(
                $business_id, 
                $search_term, 
                $location_id, 
                0, // not_for_selling 
                $price_group_id, 
                [], // product_types
                $search_fields, 
                false // check_qty
            );
    
            // Transform products for API response
            $transformedProducts = $products->map(function ($product) use ($price_group_id) {
                $productData = [
                    'id' => $product->product_id,
                    'variation_id' => $product->variation_id,
                    'name' => $product->name,
                    'sku' => $product->sku,
                    'item_code' => $product->item_code,
                    'stock' => $product->qty_available,
                    'price_group_id' => $price_group_id,
                    'image_url' => $product->main_image ? 'https://gothcloud.com/uploads/' . $product->main_image : null,
                    'cost_price' =>$product->dpp_inc_tax
                ];
    
                // Use variation_group_price if price_group_id is not null and variation_group_price exists
                if ($price_group_id !== null && isset($product->variation_group_price)) {
                    $productData['price'] = $product->variation_group_price;
                } else {
                    $productData['price'] = $product->selling_price;
                }
    
                return $productData;
            });
    
            return response()->json($transformedProducts, 200);
        } catch (\Exception $e) {
            \Log::error('POS Product Search Error: ' . $e->getMessage());
    
            return response()->json([
                'error'   => 'Failed to search products',
                'message' => $e->getMessage(),
            ], 500);
        }
    }
    
    public function savePOSData(Request $request)
    {
        $data   = $request->all();
        $userId = $data['user_id'] ?? $request->query('user_id');
        Log::info('POS Data Received', ['data' => $data]);
        
        try {
            DB::beginTransaction();

            $contactColumns = ['id', 'name', 'business_id', 'type'];
            $contact = DB::table('contacts')->select($contactColumns)->where('id', $data['customer_id'])->first();
            if (! $contact) {
                throw new HttpResponseException(response()->json(['error' => 'Customer not found with ID: ' . $data['customer_id']], 404));
            }
            $contactData = (array) $contact;
            $processedItems = [];
            $productColumns   = ['id', 'name', 'sku'];
            $variationColumns = ['id', 'product_id', 'default_purchase_price'];
    
            foreach ($data['items'] as $item) {
                
                $product = DB::table('products')->select($productColumns)->where('id', $item['id'])->first();
                if (! $product) {
                    throw new HttpResponseException(response()->json(['error' => 'Product not found with ID: ' . $item['id']], 404));
                }
                $productData = (array) $product;
                
                $variations = DB::table('variations')->select($variationColumns)->where('product_id', $product->id)->get();
                $variationData = $variations->map(fn($v) => (array) $v)->toArray();
                $processedItems[] = [
                    'id'            => (int)   $item['id'],
                    'price'         => number_format((float)$item['price'],         2, '.', ''),
                    'qty'           => (int)   $item['qty'],
                    'tax'           => number_format((float)$item['tax'],           2, '.', ''),
                    'total'         => number_format((float)$item['total'],         2, '.', ''),
                    'product_data'  => array_merge($productData, ['variation_data' => $variationData]),
                ];
            }
            
            $processedData = [
                'customer_id'     => (int)   $data['customer_id'],
                'contact_data'    => $contactData,
                'items'           => $processedItems,
                'subtotal'        => number_format((float)$data['subtotal'],        2, '.', ''),
                'shipping_charge' => number_format((float)$data['shipping_charge'], 2, '.', ''),
                'discount'        => number_format((float)$data['discount'],        2, '.', ''),
                'total_amount'    => number_format((float)$data['total_amount'],    2, '.', ''),
                'date'            => date('Y-m-d H:i:s', strtotime($data['date'])),
                'price_tier'      => $data['price_tier'],
                'status'          => $data['status'],
                'app_version'     => $data['app_version'],
            ];

            $businessId = $processedData['contact_data']['business_id'];
            try {
                $invoiceNo = $this->getInvoiceNumber($businessId, $processedData['status'], $businessId);
            } catch (\Exception $e) {
                Log::error('Error generating invoice number', ['error' => $e->getMessage()]);
                throw new \Exception('Failed to generate invoice number.');
            }

            try {
                $transaction = Transaction::create([
                    'business_id'     => $businessId,
                    'location_id'     => $businessId,
                    'contact_id'      => $processedData['customer_id'],
                    'transaction_date'=> $processedData['date'],
                    'total_before_tax'=> $processedData['subtotal'],
                    'final_total'     => $processedData['total_amount'],
                    'status'          => $processedData['status'],
                    'payment_status'  => 'draft',
                    'discount_amount' => $processedData['discount'],
                    'shipping_charges'=> $processedData['shipping_charge'],
                    'type'            => 'sell',
                    'created_by'      => $userId ?? 6,
                    'invoice_no'      => $invoiceNo,
                ]);
            } catch (\Exception $e) {
                Log::error('Error creating transaction', ['error' => $e->getMessage()]);
                throw new \Exception('Failed to create transaction.');
            }

            try {
                foreach ($processedData['items'] as $item) {
                    TransactionSellLine::create([
                        'transaction_id'        => $transaction->id,
                        'product_id'            => $item['product_data']['id'],
                        'variation_id'          => $item['product_data']['variation_data'][0]['id'],
                        'quantity'              => $item['qty'],
                        'unit_price'            => $item['price'],
                        'unit_price_inc_tax'    => $item['price'],
                        'unit_price_before_discount'=> $item['price'],
                        'purchase_price'        => $item['product_data']['variation_data'][0]['default_purchase_price'],
                    ]);
                }
            } catch (\Exception $e) {
                Log::error('Error inserting sell lines', ['error' => $e->getMessage()]);
                throw new \Exception('Failed to insert sell lines.');
            }
    
            DB::commit();
            Log::info('Order creation successful', ['order_id' => $transaction->id]);
            $this->logTransactionActivity($transaction->id, $data, $processedData, $processedItems);            
            return response()->json([
                'success'  => true,
                'message'  => 'Order created successfully!',
                'order_id' => $transaction->id,
            ], 200);
    
        } catch (HttpResponseException $e) {
            if (DB::getPdo()->inTransaction()) {
                DB::rollBack();
            }       
            return $e->getResponse();
        } catch (\Exception $e) {
            if (DB::getPdo()->inTransaction()) {
                DB::rollBack();
            }
            Log::error('Order creation failed', ['error' => $e->getMessage()]);
            return response()->json([
                'error' => $e->getMessage()
            ], 500);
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

    public function getAllProducts()
    {
        try {
            $products = Product::join('variations', 'products.id', '=', 'variations.product_id')
                ->select(
                    'products.id',
                    'products.name',
                    'products.sku',
                    'products.main_image as image',
                    DB::raw("CONCAT('https://smallkloud.com/uploads', products.main_image) as image_url"),
                    'variations.sell_price_inc_tax as price'
                )
                ->get();

            return response()->json($products, 200);
        } catch (\Exception $e) {
            \Log::error('POS Get All Products Error: ' . $e->getMessage());

            return response()->json([
                'error' => 'Failed to retrieve products',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function getLast7DaysSales(Request $request)
    {
        $userId = $request->query('user_id');

        if (!$userId) {
            return response()->json(['error' => 'User ID is required'], 400);
        }
        
        $isEmpAdmin = DB::table('users')->where('id', $userId)->value('username') === 'empadmin' ||
            DB::table('model_has_roles')
            ->where('model_type', 'App\\User')
            ->where('model_id', $userId)
            ->where('role_id', 15)
            ->exists();
        

        // $salesData = Transaction::where('created_by', $userId)
        //     ->select(DB::raw("DATE(transaction_date) as date"), DB::raw("COUNT(id) as total_orders"))
        //     ->where('transaction_date', '>=', now()->subDays(7))
        //     ->where('type', 'sell')
        //     ->where('status', 'final')
        //     ->groupBy('date')
        //     ->orderBy('date', 'ASC')
        //     ->get();
        
         $salesData = Transaction::select(DB::raw("DATE(transaction_date) as date"), DB::raw("COUNT(id) as total_orders"))
            // ->where('created_by', $userId)
            ->when(!$isEmpAdmin, function ($query) use ($userId) {
                $query->where('created_by', $userId);
            })
            ->where('transaction_date', '>=', now()->subDays(7))
            ->where('type', 'sell')
            ->where('status', 'final')
            ->groupBy('date')
            ->orderBy('date', 'ASC')
            ->get();

        return response()->json($salesData, 200);
    }


    public function getTodaysOrders(Request $request)
    {
        try {

            $userId = $request->query('user_id');

            if (!$userId) {
                return response()->json(['error' => 'User ID is required'], 400);
            }

             $isEmpAdmin = DB::table('users')->where('id', $userId)->value('username') === 'empadmin' ||
                DB::table('model_has_roles')
                ->where('model_type', 'App\\User')
                ->where('model_id', $userId)
                ->where('role_id', 15)
                ->exists();

            $today = now()->format('Y-m-d');
            
            

            $orders = Transaction::whereDate('transaction_date', $today)
                ->where('type', 'sell')
                ->select('id', 'invoice_no', 'contact_id', 'final_total', 'status', 'transaction_date')
                ->with('contact:id,name')
                ->orderBy('transaction_date', 'desc')
                // ->where('created_by', $userId)
                ->when(!$isEmpAdmin, function ($query) use ($userId) {
                    $query->where('created_by', $userId);
                })
                ->get();

            return response()->json($orders, 200);
        } catch (\Exception $e) {
            \Log::error('Error fetching today\'s orders: ' . $e->getMessage());
            return response()->json([
                'error' => 'Failed to retrieve today\'s orders',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function getTodaysSummary(Request $request)
    {
        try {

            $userId = $request->query('user_id');

            if (!$userId) {
                return response()->json(['error' => 'User ID is required'], 400);
            }
            
              $isEmpAdmin = DB::table('users')->where('id', $userId)->value('username') === 'empadmin' ||
                DB::table('model_has_roles')
                ->where('model_type', 'App\\User')
                ->where('model_id', $userId)
                ->where('role_id', 15)
                ->exists();

            $today = Carbon::today()->format('Y-m-d');

            // Check if Transactions Table Exists
            if (!\Schema::hasTable('transactions')) {
                throw new \Exception('Transactions table does not exist');
            }

            // Get Today's Orders Count
            $todaysOrders = Transaction::whereDate('transaction_date', $today)
               ->where('status','final')
                ->where('type', 'sell')
                // ->where('created_by', $userId)
                ->when(!$isEmpAdmin, function ($query) use ($userId) {
                    $query->where('created_by', $userId);
                })
                ->count();

            // Get Total Sales for Today
            $todaysSales = Transaction::whereDate('transaction_date', $today)
                ->where('status','final')
                ->where('type', 'sell')
                // ->where('created_by', $userId)
                ->when(!$isEmpAdmin, function ($query) use ($userId) {
                    $query->where('created_by', $userId);
                })
                ->sum('final_total');

            // Get Draft Orders Count
            $draftOrders = Transaction::whereDate('transaction_date', $today)
                ->where('type', 'sell')
                // ->where('created_by', $userId)
                ->when(!$isEmpAdmin, function ($query) use ($userId) {
                    $query->where('created_by', $userId);
                })
                ->where('status', 'draft')
                ->count();

            // Log::info('Today\'s Summary:', [
            //     'todays_orders' => $todaysOrders,
            //     'todays_sales' => $todaysSales,
            //     'draft_orders' => $draftOrders
            // ]);

            return response()->json([
                'todays_orders' => $todaysOrders,
                'todays_sales' => $todaysSales,
                'draft_orders' => $draftOrders
            ], 200);
        } catch (\Exception $e) {
            Log::error('Error fetching today\'s summary: ' . $e->getMessage());

            return response()->json([
                'error' => 'Failed to retrieve today\'s summary',
                'message' => $e->getMessage()
            ], 500);
        }
    }



    public function getLastOrder(Request $request)
    {
        try {

            $userId = $request->query('user_id');

            if (!$userId) {
                return response()->json(['error' => 'User ID is required'], 400);
            }
            
              $isEmpAdmin = DB::table('users')->where('id', $userId)->value('username') === 'empadmin' ||
                DB::table('model_has_roles')
                ->where('model_type', 'App\\User')
                ->where('model_id', $userId)
                ->where('role_id', 15)
                ->exists();

            // \Log::info('Fetching last completed order...');

            // $lastOrder = Transaction::where('created_by', $userId)
            //     ->where('type', 'sell')
            //     ->where('status', 'final')
            //     ->latest('transaction_date')
            //     ->with([
            //         'contact:id,name',
            //         'sell_lines.product'
            //     ])
            //     // ->where('created_by',auth()->user()->id)
            //     ->first();
            
             $lastOrder = Transaction::where('type', 'sell')
                // ->where('created_by', $userId)
                ->when(!$isEmpAdmin, function ($query) use ($userId) {
                    $query->where('created_by', $userId);
                })
                ->where('status', 'final')
                ->latest('transaction_date')
                ->with([
                    // 'contact:id,name',
                    'contact:id,name,contact_id',
                    'sell_lines.product'
                ])
                // ->where('created_by',auth()->user()->id)
                ->first();


            if (!$lastOrder) {
                \Log::warning('No completed orders found.');
                return response()->json([
                    'success'  => false,
                    'message'  => 'No completed orders found.',
                ], 200);
            }


            if (!$lastOrder->contact) {
                \Log::warning('Last order found but contact is missing or deleted.');
                return response()->json([
                    'success' => false,
                    'message' => 'Contact is missing for the last order',
                ], 200);
            }

            $dateParsed = \Carbon\Carbon::parse($lastOrder->transaction_date)->format('Y-m-d H:i:s');


            // \Log::info('Last completed order found', ['order_id' => $lastOrder->id]);
            $formattedOrder = [
                'success'      => true,
                'order_id'     => $lastOrder->id,
                'invoice_no'   => $lastOrder->invoice_no,
                'date' => $dateParsed,
                'customer'     => [
                    'id'   => $lastOrder->contact->id,
                    'name' => $lastOrder->contact->name,
                ],
                'status'       => ucfirst($lastOrder->status),
                'total_amount' => number_format($lastOrder->final_total, 2, '.', ''),
                'products'     => $lastOrder->sell_lines->map(function ($sellLine) {

                    $productName = $sellLine->product ? $sellLine->product->name : 'Unknown product';
                    $quantity    = (int) $sellLine->quantity;
                    $unitPrice   = number_format($sellLine->unit_price, 2, '.', '');

                    return [
                        'name'        => $productName,
                        'quantity'    => $quantity,
                        'unit_price'  => $unitPrice,
                        'total_price' => number_format($sellLine->unit_price * $quantity, 2, '.', ''),
                    ];
                })->values(),
            ];

            return response()->json($formattedOrder, 200);
        } catch (\Exception $e) {
            \Log::error('Failed to fetch last order', [
                'error_message' => $e->getMessage(),
                'stack_trace'   => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'error'   => 'Failed to fetch last order',
                'message' => $e->getMessage(),
            ], 500);
        }
    }



    // public function getUserOrders(Request $request)
    // {
    //     try {
    //         $userId = $request->query('user_id');

    //         if (!$userId) {
    //             return response()->json(['error' => 'User ID is required'], 400);
    //         }

    //         $orders = Transaction::where('created_by', $userId)
    //             ->where('type', 'sell')
    //             ->orderBy('transaction_date', 'desc')
    //             ->select('id', 'invoice_no', 'contact_id', 'final_total', 'status', 'transaction_date', 'discount_amount', 'shipping_charges')
    //             ->with('contact:id,name', 'sell_lines.product')
    //             ->limit(10)
    //             ->get();

    //         return response()->json($orders, 200);
    //     } catch (\Exception $e) {
    //         \Log::error('Error fetching user orders: ' . $e->getMessage());

    //         return response()->json([
    //             'error' => 'Failed to retrieve user orders',
    //             'message' => $e->getMessage()
    //         ], 500);
    //     }
    // }
    
    public function getUserOrders(Request $request)
    {
        try {
            $userId = $request->query('user_id');
            $page = (int)$request->query('page', 1);
            $perPage = (int)$request->query('per_page', 20);
            $search = $request->query('search', '');
            $status = $request->query('status', '');
            $dateFilter = $request->query('date_filter', '');
            $startDate = $request->query('start_date', '');
            $endDate = $request->query('end_date', '');

            if (!$userId) {
                return response()->json(['error' => 'User ID is required'], 400);
            }

            $isEmpAdmin = DB::table('users')->where('id', $userId)->value('username') === 'empadmin' ||
                DB::table('model_has_roles')
                ->where('model_type', 'App\\User')
                ->where('model_id', $userId)
                ->where('role_id', 15)
                ->exists();

            $query = Transaction::where('type', 'sell')
                ->orderBy('transaction_date', 'desc')
                ->select('id', 'invoice_no', 'contact_id', 'final_total', 'status', 'transaction_date', 'discount_amount', 'shipping_charges')
                ->with('contact:id,name', 'sell_lines.product');

            // Apply status filter if provided
            if (!empty($status)) {
                $query->where('status', $status);
            }

            // Apply search filter if provided
            if (!empty($search)) {
                $query->where(function ($q) use ($search) {
                    $q->where('invoice_no', 'like', "%{$search}%")
                        ->orWhereHas('contact', function ($contactQuery) use ($search) {
                            $contactQuery->where('name', 'like', "%{$search}%");
                        });
                });
            }

            // Apply date filters
            if (!empty($dateFilter)) {
                switch ($dateFilter) {
                    case 'today':
                        $query->whereDate('transaction_date', Carbon::today());
                        break;
                    case 'this_week':
                        $query->whereBetween('transaction_date', [
                            Carbon::now()->startOfWeek(),
                            Carbon::now()->endOfWeek()
                        ]);
                        break;
                    case 'this_month':
                        $query->whereMonth('transaction_date', Carbon::now()->month)
                            ->whereYear('transaction_date', Carbon::now()->year);
                        break;
                }
            } elseif (!empty($startDate) && !empty($endDate)) {
                $query->whereBetween('transaction_date', [
                    Carbon::parse($startDate)->startOfDay(),
                    Carbon::parse($endDate)->endOfDay()
                ]);
            }

            // Apply user filter if not admin
            if (!$isEmpAdmin) {
                $query->where('created_by', $userId);
            }

            $total = $query->count();
            $orders = $query->skip(($page - 1) * $perPage)->take($perPage)->get();

            return response()->json([
                'data' => $orders,
                'total' => $total,
                'page' => $page,
                'per_page' => $perPage,
                'last_page' => ceil($total / $perPage)
            ], 200);
        } catch (\Exception $e) {
            \Log::error('Error fetching user orders: ' . $e->getMessage());
            return response()->json([
                'error' => 'Failed to retrieve user orders',
                'message' => $e->getMessage()
            ], 500);
        }
    }


    public function updatePOSData(Request $request)
    {
        DB::beginTransaction();
        try {
            \Log::info('Updating POS Order', ['request_data' => $request->all()]);

            $data = $request->all();
            $orderId = $data['order_id'] ?? null;

            if (!$orderId) {
                \Log::error('Missing order_id for update');
                return response()->json(['error' => 'Order ID is required'], 400);
            }

            $transaction = Transaction::find($orderId);
            if (!$transaction) {
                \Log::error('Order not found', ['order_id' => $orderId]);
                return response()->json(['error' => 'Order not found'], 404);
            }


            $transaction->update([
                'total_before_tax' => $data['subtotal'],
                'final_total'      => $data['total_amount'],
                'status'           => $data['status'],
                'discount_amount'  => $data['discount'],
                'shipping_charges' => $data['shipping_charge'],
            ]);

            \Log::info('Transaction updated', ['order_id' => $orderId]);


            $deleted = TransactionSellLine::where('transaction_id', $orderId)->delete();
            \Log::info('Existing sell lines deleted', ['deleted' => $deleted]);

            

            // foreach ($data['items'] as $item) {
            //     TransactionSellLine::create([
            //         'transaction_id'        => $orderId,
            //         'product_id'            => $item['product_data']['id'],
            //         'variation_id'          => $item['product_data']['variation_data'][0]['id'],
            //         'quantity'              => $item['qty'],
            //         'unit_price'            => $item['price'],
            //         'unit_price_inc_tax'    => $item['price'],
            //         'unit_price_before_discount' => $item['price'],
            //     ]);
            // }
            
            foreach ($data['items'] as $item) {
                $productId = $item['id'];

                $variationId = Variation::where('product_id', $productId)->value('id');

                if (!$variationId) {
                \Log::warning("Variation not found for product_id: $productId");
                continue;
                }

                TransactionSellLine::create([
                    'transaction_id' => $orderId,
                    'product_id' => $productId,
                    'variation_id' => $variationId,
                    'quantity' => $item['qty'],
                    'unit_price' => $item['price'],
                    'unit_price_inc_tax' => $item['price'],
                    'unit_price_before_discount' => $item['price'],
                ]);
            }


            DB::commit();
            \Log::info('POS Order Updated Successfully', ['order_id' => $orderId]);

            return response()->json([
                'success' => true,
                'message' => 'Order updated successfully',
                'order_id' => $orderId
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('POS Order Update Failed', [
                'error_message' => $e->getMessage(),
                'stack_trace' => $e->getTraceAsString()
            ]);
            return response()->json(['error' => 'Failed to update order', 'message' => $e->getMessage()], 500);
        }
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


    // public function getUserCreditMemos(Request $request)
    // {
    //     $userId = $request->query('user_id');
    //     if (!$userId) {
    //         return response()->json(['error' => 'User ID is required'], 400);
    //     }

    //     $creditMemos = Transaction::where('created_by', $userId)
    //         ->where('type', 'sell_return')
    //         ->latest('transaction_date')
    //         ->select(
    //             'id',
    //             'invoice_no',
    //             'contact_id',
    //             'final_total',
    //             'status',
    //             'transaction_date',
    //             'discount_amount'
    //         )
    //         ->with([
    //             'contact:id,name',

    //             'sell_lines' => function ($q) {
    //                 $q->select(
    //                     'id',
    //                     'transaction_id',
    //                     'product_id',
    //                     DB::raw('CAST(quantity_returned AS SIGNED)  AS quantity'),
    //                     DB::raw('unit_price_inc_tax as price'),
    //                     'item_tax',
    //                     'gar_box_return_qty',
    //                     'gar_piece_return_qty',
    //                     'gar_piece_return_price'
    //                 );
    //             },


    //             'sell_lines.product:id,name,sku,main_image'
    //         ])
    //         ->limit(10)
    //         ->get();

    //     return response()->json($creditMemos, 200);
    // }
    
    
    public function getUserCreditMemos(Request $request)
    {
        $userId = $request->query('user_id');
        $page = (int) $request->query('page', 1);
        $perPage = (int) $request->query('per_page', 10);
        $search = $request->query('search', '');
        $status = $request->query('status', '');
        $dateFilter = $request->query('date_filter', '');
        $startDate = $request->query('start_date', '');
        $endDate = $request->query('end_date', '');

        if (!$userId) {
            return response()->json(['error' => 'User ID is required'], 400);
        }

        $isEmpAdmin = DB::table('users')->where('id', $userId)->value('username') === 'empadmin' ||
            DB::table('model_has_roles')
            ->where('model_type', 'App\\User')
            ->where('model_id', $userId)
            ->where('role_id', 15)
            ->exists();

        $query = Transaction::when(!$isEmpAdmin, function ($query) use ($userId) {
            $query->where('created_by', $userId);
        })
            ->where('type', 'sell_return')
            ->latest('transaction_date')
            ->select(
                'id',
                'invoice_no',
                'contact_id',
                'final_total',
                'status',
                'transaction_date',
                'discount_amount'
            )
            ->with([
                'contact:id,name',
                'sell_lines' => function ($q) {
                    $q->select(
                        'id',
                        'transaction_id',
                        'product_id',
                        DB::raw('CAST(quantity_returned AS SIGNED)  AS quantity'),
                        DB::raw('unit_price_inc_tax as price'),
                        'item_tax',
                        'gar_box_return_qty',
                        'gar_piece_return_qty',
                        'gar_piece_return_price'
                    );
                },
                'sell_lines.product:id,name,sku,main_image'
            ]);

        // Apply search filter if provided
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_no', 'like', "%{$search}%")
                    ->orWhereHas('contact', function ($contactQuery) use ($search) {
                        $contactQuery->where('name', 'like', "%{$search}%");
                    });
            });
        }

        // Apply status filter if provided
        if (!empty($status)) {
            $query->where('status', $status);
        }

        // Apply date filters
        if (!empty($dateFilter)) {
            switch ($dateFilter) {
                case 'today':
                    $query->whereDate('transaction_date', Carbon::today());
                    break;
                case 'this_week':
                    $query->whereBetween('transaction_date', [
                        Carbon::now()->startOfWeek(),
                        Carbon::now()->endOfWeek()
                    ]);
                    break;
                case 'this_month':
                    $query->whereMonth('transaction_date', Carbon::now()->month)
                        ->whereYear('transaction_date', Carbon::now()->year);
                    break;
            }
        } elseif (!empty($startDate) && !empty($endDate)) {
            $query->whereBetween('transaction_date', [
                Carbon::parse($startDate)->startOfDay(),
                Carbon::parse($endDate)->endOfDay()
            ]);
        }

        $total = $query->count();
        $creditMemos = $query->skip(($page - 1) * $perPage)->take($perPage)->get();

        return response()->json([
            'data' => $creditMemos,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'last_page' => ceil($total / $perPage)
        ], 200);
    }


    public function getCreditMemoSummary(Request $request)
    {
        try {
            $userId = $request->query('user_id');
            if (!$userId) {
                return response()->json(['error' => 'User ID is required'], 400);
            }

            $isEmpAdmin = DB::table('users')->where('id', $userId)->value('username') === 'empadmin' ||
                DB::table('model_has_roles')
                ->where('model_type', 'App\\User')
                ->where('model_id', $userId)
                ->where('role_id', 15)
                ->exists();

            $today = Carbon::today();
            $weekStart = $today->copy()->subDays(6); // 7 days total
            $monthStart = $today->copy()->startOfMonth();

            $total = Transaction::where('type', 'sell_return')->where('created_by', $userId)->count();

            $todayQuery = Transaction::where('type', 'sell_return')
                // ->where('created_by', $userId)
                ->when(!$isEmpAdmin, function ($query) use ($userId) {
                    $query->where('created_by', $userId);
                })
                ->whereDate('transaction_date', $today);

            $weekQuery = Transaction::where('type', 'sell_return')
                // ->where('created_by', $userId)
                ->when(!$isEmpAdmin, function ($query) use ($userId) {
                    $query->where('created_by', $userId);
                })
                ->whereBetween('transaction_date', [$weekStart, $today]);

            $monthQuery = Transaction::where('type', 'sell_return')
                // ->where('created_by', $userId)
                ->when(!$isEmpAdmin, function ($query) use ($userId) {
                    $query->where('created_by', $userId);
                })
                ->whereBetween('transaction_date', [$monthStart, $today]);

            $lastMemo = Transaction::where('type', 'sell_return')
                // ->where('created_by', $userId)
                ->when(!$isEmpAdmin, function ($query) use ($userId) {
                    $query->where('created_by', $userId);
                })
                ->latest('transaction_date')
                ->first();

            // Get daily breakdown for last 7 days
            $rawDaily = Transaction::selectRaw("DATE(transaction_date) as date, SUM(final_total) as amount")
                ->where('type', 'sell_return')
                // ->where('created_by', $userId)
                ->when(!$isEmpAdmin, function ($query) use ($userId) {
                    $query->where('created_by', $userId);
                })
                ->whereBetween('transaction_date', [$weekStart, $today])
                ->groupBy(DB::raw("DATE(transaction_date)"))
                ->pluck('amount', 'date');

            $daily_breakdown = [];
            for ($i = 0; $i < 7; $i++) {
                $date = $weekStart->copy()->addDays($i)->toDateString();
                $daily_breakdown[] = [
                    'date' => $date,
                    'amount' => (float) ($rawDaily[$date] ?? 0),
                ];
            }

            return response()->json([
                'total' => $total,
                'today' => [
                    'count' => $todayQuery->count(),
                    'amount' => $todayQuery->sum('final_total'),
                ],
                'week' => [
                    'count' => $weekQuery->count(),
                    'amount' => $weekQuery->sum('final_total'),
                ],
                'month' => [
                    'count' => $monthQuery->count(),
                    'amount' => $monthQuery->sum('final_total'),
                ],
                'last_memo' => $lastMemo ? [
                    'invoice_no' => $lastMemo->invoice_no,
                    'date' => $lastMemo->transaction_date,
                    'amount' => $lastMemo->final_total,
                ] : null,
                'daily_breakdown' => $daily_breakdown,
            ]);
        } catch (\Exception $e) {
            \Log::error('[CREDIT MEMO SUMMARY] Failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'error' => 'Server error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }


    public function showCreditMemo($id)
    {
        $memo = Transaction::where('type', 'sell_return')
            ->with([
                'contact:id,name',
                'sell_lines' => function ($q) {
                    $q->select(
                        'id',
                        'transaction_id',
                        'product_id',
                        DB::raw('CAST(quantity_returned AS SIGNED)  AS quantity'),
                        DB::raw('unit_price_inc_tax as price'),
                        'item_tax',
                        'gar_box_return_qty',
                        'gar_piece_return_qty',
                        'gar_piece_return_price'
                    );
                },

                'sell_lines.product:id,name,sku,main_image'
            ])
            ->findOrFail($id);

        return response()->json($memo, 200);
    }

    public function getTodaysCreditMemos(Request $request)
    {
        try {
            $userId = $request->query('user_id');

            if (!$userId) {
                return response()->json(['error' => 'User ID is required'], 400);
            }

            $today = \Carbon\Carbon::today()->format('Y-m-d');

            $creditMemos = \App\Transaction::where('created_by', $userId)
                ->where('type', 'sell_return')
                ->whereDate('transaction_date', $today)
                ->select('id', 'invoice_no', 'contact_id', 'final_total', 'transaction_date')
                ->with('contact:id,name')
                ->orderByDesc('transaction_date')
                ->get();

            return response()->json($creditMemos, 200);
        } catch (\Exception $e) {
            \Log::error('Error fetching today\'s credit memos: ' . $e->getMessage());

            return response()->json([
                'error' => 'Failed to retrieve today\'s credit memos',
                'message' => $e->getMessage()
            ], 500);
        }
    }


    public function updateCreditMemoData(Request $request)
    {
        $userId = $request->input('user_id', $request->query('user_id'));
        if (!$userId) {
            return response()->json(['error' => 'User ID is required'], 400);
        }

        $data = $request->input('data');
        if (empty($data['order_id'])) {
            return response()->json(['error' => 'Order ID (order_id) is required'], 400);
        }

        try {
            DB::beginTransaction();

            $transactionId = $data['order_id'];
            $transaction = Transaction::where('id', $transactionId)
                ->where('type', 'sell_return')
                ->first();

            if (!$transaction) {
                return response()->json(['error' => 'Credit Memo not found.'], 404);
            }

            $transaction->update([
                'contact_id' => $data['customer_id'],
                'transaction_date' => $data['date'],
                'discount_amount' => $data['discount'],
                'final_total' => $data['total_amount'],
                'status' => $data['status'],
                'updated_at' => now(),
            ]);

            TransactionSellLine::where('transaction_id', $transactionId)->delete();

            foreach ($data['items'] as $item) {
                $productId = $item['id'];
                $variationId = Variation::where('product_id', $productId)->value('id');

                if (!$variationId) {
                    \Log::warning("Variation not found for product ID: $productId");
                    continue;
                }

                TransactionSellLine::create([
                    'transaction_id' => $transactionId,
                    'product_id' => $productId,
                    'variation_id' => $variationId,
                    'quantity_returned' => $item['qty'],
                    'gar_box_return_qty' => 0.00,
                    'gar_piece_return_qty' => isset($item['gar_piece_return_qty']) ? (float) $item['gar_piece_return_qty'] : 0.00,
                    'gar_piece_return_price' => isset($item['gar_piece_return_price']) ? (float) $item['gar_piece_return_price'] : 0.00,
                    'unit_price_inc_tax' => $item['price'],
                    'unit_price' => $item['price'],
                    'item_tax' => $item['tax'],
                ]);
            }

            \Log::info('[CREDIT MEMO] Updated credit memo', [
                'transaction_id' => $transactionId,
                'user_id' => $userId,
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Credit Memo updated successfully.',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            \Log::error('[CREDIT MEMO] Failed to update credit memo', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'error' => 'Failed to update credit memo',
                'message' => $e->getMessage()
            ], 500);
        }
    }


    public function getUserPaymentHistory(Request $request)
    {
        $userId = $request->query('user_id');
        $business_id = 4;

        if (!$userId) {
            return response()->json(['error' => 'User ID is required'], 400);
        }
        
        $isEmpAdmin = DB::table('users')->where('id', $userId)->value('username') === 'empadmin' ||
            DB::table('model_has_roles')
            ->where('model_type', 'App\\User')
            ->where('model_id', $userId)
            ->where('role_id', 15)
            ->exists();

        $payments = TransactionPayment::leftJoin('transactions as t', 'transaction_payments.transaction_id', '=', 't.id')
            ->leftJoin('contacts as c', 'transaction_payments.payment_for', '=', 'c.id')
            ->where('transaction_payments.business_id', $business_id)
            // ->where('transaction_payments.created_by', $userId)
            ->when(!$isEmpAdmin, function ($query) use ($userId) {
                $query->where('transaction_payments.created_by', $userId);
            })
            // ->where('status','final')
            ->whereIn('t.type', ['sell', 'opening_balance'])
            ->whereNotNull('transaction_payments.method')
            ->select(
                'c.name as customer',
                'transaction_payments.payment_ref_no',
                'transaction_payments.method',
                'transaction_payments.amount',
                'transaction_payments.cash_note',
                'transaction_payments.cheque_number',
                'transaction_payments.created_at',
                'transaction_payments.paid_on'
            )
            ->orderByDesc('transaction_payments.created_at')
            // ->limit(10)
            ->get();

        return response()->json($payments);
    }
}