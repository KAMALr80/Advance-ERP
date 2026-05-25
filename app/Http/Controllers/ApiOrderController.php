<?php

namespace App\Http\Controllers;

use App\Account;
use App\AccountTransaction;
use App\AccountType;
use App\Helpers\APIServices\InvoiceService;
use App\TransactionPayment;
use App\Utils\Util;
use DB;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Yajra\DataTables\Facades\DataTables;
use App\Media;
use App\Utils\ProductUtil;

class ApiOrderController extends Controller
{
    protected $commonUtil;
    protected $productUtil;

    /**
     * Constructor
     *
     * @param Util $commonUtil
     * @return void
     */
    public function __construct(Util $commonUtil, ProductUtil $productUtil)
    {
        $this->commonUtil = $commonUtil;
        $this->productUtil = $productUtil;
    }

    public function createOrder(Request $request)
    {
        $requestData = $request->all();
        
        $order = $requestData['order'];
        $products = $requestData['products'];
        $customer = $requestData['customer'];

        // Prepare product lines for InvoiceService
        $productLines = [];
        foreach ($products as $productItem) {
            $productLines[] = [
                'productID' => $productItem['external_id'],
                'quantity' => (int) $productItem['qty'],
                'priceAmount' => (float) $productItem['price'],
                'taxAmount' => 0, // Assuming no tax for now, adjust if needed
            ];
        }

        // Prepare request data for InvoiceService
       $invoiceRequestData = [
        'userID'            => 6,
        // 'contactID'         => $customer['external_id'] ,
        'contactID'         => 1,
        'transactionDate'   => date('Y-m-d H:i:s', strtotime($order['created_at'])),
        'transactionStatus' => in_array($order['status'], ['draft', 'final']) ? $order['status'] : 'draft',
        'shippingCharge'    => (float) $order['shipping_cost']['amount'],
        'discountAmount'    => (float) $order['discount']['amount'],
        'transactionType'   => 'sell',
        'paymentStatus'     => in_array($order['payment_status'] ?? '', ['paid', 'due', 'partial']) 
                                ? $order['payment_status'] 
                                : 'due',
        'priceGroupId'      => isset($order['price_group_id']) && is_numeric($order['price_group_id']) 
                                ? (int) $order['price_group_id'] 
                                : 0,
        'taxDeal'           => 'off',
        'staffNote'         => null,
        'productLines'      => $productLines,
    ];


        // Create a new request object for the InvoiceService
        $invoiceRequest = new Request($invoiceRequestData);
        // Initialize and call the InvoiceService
        $invoiceService = new InvoiceService();
        $response = $invoiceService->create($invoiceRequest);
        
        return $response;
    }
   
}   