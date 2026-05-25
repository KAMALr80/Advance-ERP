<?php

namespace App\Http\Controllers;

use App\Account;
use App\AccountTransaction;
use App\AccountType;
use App\Helpers\APIServices\InvoiceService;
use App\Helpers\SmartSyncHelper;
use App\TransactionPayment;
use App\Utils\Util;
use DB;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Yajra\DataTables\Facades\DataTables;
use App\Media;
use App\Models\SmartSyncValue;
use App\Utils\ProductUtil;

class UtilityApiController extends Controller
{
    private  $apiToken = 'API_TOKEN_kabKASDHdfasf';
   public function getProductsList(Request $request)
   {
    
    // if($request->header('api_access_token') != $this->apiToken){
    //     return response()->json([
    //         'success' => false,
    //         'message' => 'Unauthorized access'
    //     ], Response::HTTP_UNAUTHORIZED);
    // }
     $sync_type = $request->get('sync_type', 'all');
    $prepared_products = [];
            $message = 'No products found for the given sync type';
     $products = SmartSyncValue::productBaseQuery($sync_type)->get();
        if(!empty($products) && count($products) > 0){
            $prepared_products = SmartSyncHelper::prepareProducts($products);
            $message = 'Products fetched successfully';
        }
        return response()->json([
            'success' => true,
            'data' => $prepared_products,
            'message' => $message
        ], Response::HTTP_OK);
   }
   
}   