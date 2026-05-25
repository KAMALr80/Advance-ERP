<?php

use App\Http\Controllers\__Compute\APIController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SellPosController;
/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/
// routes/api.php

Route::get('/pos-data', [SellPosController::class, 'index3']);
Route::post('/order', 'ApiOrderController@createOrder')->name('api.order.create');
Route::get('/get-products-list' , 'UtilityApiController@getProductsList')->name('api.order.getProductsList');

// Offline POS Sync APIs moved to web.php for session sharing

Route::match(['get', 'post'], '/vapi/webhook', 'VapiController@webhook');

Route::get   ('{resource}',                [APIController::class, 'index']);
    Route::post  ('{resource}',                [APIController::class, 'store']);
    Route::put   ('{resource}/{id}',           [APIController::class, 'update']);
    Route::delete('{resource}/{id}',           [APIController::class, 'destroy']);
Route::middleware('auth:api')->get('/user', function (Request $request) {
    return $request->user();
});