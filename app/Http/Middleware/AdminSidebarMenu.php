<?php

namespace App\Http\Middleware;

use App\Utils\ModuleUtil;
use Closure;
use Menu;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class AdminSidebarMenu
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        if ($request->ajax()) {
            return $next($request);
        }

        Menu::create('admin-sidebar-menu', function ($menu) {
            $enabled_modules = !empty(session('business.enabled_modules')) ? session('business.enabled_modules') : [];
            //Home
            $menu->url(action('HomeController@index'), __('home.home'), ['icon' => 'fa fas fa-tachometer-alt', 'active' => request()->segment(1) == 'home'])->order(5);

            if (auth()->user()->can('delivery.exclusive') && auth()->user()->id != 6) {
                $menu->url(action('OrderDeliveryController@index'), __('Order Delivery'), ['icon' => 'fa fas fa-list-alt', 'active' => request()->segment(1) == 'order-delivery'])->order(80);
                return true;
            }
            //User management dropdown
            if (auth()->user()->can('user.view') || auth()->user()->can('user.create') || auth()->user()->can('roles.view')) {
                $menu->dropdown(
                    __('user.user_management'),
                    function ($sub) {
                        if (auth()->user()->can('user.view')) {
                            $sub->url(
                                action('ManageUserController@index'),
                                __('user.users'),
                                ['icon' => 'fa fas fa-user', 'active' => request()->segment(1) == 'users']
                            );
                        }
                        if (auth()->user()->can('roles.view')) {
                            $sub->url(
                                action('RoleController@index'),
                                __('user.roles'),
                                ['icon' => 'fa fas fa-briefcase', 'active' => request()->segment(1) == 'roles']
                            );
                        }
                        // if (auth()->user()->can('user.create')) {
                        //     $sub->url(
                        //         action('SalesCommissionAgentController@index'),
                        //         __('lang_v1.sales_commission_agents'),
                        //         ['icon' => 'fa fas fa-handshake', 'active' => request()->segment(1) == 'sales-commission-agents']
                        //     );
                        // }
                    },
                    ['icon' => 'fa fas fa-users']
                )->order(10);
            }

            //Contacts dropdown
            if (auth()->user()->can('supplier.view') || auth()->user()->can('customer.view')) {
                $menu->dropdown(
                    __('Profiles'),
                    function ($sub) {
                        if (auth()->user()->can('supplier.view')) {
                            $sub->url(
                                action('ContactController@index', ['type' => 'supplier']),
                                __('report.supplier'),
                                ['icon' => 'fa fas fa-star', 'active' => request()->input('type') == 'supplier']
                            );
                        }
                        if (auth()->user()->can('customer.view')) {
                            $sub->url(
                                action('ContactController@index', ['type' => 'customer']),
                                __('report.customer'),
                                ['icon' => 'fa fas fa-star', 'active' => request()->input('type') == 'customer']
                            );
                            // $sub->url(
                            //     action('CustomerGroupController@index'),
                            //     __('lang_v1.customer_groups'),
                            //     ['icon' => 'fa fas fa-users', 'active' => request()->segment(1) == 'customer-group']
                            // );
                        }
                        if (auth()->user()->can('product.create')) {
                            $sub->url(
                                action('SellingPriceGroupController@index'),
                                __('lang_v1.customer_groups'),
                                ['icon' => 'fa fas fa-circle', 'active' => request()->segment(1) == 'selling-price-group']
                            );
                        }
                        if (auth()->user()->can('supplier.create') || auth()->user()->can('customer.create')) {
                            $sub->url(
                                action('ContactController@getImportContacts'),
                                __('lang_v1.import_contacts'),
                                ['icon' => 'fa fas fa-download', 'active' => request()->segment(1) == 'contacts' && request()->segment(2) == 'import']
                            );
                        }

                        $sub->url(
                            route('ai_communication.dashboard'),
                            __('AI Communication'),
                            ['icon' => 'fa fas fa-robot', 'active' => request()->segment(1) == 'ai-communication']
                        );

                        if(!empty(env('GOOGLE_MAP_API_KEY'))) {
                            $sub->url(
                                action('ContactController@contactMap'),
                                __('lang_v1.map'),
                                ['icon' => 'fa fas fa-map-marker-alt', 'active' => request()->segment(1) == 'contacts' && request()->segment(2) == 'map']
                            );
                        }
                    },
                    ['icon' => 'fa fas fa-address-book', 'id' => "tour_step4"]
                )->order(15);
            }

            //Products dropdown
            if (
                auth()->user()->can('product.view') || auth()->user()->can('product.create') ||
                auth()->user()->can('brand.view') || auth()->user()->can('unit.view') ||
                auth()->user()->can('category.view') || auth()->user()->can('brand.create') ||
                auth()->user()->can('unit.create') || auth()->user()->can('category.create')) {
                $menu->dropdown(
                    __('sale.products'),
                    function ($sub) {
                        if (auth()->user()->can('product.view')) {
                            $sub->url(
                                action('ProductController@index'),
                                __('All Items'),
                                ['icon' => 'fa fas fa-list', 'active' => request()->segment(1) == 'products' && request()->segment(2) == '']
                            );
                        }
                        if (auth()->user()->can('product.create')) {
                            $sub->url(
                                action('ProductController@create'),
                                __('product.add_product'),
                                ['icon' => 'fa fas fa-plus-circle', 'active' => request()->segment(1) == 'products' && request()->segment(2) == 'create']
                            );
                        }
                        // if (auth()->user()->can('product.create')) {
                        //     $sub->url(
                        //         action('VariationTemplateController@index'),
                        //         __('product.variations'),
                        //         ['icon' => 'fa fas fa-circle', 'active' => request()->segment(1) == 'variation-templates']
                        //     );
                        // }
                        if (auth()->user()->can('category.view') || auth()->user()->can('category.create')) {
                            $sub->url(
                                action('TaxonomyController@index') . '?type=product',
                                __('category.categories'),
                                ['icon' => 'fa fas fa-tags', 'active' => request()->segment(1) == 'taxonomies' && request()->get('type') == 'product']
                            );
                        }
                        if (auth()->user()->can('brand.view') || auth()->user()->can('brand.create')) {
                            $sub->url(
                                action('BrandController@index'),
                                __('brand.brands'),
                                ['icon' => 'fa fas fa-gem', 'active' => request()->segment(1) == 'brands']
                            );
                        }
                        if (auth()->user()->can('unit.view') || auth()->user()->can('unit.create')) {
                            $sub->url(
                                action('UnitController@index'),
                                __('unit.units'),
                                ['icon' => 'fa fas fa-balance-scale', 'active' => request()->segment(1) == 'units']
                            );
                        }
                        if (auth()->user()->can('product.view')) {
                            $sub->url(
                                action('LabelsController@show'),
                                __('barcode.print_labels'),
                                ['icon' => 'fa fas fa-barcode', 'active' => request()->segment(1) == 'labels' && request()->segment(2) == 'show']
                            );
                        }
                        if (auth()->user()->can('product.create')) {
                            $sub->url(
                                action('ImportProductsController@index'),
                                __('product.import_products'),
                                ['icon' => 'fa fas fa-download', 'active' => request()->segment(1) == 'import-products']
                            );
                        }

                        $sub->url(
                            action('ProductController@catalogMaker'),
                            'Catalog Maker',
                            ['icon' => 'fa fas fa-book', 'active' => request()->segment(1) == 'catalog-maker']
                        );


                        //  if (auth()->user()->can('product.opening_stock')) {
                        //      $sub->url(
                        //          action('ImportOpeningStockController@index'),
                        //          __('lang_v1.import_opening_stock'),
                        //          ['icon' => 'fa fas fa-download', 'active' => request()->segment(1) == 'import-opening-stock']
                        //      );
                        //  }
                        //  if (auth()->user()->can('product.create')) {
                        //      $sub->url(
                        //          action('SellingPriceGroupController@index'),
                        //          __('lang_v1.selling_price_group'),
                        //          ['icon' => 'fa fas fa-circle', 'active' => request()->segment(1) == 'selling-price-group']
                        //      );
                        //  }


                        // $sub->url(
                        //     action('WarrantyController@index'),
                        //     __('lang_v1.warranties'),
                        //     ['icon' => 'fa fas fa-shield-alt', 'active' => request()->segment(1) == 'warranties']
                        // );
                    },
                    ['icon' => 'fa fas fa-cubes', 'id' => 'tour_step5']
                )->order(20);
            }

            //Purchase dropdown
            //  if (in_array('purchases', $enabled_modules) && (auth()->user()->can('purchase.view') || auth()->user()->can('purchase.create') || auth()->user()->can('purchase.update'))) {
            //      $menu->dropdown(
            //          __('purchase.purchases'),
            //          function ($sub) {
            //             if (auth()->user()->can('purchase.view') || auth()->user()->can('view_own_purchase')) {
            //                 $sub->url(
            //                     action('PurchaseController@index'),
            //                     __('purchase.list_purchase'),
            //                     ['icon' => 'fa fas fa-list', 'active' => request()->segment(1) == 'purchases' && request()->segment(2) == null]
            //                 );
            //             }
            //             if (auth()->user()->can('purchase.create')) {
            //                 $sub->url(
            //                     action('PurchaseController@create'),
            //                     __('purchase.add_purchase'),
            //                     ['icon' => 'fa fas fa-plus-circle', 'active' => request()->segment(1) == 'purchases' && request()->segment(2) == 'create']
            //                 );
            //             }
            //              if (auth()->user()->can('purchase.update')) {
            //                  $sub->url(
            //                      action('PurchaseReturnController@index'),
            //                      __('Vendor Return'),
            //                      ['icon' => 'fa fas fa-undo', 'active' => request()->segment(1) == 'purchase-return']
            //                  );
            //              }
            //          },
            //          ['icon' => 'fa fas fa-arrow-circle-down', 'id' => 'tour_step6']
            //      )->order(25);
            //  }
            //Sell dropdown
            if (auth()->user()->can('sell.view') || auth()->user()->can('sell.create') || auth()->user()->can('direct_sell.access') ||  auth()->user()->can('view_own_sell_only') || auth()->user()->can('access_sell_return')) {
                $menu->dropdown(
                    __('All Orders'),
                    function ($sub) use ($enabled_modules) {

                        // if (in_array('add_sale', $enabled_modules) && auth()->user()->can('direct_sell.access')) {
                        //     $sub->url(
                        //         action('SellController@create'),
                        //         __('sale.add_sale'),
                        //         ['icon' => 'fa fas fa-plus-circle', 'active' => request()->segment(1) == 'sells' && request()->segment(2) == 'create' && empty(request()->get('status'))]
                        //     );
                        // }
                   //     if (auth()->user()->can('sell.view')) {
                     //       $sub->url(
                       //         action('SellPosController@index'),
                         //       __('sale.list_pos'),
                           //     ['icon' => 'fa fas fa-list', 'active' => request()->segment(1) == 'pos' && request()->segment(2) == null]
                        //    );
                    //    }
                        if (auth()->user()->can('sell.create')) {
                            if (in_array('pos_sale', $enabled_modules)) {
                                $sub->url(
                                    action('SellPosController@create'),
                                    'Create Order',
                                    ['icon' => 'fa fas fa-plus-circle', 'active' => request()->segment(1) == 'pos' && request()->segment(2) == 'create']
                                );
                            }
                        }
                        if (auth()->user()->can('list_drafts')) {
                            $sub->url(
                                action('SellController@getDrafts'),
                                __('lang_v1.list_drafts'),
                                ['icon' => 'fa fas fa-pen-square', 'active' => request()->segment(1) == 'sells' && request()->segment(2) == 'drafts']
                            );
                        }
                        // if (in_array('add_sale', $enabled_modules) && auth()->user()->can('direct_sell.access')) {
                        //     $sub->url(
                        //         action('SellController@create', ['status' => 'quotation']),
                        //         __('lang_v1.add_quotation'),
                        //         ['icon' => 'fa fas fa-plus-circle', 'active' => request()->get('status') == 'quotation']
                        //     );
                        // }
                        // if (auth()->user()->can('list_quotations')) {
                        //     $sub->url(
                        //         action('SellController@getQuotations'),
                        //         __('lang_v1.list_quotations'),
                        //         ['icon' => 'fa fas fa-pen-square', 'active' => request()->segment(1) == 'sells' && request()->segment(2) == 'quotations']
                        //     );
                        // }

                        if (auth()->user()->can('direct_sell.access') ||  auth()->user()->can('view_own_sell_only')) {
                            $sub->url(
                                action('SellController@index'),
                                __('List Orders'),
                                ['icon' => 'fa fas fa-list', 'active' => request()->segment(1) == 'sells' && request()->segment(2) == null]
                            );
                        }

                        if (auth()->user()->can('access_shipping')) {
                            $sub->url(
                                action('SellController@shipments'),
                                __('List Shipments'),
                                ['icon' => 'fa fas fa-truck', 'active' => request()->segment(1) == 'shipments']
                            );
                        }
                        // if (auth()->user()->can('list_payment_verified')) {
                        //     $sub->url(
                        //         action('SellController@getPaymentVerified'),
                        //         __('lang_v1.list_payment_verified'),
                        //         ['icon' => 'fa fas fa-pen-square', 'active' => request()->segment(1) == 'sells' && request()->segment(2) == 'payment-verified']
                        //     );
                        // }

                        if (auth()->user()->can('purchase.view') || auth()->user()->can('view_own_purchase')) {


                            $sub->url(
                                action('PurchaseOrderController@index'),
                                __('Purchase Order'),
                                ['icon' => 'fa fas fa-list', 'active' => request()->segment(1) == 'purchase-order' && request()->segment(2) == null]
                            );

                            $sub->url(
                                action('PurchaseController@index'),
                                __('Vendor Bills'),
                                ['icon' => 'fa fas fa-list', 'active' => request()->segment(1) == 'purchases' && request()->segment(2) == null]
                            );
                        }

                        // $sub->url(
                        //     action('DocumentAndNoteController@reports'),
                        //     __('PO'),
                        //     ['icon' => 'fa fas fa-users', 'class' => 'docs_and_notes_btn', 'active' => request()->segment(3) == 'reports']
                        // );

                        // if (auth()->user()->can('discount.access')) {
                        //     $sub->url(
                        //         action('DiscountController@index'),
                        //         __('lang_v1.discounts'),
                        //         ['icon' => 'fa fas fa-percent', 'active' => request()->segment(1) == 'discount']
                        //     );
                        // }
                        if (in_array('subscription', $enabled_modules) && auth()->user()->can('direct_sell.access')) {
                            $sub->url(
                                action('SellPosController@listSubscriptions'),
                                __('lang_v1.subscriptions'),
                                ['icon' => 'fa fas fa-recycle', 'active' => request()->segment(1) == 'subscriptions']
                            );
                        }

                        // if (auth()->user()->can('sell.create')) {
                        //     $sub->url(
                        //         action('ImportSalesController@index'),
                        //         __('lang_v1.import_sales'),
                        //         ['icon' => 'fa fas fa-file-import', 'active' => request()->segment(1) == 'import-sales']
                        //     );
                        // }

                        if (auth()->user()->can('sell.view')) {
                            $sub->url(
                                action('SellController@zelleApprovals'),
                                __('Zelle Verification'),
                                ['icon' => 'fa fas fa-shield-halved', 'active' => request()->segment(1) == 'sells' && request()->segment(2) == 'zelle-approvals']
                            );

                            $sub->url(
                                action('SellController@zelleUrlGenerator'),
                                __('Zelle URL Generator'),
                                ['icon' => 'fa fas fa-link', 'active' => request()->segment(1) == 'sells' && request()->segment(2) == 'zelle-url-generator']
                            );
                        }
                    },
                    ['icon' => 'fa fas fa-arrow-circle-up', 'id' => 'tour_step7']
                )->order(30);
            }

            // AI Communication Center
            $menu->dropdown(
                __('🤖 AI Communication'),
                function ($sub) {
                    $sub->url(
                        action('AICommunicationController@dashboard'),
                        __('📊 Dashboard'),
                        ['icon' => '', 'active' => request()->segment(1) == 'ai-communication' && request()->segment(2) == '']
                    );
                    $sub->url(
                        action('AICommunicationController@manager'),
                        __('☎️ AI Call Manager'),
                        ['icon' => '', 'active' => request()->segment(1) == 'ai-communication' && request()->segment(2) == 'manager']
                    );
                    $sub->url(
                        action('AICommunicationController@duePayments'),
                        __('💸 Due Payment Calls'),
                        ['icon' => '', 'active' => request()->segment(1) == 'ai-communication' && request()->segment(2) == 'due-payments']
                    );
                    $sub->url(
                        action('AICommunicationController@liveCalls'),
                        __('🎧 Live Calls'),
                        ['icon' => '', 'active' => request()->segment(1) == 'ai-communication' && request()->segment(2) == 'live-calls']
                    );
                    $sub->url(
                        action('AICommunicationController@analytics'),
                        __('📈 Call Analytics'),
                        ['icon' => '', 'active' => request()->segment(1) == 'ai-communication' && request()->segment(2) == 'analytics']
                    );
                },
                ['icon' => '']
            )->order(35);

            //Stock transfer dropdown
            // if (in_array('stock_transfers', $enabled_modules) && (auth()->user()->can('purchase.view') || auth()->user()->can('purchase.create'))) {
            //     $menu->dropdown(
            //         __('lang_v1.stock_transfers'),
            //         function ($sub) {
            //             if (auth()->user()->can('purchase.view')) {
            //                 $sub->url(
            //                     action('StockTransferController@index'),
            //                     __('lang_v1.list_stock_transfers'),
            //                     ['icon' => 'fa fas fa-list', 'active' => request()->segment(1) == 'stock-transfers' && request()->segment(2) == null]
            //                 );
            //             }
            //             if (auth()->user()->can('purchase.create')) {
            //                 $sub->url(
            //                     action('StockTransferController@create'),
            //                     __('lang_v1.add_stock_transfer'),
            //                     ['icon' => 'fa fas fa-plus-circle', 'active' => request()->segment(1) == 'stock-transfers' && request()->segment(2) == 'create']
            //                 );
            //             }
            //         },
            //         ['icon' => 'fa fas fa-truck']
            //     )->order(35);
            // }

            //stock adjustment dropdown
            if (in_array('stock_adjustment', $enabled_modules) && ( auth()->user()->can('purchase_return.view') || auth()->user()->can('purchase_return.view.own') || auth()->user()->can('purchase.view') || auth()->user()->can('purchase.create'))) {
                $menu->dropdown(
                    __('Inventory Adjustment'),
                    function ($sub) {
                        if (auth()->user()->can('purchase.view')) {
                            $sub->url(
                                action('StockAdjustmentController@index'),
                                __('stock_adjustment.list'),
                                ['icon' => 'fa fas fa-list', 'active' => request()->segment(1) == 'stock-adjustments' && request()->segment(2) == null]
                            );
                        }
                        if (auth()->user()->can('purchase.create')) {
                            $sub->url(
                                action('StockAdjustmentController@create'),
                                __('stock_adjustment.add'),
                                ['icon' => 'fa fas fa-plus-circle', 'active' => request()->segment(1) == 'stock-adjustments' && request()->segment(2) == 'create']
                            );
                        }
                        if (auth()->user()->can('purchase_return.view') || auth()->user()->can('purchase_return.view.own')) {
                            $sub->url(
                                action('PurchaseReturnController@index'),
                                __('Vendor Credit Memo'),
                                ['icon' => 'fa fas fa-undo', 'active' => request()->segment(1) == 'purchase-return']
                            );
                        }
                        // $sub->url(
                        //     action('SellReturnController@sellReturn'),
                        //     __('Sell Return'),
                        //     ['icon' => 'fa fas fa-undo', 'active' => request()->segment(1) == 'sells-return']
                        // );
                        if (auth()->user()->can('access_sell_return')) {
                            $sub->url(
                                action('SellReturnController@index'),
                                __('Credit Memos'),
                                ['icon' => 'fa fas fa-undo', 'active' => request()->segment(1) == 'sell-return' && request()->segment(2) == null]
                            );
                        }
                    },
                    ['icon' => 'fa fas fa-database']
                )->order(40);
            }

            //Expense dropdown
            if (in_array('expenses', $enabled_modules) && (auth()->user()->can('expense.access') || auth()->user()->can('view_own_expense'))) {
                $menu->dropdown(
                    __('expense.expenses'),
                    function ($sub) {
                        $sub->url(
                            action('ExpenseController@index'),
                            __('lang_v1.list_expenses'),
                            ['icon' => 'fa fas fa-list', 'active' => request()->segment(1) == 'expenses' && request()->segment(2) == null]
                        );
                        $sub->url(
                            action('ExpenseController@create'),
                            __('expense.add_expense'),
                            ['icon' => 'fa fas fa-plus-circle', 'active' => request()->segment(1) == 'expenses' && request()->segment(2) == 'create']
                        );
                        $sub->url(
                            action('ExpenseCategoryController@index'),
                            __('expense.expense_categories'),
                            ['icon' => 'fa fas fa-circle', 'active' => request()->segment(1) == 'expense-categories']
                        );
                    },
                    ['icon' => 'fa fas fa-minus-circle']
                )->order(45);
            }
            //Accounts dropdown
            if (auth()->user()->can('account.access') && in_array('account', $enabled_modules)) {
                $menu->dropdown(
                    __('lang_v1.payment_accounts'),
                    function ($sub) {
                        $sub->url(
                            action('AccountController@index'),
                            __('account.list_accounts'),
                            ['icon' => 'fa fas fa-list', 'active' => request()->segment(1) == 'account' && request()->segment(2) == 'account']
                        );
                        $sub->url(
                            action('AccountReportsController@balanceSheet'),
                            __('account.balance_sheet'),
                            ['icon' => 'fa fas fa-book', 'active' => request()->segment(1) == 'account' && request()->segment(2) == 'balance-sheet']
                        );
                        $sub->url(
                            action('AccountReportsController@trialBalance'),
                            __('account.trial_balance'),
                            ['icon' => 'fa fas fa-balance-scale', 'active' => request()->segment(1) == 'account' && request()->segment(2) == 'trial-balance']
                        );
                        $sub->url(
                            action('AccountController@cashFlow'),
                            __('lang_v1.cash_flow'),
                            ['icon' => 'fa fas fa-exchange-alt', 'active' => request()->segment(1) == 'account' && request()->segment(2) == 'cash-flow']
                        );
                        $sub->url(
                            action('AccountReportsController@paymentAccountReport'),
                            __('account.payment_account_report'),
                            ['icon' => 'fa fas fa-file-alt', 'active' => request()->segment(1) == 'account' && request()->segment(2) == 'payment-account-report']
                        );

                    },
                    ['icon' => 'fa fas fa-money-check-alt']
                )->order(50);
            }
            //Report dropdown
            if (auth()->user()->hasRole('Admin#' . auth()->user()->business_id)
                || auth()->user()->hasRole('Administration#' . auth()->user()->business_id)
                || auth()->user()->hasRole('Cashier - Level 2 (Advanced)#' . auth()->user()->business_id)
                || auth()->user()->hasRole('Accounts#' . auth()->user()->business_id)
                || in_array('account', $enabled_modules)) {

                $menu->dropdown(
                    __('Reports'),
                    function ($menu) use ($enabled_modules){
                        if (auth()->user()->hasRole('Admin#' . auth()->user()->business_id)
                            || auth()->user()->hasRole('Administration#' . auth()->user()->business_id)
                            || auth()->user()->hasRole('Accounts#' . auth()->user()->business_id)
                            || auth()->user()->hasRole('Cashier - Level 2 (Advanced)#' . auth()->user()->business_id)) {

                            $menu->dropdown(
                            __('Account Reports'),

                                function ($sub)  {

                                    if (auth()->user()->hasRole('Admin#' . auth()->user()->business_id)
                                    || auth()->user()->hasRole('Accounts#' . auth()->user()->business_id)
                                    || auth()->user()->hasRole('Administration#' . auth()->user()->business_id)) {
                                        $sub->url(
                                            action('ReportController@sellPaymentReport'),
                                            __('lang_v1.sell_payment_report'),
                                            ['icon' => 'fa fas fa-search-dollar', 'active' => request()->segment(2) == 'sell-payment-report']
                                        );
                                        $sub->url(
                                            action('ReportController@getCollectedPaymentReport'),
                                            __('Collected Payment Report'),
                                            ['icon' => 'fa fas fa-search-dollar', 'active' => request()->segment(2) == 'collected-payment-report']
                                        );
                                        $sub->url(
                                            action('ReportController@NewBalanceReport'),
                                            'New Balance Report',
                                            ['icon' => 'fa fas fa-search-minus', 'active' => request()->segment(2) == 'BalanceReport']
                                        );
                                    }

                                    if(auth()->user()->hasRole('Cashier - Level 2 (Advanced)#' . auth()->user()->business_id)){
                                          $sub->url(
                                            action('ReportController@NewBalanceReport'),
                                            'New Balance Report',
                                            ['icon' => 'fa fas fa-search-minus', 'active' => request()->segment(2) == 'BalanceReport']
                                        );
                                    }
                                    if (auth()->user()->hasRole('Admin#' . auth()->user()->business_id)
                                        || auth()->user()->hasRole('Administration#' . auth()->user()->business_id)
                                        || auth()->user()->hasRole('Accounts#' . auth()->user()->business_id)) {
                                        // $sub->url(
                                        //     action('ReportController@getExpenseReport'),
                                        //     __('report.expense_report'),
                                        //     ['icon' => 'fa fas fa-search-minus', 'active' => request()->segment(2) == 'expense-report']
                                        // );
                                        $sub->url(
                                            action('ReportController@getBalanceReport'),
                                            'Balance Report',
                                            ['icon' => 'fa fas fa-search-minus', 'active' => request()->segment(2) == 'balance-report']
                                        );
                                        $sub->url(
                                            action('ReportController@purchasePaymentReport'),
                                            __('lang_v1.purchase_payment_report'),
                                            ['icon' => 'fa fas fa-search-dollar', 'active' => request()->segment(2) == 'purchase-payment-report']
                                        );
                                        $sub->url(
                                            action('ReportController@getPurchaseSell'),
                                            __('report.purchase_sell_report'),
                                            ['icon' => 'fa fas fa-exchange-alt', 'active' => request()->segment(2) == 'purchase-sell']
                                        );
                                        // if (auth()->user()->can('tax_report.view')) {
                                        //     $sub->url(
                                        //         action('ReportController@getTaxReport'),
                                        //         __('report.tax_report'),
                                        //         ['icon' => 'fa fas fa-percent', 'active' => request()->segment(2) == 'tax-report']
                                        //     );
                                        // }
                                        // $sub->url(
                                        //     action('ReportController@getExpiredDocumentAndNoteReport'),
                                        //     __('Expired Document & Note Report'),
                                        //     ['icon' => 'fa fas fa-address-book', 'active' => request()->segment(2) == 'expired-document-and-note-report']
                                        // );
                                        // payables and Receivables report
                                        $sub->url(
                                            action('ReportController@getPayablesReceivablesReport'),
                                            __('report.payables_receivables_report'),
                                            ['icon' => 'fa fas fa-address-book', 'active' => request()->segment(2) == 'payables-receivables-report']
                                        );

                                    }
                                },


                                ['icon' => 'fa fas fa-users']
                            )->order(50);
                        }

                        if (auth()->user()->hasRole('Admin#' . auth()->user()->business_id) || auth()->user()->hasRole('Administration#' . auth()->user()->business_id)){

                            $menu->dropdown(
                            __(' Sales Reports'),

                                function ($sub) use ($enabled_modules) {
                                    if (auth()->user()->hasRole('Admin#' . auth()->user()->business_id) || auth()->user()->hasRole('Administration#' . auth()->user()->business_id)){
                                            $sub->url(
                                                action('__Compute\AnalyticsController@productAnalytics'),
                                                __('Product Analytics Report'),
                                                ['icon' => 'fa fas fa-file-invoice-dollar', 'active' => request()->segment(2) == 'category-wise-sale-report']
                                            );
                                            $sub->url(
                                                action('ReportController@getCategorywisesalereport'),
                                                __('Category Wise Sale Report'),
                                                ['icon' => 'fa fas fa-file-invoice-dollar', 'active' => request()->segment(2) == 'category-wise-sale-report']
                                            );
                                            $sub->url(
                                                action('ReportController@getBrandwisesalereport'),
                                                __('Brand Wise Sale Report'),
                                                ['icon' => 'fa fas fa-file-invoice-dollar', 'active' => request()->segment(2) == 'brand-wise-sale-report']
                                            );
                                            $sub->url(
                                                action('ReportController@getProductwisesalereport'),
                                                __('Product Wise Sale Report'),
                                                ['icon' => 'fa fas fa-file-invoice-dollar', 'active' => request()->segment(2) == 'product-wise-sale-report']
                                            );
                                            $sub->url(
                                                action('ReportController@getsaleTreeReport'),
                                                __('Sales Tree Report'),
                                                ['icon' => 'fa fas fa-file-invoice-dollar', 'active' => request()->segment(2) == 'sales-tree-report']
                                            );

                                            $sub->url(
                                                action('ReportController@productSellingReport'),
                                                __('Product Selling Report'),
                                                ['icon' => 'fa fas fa-arrow-circle-down', 'active' => request()->segment(2) == 'product-selling-report']
                                            );

                                            if (auth()->user()->can('profit_loss_report.view')) {
                                                $sub->url(
                                                    action('__Compute\ComputeController@backOrderReport'),
                                                    __('Back Order Report'),
                                                    ['icon' => 'fa fas fa-file-invoice-dollar', 'active' => request()->segment(2) == 'back-order']
                                                );
                                            }

                                            // if (auth()->user()->can('weekend_report.view')) {
                                                $sub->url(
                                                    action('ReportController@getWeekendReport'),
                                                    __('End Of Week Report'),
                                                    ['icon' => 'fa fas fa-file-invoice-dollar', 'active' => request()->segment(2) == 'weekend-report']
                                                );
                                            // }
                                            //if (auth()->user()->can('contacts_report.view')) {
                                                $sub->url(
                                                    action('ReportController@getSalesAccountRepresentativeReport'),
                                                    __('lang_v1.sales_account_representative'),
                                                    ['icon' => 'fa fas fa-users', 'active' => request()->segment(2) == 'sales-by-account-representative']
                                                );
                                            //}

                                            //export invoice tab start
                                            //if (auth()->user()->can('export_invoice.view')) {
                                                $sub->url(
                                                    action('SellPosController@exportInvoice'),
                                                    __('report.export_invoice'),
                                                    ['icon' => 'fa fas fa-percent', 'active' => request()->segment(2) == 'exportInvoice']
                                                );
                                           // }
                                            //export invoice tab end

                                            //echeck generate tab start
                                            // if (auth()->user()->can('echeck-generator.view')) {
                                                $sub->url(
                                                    action('SellPosController@eCheckGenerate'),
                                                    __('Generate Echeck'),
                                                    ['icon' => 'fa fas fa-percent', 'active' => request()->segment(2) == 'echeck-generator']
                                                );
                                            //}
                                            //deleted generate tab end
                                    }
                                },



                                ['icon' => 'fa fas fa-chart-bar']
                            )->order(70);
                        }

                        if (auth()->user()->hasRole('Admin#' . auth()->user()->business_id)
                            || auth()->user()->hasRole('Administration#' . auth()->user()->business_id)
                            || auth()->user()->hasRole('Accounts#' . auth()->user()->business_id)
                            || auth()->user()->hasRole('Cashier - Level 2 (Advanced)#' . auth()->user()->business_id)) {


                             $menu->dropdown(
                            __(' Inventory Reports'),

                                function ($sub) use ($enabled_modules) {
                                    if (auth()->user()->hasRole('Admin#' . auth()->user()->business_id)
                                    || auth()->user()->hasRole('Administration#' . auth()->user()->business_id)
                                    || auth()->user()->hasRole('Cashier - Level 2 (Advanced)#' . auth()->user()->business_id)
                                    || auth()->user()->hasRole('Accounts#' . auth()->user()->business_id) ) {
                                        $sub->url(
                                            action('__Compute\ReportComputeController@priceUpdateReport'),
                                            __('Price Update Report'), [
                                                'icon' => 'fa fas fa-user-secret',
                                                'active' => request()->segment(2) == 'price-update',
                                            ]
                                        );
                                        $sub->url(
                                            action('__Compute\ReportComputeController@underStockReport'),
                                            __('Under Stock Report'), [
                                                'icon' => 'fa fas fa-user-secret',
                                                'active' => request()->segment(2) == 'understock',
                                            ]
                                        );
                                        $sub->url(
                                            action('__Compute\ReportComputeController@overStockReport'),
                                            __('Over Stock Report'), [
                                                'icon' => 'fa fas fa-user-secret',
                                                'active' => request()->segment(2) == 'overstock',
                                            ]
                                        );
                                        // $sub->url(
                                        //     action('__Compute\ReportComputeController@velocityReport'),
                                        //     __('Velocity Report'), [
                                        //         'icon' => 'fa fas fa-user-secret',
                                        //         'active' => request()->segment(2) == 'velocity',
                                        //     ]
                                        // );
                                        // $sub->url(
                                        //     action('__Compute\ReportComputeController@skuReport'),
                                        //     __('SKU Report'), [
                                        //         'icon' => 'fa fas fa-user-secret',
                                        //         'active' => request()->segment(2) == 'sku-performance',
                                        //     ]
                                        // );
                                        // $sub->url(
                                        //     action('ReportController@productOnhandList'),
                                        //     __('restaurant.onhand_item_report'), [
                                        //         'icon' => 'fa fas fa-user-secret',
                                        //         'active' => request()->segment(2) == 'on-hand-reports',
                                        //     ]
                                        // );
                                        $sub->url(
                                            action('ReportController@itemInventory'),
                                            __('restaurant.item_inventory_report'), [
                                                'icon' => 'fa fas fa-user-secret',
                                                'active' => request()->segment(2) == 'item-inventory',
                                            ]
                                        );

                                        $sub->url(
                                            action('ReportController@getproductSellReport'),
                                            __('lang_v1.product_sell_report'),
                                            ['icon' => 'fa fas fa-arrow-circle-up', 'active' => request()->segment(2) == 'product-sell-report']
                                        );
                                        $sub->url(
                                            action('ReportController@getproductPurchaseReport'),
                                            __('lang_v1.product_purchase_report'),
                                            ['icon' => 'fa fas fa-arrow-circle-down', 'active' => request()->segment(2) == 'product-purchase-report']
                                        );

                                        $sub->url(
                                            action('ReportController@itemsReport'),
                                            __('lang_v1.items_report'),
                                            ['icon' => 'fa fas fa-tasks', 'active' => request()->segment(2) == 'items-report']
                                        );

                                        $sub->url(
                                            action('ReportController@getTrendingProducts'),
                                            __('report.trending_products'),
                                            ['icon' => 'fa fas fa-chart-line', 'active' => request()->segment(2) == 'trending-products']
                                        );

                                        if (in_array('stock_adjustment', $enabled_modules)) {
                                            $sub->url(
                                                action('ReportController@getStockAdjustmentReport'),
                                                __('report.stock_adjustment_report'),
                                                ['icon' => 'fa fas fa-sliders-h', 'active' => request()->segment(2) == 'stock-adjustment-report']
                                            );
                                        }

                                        $sub->url(
                                            action('ReportController@getOutOfStockReport'),
                                            __('Out Of Stock Report'),
                                            ['icon' => 'fa fas fa-sliders-h', 'active' => request()->segment(2) == 'out-of-stock-report']
                                        );

                                    }

                                    if(auth()->user()->hasRole('Admin#' . auth()->user()->business_id)
                                    || auth()->user()->hasRole('Administration#' . auth()->user()->business_id)){
                                        if (auth()->user()->can('stock_report.view')) {
                                            $sub->url(
                                                action('ReportController@getStockReportNew'),
                                                __('report.stock_report'),
                                                ['icon' => 'fa fas fa-hourglass-half', 'active' => request()->segment(2) == 'stock-report']
                                            );
                                        }
                                    }

                                    //Daily items reports tab start
                                    if (auth()->user()->can('daily_items_report.view')) {
                                        $sub->url(
                                            action('ReportController@getDaliyItemsReport'),
                                            __('report.daily_items_report'),
                                            ['icon' => 'fa fas fa-percent', 'active' => request()->segment(2) == 'daily-items-report']
                                        );
                                    }
                                    //Daily items reports tab end
                                },

                                ['icon' => 'fa fas fa-users']
                            )->order(80);
                        }

                        if (
                            auth()->user()->hasRole('Admin#' . auth()->user()->business_id)
                                || auth()->user()->hasRole('Administration#' . auth()->user()->business_id)
                                || auth()->user()->hasRole('Cashier - Level 2 (Advanced)#' . auth()->user()->business_id)
                                || auth()->user()->hasRole('Accounts#' . auth()->user()->business_id) ) {

                            $menu->dropdown(
                            __(' MSA  Reports'),

                                function ($sub) {

                                    // if (auth()->user()->hasRole('Admin#' . auth()->user()->business_id)
                                    //     || auth()->user()->hasRole('Administration#' . auth()->user()->business_id)
                                    //     || auth()->user()->hasRole('Cashier - Level 2 (Advanced)#' . auth()->user()->business_id)
                                    //     || auth()->user()->hasRole('Accounts#' . auth()->user()->business_id) ) {

                                        $sub->url(
                                            action('ReportController@getjuulSellReport'),
                                            __('Juul Sell Report'),
                                                ['icon' => 'fa fas fa-arrow-circle-up', 'active' => request()->segment(2) == 'Juul-sell-report']
                                        );

                                        $sub->url(
                                            action('ReportController@getNonjuulSellReport'),
                                            __('NON Juul MSA Report'),
                                                ['icon' => 'fa fas fa-arrow-circle-up', 'active' => request()->segment(2) == 'Non-Juul-Msa-report']
                                        );

                                    // }
                                },



                                ['icon' => 'fa fas fa-users']
                            )->order(90);
                        }

                        if (auth()->user()->hasRole('Admin#' . auth()->user()->business_id) || auth()->user()->hasRole('Administration#' . auth()->user()->business_id)) {

                            $menu->dropdown(
                            __(' Customer Reports'),

                                function ($sub) {
                                    if (auth()->user()->hasRole('Admin#' . auth()->user()->business_id) || auth()->user()->hasRole('Administration#' . auth()->user()->business_id)) {

                                        if (auth()->user()->can('contacts_report.view')) {
                                            $sub->url(
                                                action('ReportController@getCustomerSuppliers'),
                                                __('report.contacts'),
                                                ['icon' => 'fa fas fa-address-book', 'active' => request()->segment(2) == 'customer-supplier']
                                            );
                                            $sub->url(
                                                action('ReportController@getCustomerGroup'),
                                                __('lang_v1.customer_groups_report'),
                                                ['icon' => 'fa fas fa-users', 'active' => request()->segment(2) == 'customer-group']
                                            );
                                             $sub->url(
                                                action('ReportController@getStaleCustomer'),
                                                __('lang_v1.stale_customer'),
                                                ['icon' => 'fa fas fa-users', 'active' => request()->segment(2) == 'stale-customer']
                                            );
                                        }
                                    }
                                },

                                ['icon' => 'fa fas fa-users']
                            )->order(95);
                        }

                        // deleted reports menu start
                        if (auth()->user()->hasRole('Admin#' . auth()->user()->business_id) || auth()->user()->hasRole('Administration#' . auth()->user()->business_id)){

                            $menu->dropdown(
                            __(' Deleted Reports'),

                                function ($sub) use ($enabled_modules) {
                                    if (auth()->user()->hasRole('Admin#' . auth()->user()->business_id) || auth()->user()->hasRole('Administration#' . auth()->user()->business_id)){

                                            //deleted invoices tab start
                                            $sub->url(
                                                action('ReportController@DeletedInvoicesReport'),
                                                __('report.deleted_invoice'),
                                                ['icon' => 'fa fas fa-percent', 'active' => request()->segment(2) == 'deleted-invoices-report']
                                            );
                                            //deleted invoices tab end

                                            //deleted transactions payments tab start
                                                $sub->url(
                                                    action('ReportController@DeletedTransactionPaymentsReport'),
                                                    __('report.deleted_transaction_payments'),
                                                    ['icon' => 'fa fas fa-percent', 'active' => request()->segment(2) == 'deleted-transaction-payments-report']
                                                );
                                            //deleted transactions payments tab

                                            //deleted credit memo tab start
                                                $sub->url(
                                                    action('ReportController@DeletedCreditmemoReport'),
                                                    __('report.deleted_creditmemo'),
                                                    ['icon' => 'fa fas fa-percent', 'active' => request()->segment(2) == 'deleted-creditmemo-report']
                                                );
                                            //deleted credit memo tab end

                                            //deleted vendor credit memo tab start
                                                $sub->url(
                                                    action('ReportController@DeletedVendorCreditmemoReport'),
                                                    __('report.deleted_vendorcreditmemo'),
                                                    ['icon' => 'fa fas fa-percent', 'active' => request()->segment(2) == 'deleted-vendorcreditmemo-report']
                                                );
                                            //deleted vendor credit memo tab end

                                            //deleted expenses tab start
                                                // $sub->url(
                                                //     action('ReportController@DeletedExpensesReport'),
                                                //     __('report.deleted_expenses'),
                                                //     ['icon' => 'fa fas fa-percent', 'active' => request()->segment(2) == 'deleted-expenses-report']
                                                // );
                                            //deleted expenses tab end

                                            //deleted purchases tab start
                                                $sub->url(
                                                    action('ReportController@DeletedPurchasesReport'),
                                                    __('report.deleted_purchases'),
                                                    ['icon' => 'fa fas fa-percent', 'active' => request()->segment(2) == 'deleted-purchases-report']
                                                );
                                            //deleted purchases tab end

                                            //deleted purchases order tab start
                                                $sub->url(
                                                    action('ReportController@DeletedPurchasesOrderReport'),
                                                    __('report.deleted_purchases_order'),
                                                    ['icon' => 'fa fas fa-percent', 'active' => request()->segment(2) == 'deleted-purchases-order-report']
                                                );
                                            //deleted purchases order tab end

                                            //deleted Stock Adjustments tab start
                                                $sub->url(
                                                    action('ReportController@DeletedStockAdjustmentsReport'),
                                                    __('report.deleted_stock_adjustments'),
                                                    ['icon' => 'fa fas fa-percent', 'active' => request()->segment(2) == 'deleted-stock-adjustments-report']
                                                );
                                            //deleted Stock Adjustments tab end
                                    }
                                },

                                ['icon' => 'fa fas fa-chart-bar']
                            )->order(100);
                        }
                        // deleted reports menu end

                        if(auth()->user()->can('sales_representative.view') && in_array('service_staff', $enabled_modules)){
                            $menu->url(
                                action('ReportController@nhVapeReport'), __('restaurant.nh_vape_report'), [
                                                                                    'icon' => 'fa fas fa-user-secret',
                                                                                    'active' => request()->segment(2) == 'nh-vape-report',
                                                                                ]
                            );
                        }
                        if(auth()->user()->can('sales_representative.view') && in_array('service_staff', $enabled_modules)){
                            $menu->url(
                                action('ReportController@nhVapeTransactionReport'), __('restaurant.nh_vape_transacation_report'), [
                                                                                    'icon' => 'fa fas fa-user-secret',
                                                                                    'active' => request()->segment(2) == 'nh-vape-transaction-report',
                                                                                ]
                            );
                        }
                        if(auth()->user()->can('sales_representative.view') && in_array('service_staff', $enabled_modules)){
                            $menu->url(
                                action('ReportController@ctVapeTransactionReport'), __('restaurant.ct_vape_transacation_report'), [
                                                                                    'icon' => 'fa fas fa-user-secret',
                                                                                    'active' => request()->segment(2) == 'ct-vape-transaction-report',
                                                                                ]
                            );
                        }
                        if(auth()->user()->can('sales_representative.view') && in_array('service_staff', $enabled_modules)){
                            $menu->url(
                                action('ReportController@transactionReport'), __('restaurant.transaction_report'), [
                                                                                    'icon' => 'fa fas fa-user-secret',
                                                                                    'active' => request()->segment(2) == 'ma-vape-report',
                                                                                ]
                            );
                        }
                        if(auth()->user()->can('sales_representative.view') && in_array('service_staff', $enabled_modules)){
                            $menu->url(
                                action('ReportController@paVapeTransactionReport'), __('restaurant.pa_vape_transacation_report'), [
                                                                                    'icon' => 'fa fas fa-user-secret',
                                                                                    'active' => request()->segment(2) == 'pa-vape-transaction-report',
                                                                                ]
                            );
                        }
                        if(auth()->user()->can('sales_representative.view') && in_array('service_staff', $enabled_modules)){
                            $menu->url(
                                action('ReportController@getAllTaxReport'), __('State Wise Tax Report'), [
                                                                                    'icon' => 'fa fas fa-user-secret',
                                                                                    'active' => request()->segment(2) == 'all-tax-report',
                                                                                ]
                            );
                        }

                    },

                    ['icon' => 'fa fas fa-chart-bar']
                )->order(50);
            }


            // //Reports dropdown
            // if (auth()->user()->can('purchase_n_sell_report.view') || auth()->user()->can('contacts_report.view')
            //     || auth()->user()->can('stock_report.view') || auth()->user()->can('tax_report.view')
            //     || auth()->user()->can('trending_product_report.view') || auth()->user()->can('sales_representative.view') || auth()->user()->can('register_report.view')
            //     || auth()->user()->can('expense_report.view')) {
            //     $menu->dropdown(
            //         __('report.reports'),
            //         function ($sub) use ($enabled_modules) {
            //             if (auth()->user()->can('profit_loss_report.view')) {
            //                 $sub->url(
            //                     action('ReportController@getProfitLoss'),
            //                     __('report.profit_loss'),
            //                     ['icon' => 'fa fas fa-file-invoice-dollar', 'active' => request()->segment(2) == 'profit-loss']
            //                 );
            //             }
            //             if (config('constants.show_report_606') == true) {
            //                 $sub->url(
            //                     action('ReportController@purchaseReport'),
            //                     'Report 606 (' . __('lang_v1.purchase') . ')',
            //                     ['icon' => 'fa fas fa-arrow-circle-down', 'active' => request()->segment(2) == 'purchase-report']
            //                 );
            //             }
            //             if (config('constants.show_report_607') == true) {
            //                 $sub->url(
            //                     action('ReportController@saleReport'),
            //                     'Report 607 (' . __('business.sale') . ')',
            //                     ['icon' => 'fa fas fa-arrow-circle-up', 'active' => request()->segment(2) == 'sale-report']
            //                 );
            //             }
            //             if ((in_array('purchases', $enabled_modules) || in_array('add_sale', $enabled_modules) || in_array('pos_sale', $enabled_modules)) && auth()->user()->can('purchase_n_sell_report.view')) {
            //                 $sub->url(
            //                     action('ReportController@getPurchaseSell'),
            //                     __('report.purchase_sell_report'),
            //                     ['icon' => 'fa fas fa-exchange-alt', 'active' => request()->segment(2) == 'purchase-sell']
            //                 );
            //             }

            //             if (auth()->user()->can('tax_report.view')) {
            //                 $sub->url(
            //                     action('ReportController@getTaxReport'),
            //                     __('report.tax_report'),
            //                     ['icon' => 'fa fas fa-percent', 'active' => request()->segment(2) == 'tax-report']
            //                 );
            //             }
            //             if (auth()->user()->can('contacts_report.view')) {
            //                 $sub->url(
            //                     action('ReportController@getCustomerSuppliers'),
            //                     __('report.contacts'),
            //                     ['icon' => 'fa fas fa-address-book', 'active' => request()->segment(2) == 'customer-supplier']
            //                 );
            //                 $sub->url(
            //                     action('ReportController@getCustomerGroup'),
            //                     __('lang_v1.customer_groups_report'),
            //                     ['icon' => 'fa fas fa-users', 'active' => request()->segment(2) == 'customer-group']
            //                 );
            //                  $sub->url(
            //                     action('ReportController@getStaleCustomer'),
            //                     __('lang_v1.stale_customer'),
            //                     ['icon' => 'fa fas fa-users', 'active' => request()->segment(2) == 'stale-customer']
            //                 );
            //                 $sub->url(
            //                     action('ReportController@getSalesAccountRepresentativeReport'),
            //                     __('lang_v1.sales_account_representative'),
            //                     ['icon' => 'fa fas fa-users', 'active' => request()->segment(2) == 'sales-by-account-representative']
            //                 );
            //             }
            //             if (auth()->user()->can('stock_report.view')) {
            //                 $sub->url(
            //                     action('ReportController@getStockReport'),
            //                     __('report.stock_report'),
            //                     ['icon' => 'fa fas fa-hourglass-half', 'active' => request()->segment(2) == 'stock-report']
            //                 );
            //                 if (session('business.enable_product_expiry') == 1) {
            //                     $sub->url(
            //                         action('ReportController@getStockExpiryReport'),
            //                         __('report.stock_expiry_report'),
            //                         ['icon' => 'fa fas fa-calendar-times', 'active' => request()->segment(2) == 'stock-expiry']
            //                     );
            //                 }
            //                 if (session('business.enable_lot_number') == 1) {
            //                     $sub->url(
            //                         action('ReportController@getLotReport'),
            //                         __('lang_v1.lot_report'),
            //                         ['icon' => 'fa fas fa-hourglass-half', 'active' => request()->segment(2) == 'lot-report']
            //                     );
            //                 }

            //                 if (in_array('stock_adjustment', $enabled_modules)) {
            //                     $sub->url(
            //                         action('ReportController@getStockAdjustmentReport'),
            //                         __('report.stock_adjustment_report'),
            //                         ['icon' => 'fa fas fa-sliders-h', 'active' => request()->segment(2) == 'stock-adjustment-report']
            //                     );
            //                 }
            //             }

            //             if (auth()->user()->can('trending_product_report.view')) {
            //                 $sub->url(
            //                     action('ReportController@getTrendingProducts'),
            //                     __('report.trending_products'),
            //                     ['icon' => 'fa fas fa-chart-line', 'active' => request()->segment(2) == 'trending-products']
            //                 );
            //             }

            //             if (auth()->user()->can('purchase_n_sell_report.view')) {
            //                 $sub->url(
            //                     action('ReportController@itemsReport'),
            //                     __('lang_v1.items_report'),
            //                     ['icon' => 'fa fas fa-tasks', 'active' => request()->segment(2) == 'items-report']
            //                 );

            //                 $sub->url(
            //                     action('ReportController@getproductPurchaseReport'),
            //                     __('lang_v1.product_purchase_report'),
            //                     ['icon' => 'fa fas fa-arrow-circle-down', 'active' => request()->segment(2) == 'product-purchase-report']
            //                 );

            //                 $sub->url(
            //                     action('ReportController@getproductSellReport'),
            //                     __('lang_v1.product_sell_report'),
            //                     ['icon' => 'fa fas fa-arrow-circle-up', 'active' => request()->segment(2) == 'product-sell-report']
            //                 );

            //                 $sub->url(
            //                     action('ReportController@getjuulSellReport'),
            //                     __('Juul Sell Report'),
            //                         ['icon' => 'fa fas fa-arrow-circle-up', 'active' => request()->segment(2) == 'Juul-sell-report']
            //                 );

            //                   $sub->url(
            //                     action('ReportController@getNonjuulSellReport'),
            //                     __('NON Juul MSA Report'),
            //                         ['icon' => 'fa fas fa-arrow-circle-up', 'active' => request()->segment(2) == 'Non-Juul-Msa-report']
            //                 );

            //                 $sub->url(
            //                     action('ReportController@purchasePaymentReport'),
            //                     __('lang_v1.purchase_payment_report'),
            //                     ['icon' => 'fa fas fa-search-dollar', 'active' => request()->segment(2) == 'purchase-payment-report']
            //                 );

            //                 $sub->url(
            //                     action('ReportController@sellPaymentReport'),
            //                     __('lang_v1.sell_payment_report'),
            //                     ['icon' => 'fa fas fa-search-dollar', 'active' => request()->segment(2) == 'sell-payment-report']
            //                 );
            //             }
            //             if (in_array('expenses', $enabled_modules) && auth()->user()->can('expense_report.view')) {
            //                 $sub->url(
            //                     action('ReportController@getExpenseReport'),
            //                     __('report.expense_report'),
            //                     ['icon' => 'fa fas fa-search-minus', 'active' => request()->segment(2) == 'expense-report']
            //                 );
            //             }
            //             $sub->url(
            //                     action('ReportController@getBalanceReport'),
            //                     'Balance Report',
            //                     ['icon' => 'fa fas fa-search-minus', 'active' => request()->segment(2) == 'balance-report']
            //                 );
            //             $sub->url(
            //                     action('ReportController@NewBalanceReport'),
            //                     'New Balance Report',
            //                     ['icon' => 'fa fas fa-search-minus', 'active' => request()->segment(2) == 'BalanceReport']
            //                 );
            //             if (auth()->user()->can('register_report.view')) {
            //                 $sub->url(
            //                     action('ReportController@getRegisterReport'),
            //                     __('report.register_report'),
            //                     ['icon' => 'fa fas fa-briefcase', 'active' => request()->segment(2) == 'register-report']
            //                 );
            //             }
            //             if (auth()->user()->can('sales_representative.view')) {
            //                 $sub->url(
            //                     action('ReportController@getSalesRepresentativeReport'),
            //                     __('report.sales_representative'),
            //                     ['icon' => 'fa fas fa-user', 'active' => request()->segment(2) == 'sales-representative-report']
            //                 );
            //             }
            //             if (auth()->user()->can('purchase_n_sell_report.view') && in_array('tables', $enabled_modules)) {
            //                 $sub->url(
            //                     action('ReportController@getTableReport'),
            //                     __('restaurant.table_report'),
            //                     ['icon' => 'fa fas fa-table', 'active' => request()->segment(2) == 'table-report']
            //                 );
            //             }

            //             if (auth()->user()->can('sales_representative.view') && in_array('service_staff', $enabled_modules)) {
            //                 $sub->url(
            //                     action('ReportController@getServiceStaffReport'),
            //                     __('restaurant.service_staff_report'),
            //                     ['icon' => 'fa fas fa-user-secret', 'active' => request()->segment(2) == 'service-staff-report']
            //                 );
            //             }

            //             if(auth()->user()->can('sales_representative.view') && in_array('service_staff', $enabled_modules))
            //         {
            //             $sub->url(
            //                 action('ReportController@productOnhandList'), __('restaurant.onhand_item_report'), [
            //                                                                 'icon' => 'fa fas fa-user-secret',
            //                                                                 'active' => request()->segment(2) == 'on-hand-reports',
            //                                                             ]
            //             );
            //         }
            //         if(auth()->user()->can('sales_representative.view') && in_array('service_staff', $enabled_modules))
            //         {
            //             $sub->url(
            //                 action('ReportController@itemInventory'), __('restaurant.item_inventory_report'), [
            //                                                                     'icon' => 'fa fas fa-user-secret',
            //                                                                     'active' => request()->segment(2) == 'item-inventory',
            //                                                                 ]
            //             );
            //         }
            //         if (auth()->user()->can('sales_tree_report.view')) {
            //             $sub->url(
            //                 action('ReportController@getsaleTreeReport'),
            //                 __('Sales Tree Report'),
            //                 ['icon' => 'fa fas fa-file-invoice-dollar', 'active' => request()->segment(2) == 'sales-tree-report']
            //             );
            //         }
            //         if (auth()->user()->can('weekend_report.view')) {
            //             $sub->url(
            //                 action('ReportController@getWeekendReport'),
            //                 __('End Of Week Report'),
            //                 ['icon' => 'fa fas fa-file-invoice-dollar', 'active' => request()->segment(2) == 'weekend-report']
            //             );
            //         }
            //             if (auth()->user()->can('category_wise_sale_report.view')) {
            //                 $sub->url(
            //                     action('ReportController@getCategorywisesalereport'),
            //                     __('Category Wise Sale Report'),
            //                     ['icon' => 'fa fas fa-file-invoice-dollar', 'active' => request()->segment(2) == 'category-wise-sale-report']
            //                 );
            //             }
            //             if (auth()->user()->can('brand_wise_sale_report.view')) {
            //                 $sub->url(
            //                     action('ReportController@getBrandwisesalereport'),
            //                     __('Brand Wise Sale Report'),
            //                     ['icon' => 'fa fas fa-file-invoice-dollar', 'active' => request()->segment(2) == 'brand-wise-sale-report']
            //                 );
            //             }
            //             if (auth()->user()->can('product_wise_sale_report.view')) {
            //                 $sub->url(
            //                     action('ReportController@getProductwisesalereport'),
            //                     __('Product Wise Sale Report'),
            //                     ['icon' => 'fa fas fa-file-invoice-dollar', 'active' => request()->segment(2) == 'product-wise-sale-report']
            //                 );
            //             }
            //             if (auth()->user()->can('expired_document_and_note_report.view')) {
            //                 $sub->url(
            //                     action('ReportController@getExpiredDocumentAndNoteReport'),
            //                     __('Expired Document & Note Report'),
            //                     ['icon' => 'fa fas fa-address-book', 'active' => request()->segment(2) == 'expired-document-and-note-report']
            //                 );
            //             }
            //         },
            //         ['icon' => 'fa fas fa-chart-bar', 'id' => 'tour_step8']
            //     )->order(55);
            // }

            // smart crm menu
            if ((File::exists(base_path('Modules/SmartCRM')) && File::isDirectory(base_path('Modules/SmartCRM'))) && auth()->user()->can('smartcrm.view')) {
                $menu->dropdown(
                    __('CRM'),
                    function ($sub) {
                         $sub->url(action('\Modules\SmartCRM\Http\Controllers\SmartCRMController@index'),
                            "CRM Dashboard",
                            ['icon' => 'fa fas fa-list', 'active' => request()->segment(1) == 'smart-crm' && request()->segment(2) == null]
                        );

                        $sub->url(
                            route('smartcrm.followup.index'),
                            "Follow Up",
                            ['icon' => 'fa fas fa-list', 'active' => request()->segment(2) == 'follow-up' && request()->segment(3) == null]
                        );
                         $sub->url(action('ReportController@FollowUpgetStaleCustomer'),
                            "Stale Customer Follow Up",
                            ['icon' => 'fa fas fa-list', 'active' => request()->segment(2) == 'followup-stale-customer' && request()->segment(3) == null]
                        );
                        $sub->url(
                            action('ReportController@CustomerAnalytics'),
                            "Customer Analytics",
                            ['icon' => 'fa fas fa-list', 'active' => request()->segment(2) == 'customer-analytics' && request()->segment(3) == null]
                        );
                        $sub->url(
                            route('smartcrm.lead.Leads'),
                            "Leads",
                            ['icon' => 'fa fas fa-list', 'active' => request()->segment(2) == 'leads' && request()->segment(3) == null]
                        );
                    },
                    ['icon' => 'fa fas fa-users']
                )->order(59);
            }

            //Backup menu
            if (auth()->user()->can('backup')) {
                $menu->url(action('BackUpController@index'), __('lang_v1.backup'), ['icon' => 'fa fas fa-hdd', 'active' => request()->segment(1) == 'backup'])->order(60);
            }

            //Modules menu
            if (auth()->user()->can('manage_modules')) {
                $menu->url(action('Install\ModulesController@index'), __('lang_v1.modules'), ['icon' => 'fa fas fa-plug', 'active' => request()->segment(1) == 'manage-modules'])->order(60);
            }

            //Booking menu
            if (in_array('booking', $enabled_modules) && (auth()->user()->can('crud_all_bookings') || auth()->user()->can('crud_own_bookings'))) {
                $menu->url(action('Restaurant\BookingController@index'), __('restaurant.bookings'), ['icon' => 'fas fa fa-calendar-check', 'active' => request()->segment(1) == 'bookings'])->order(65);
            }

            //Kitchen menu
            if (in_array('kitchen', $enabled_modules)) {
                $menu->url(action('Restaurant\KitchenController@index'), __('restaurant.kitchen'), ['icon' => 'fa fas fa-fire', 'active' => request()->segment(1) == 'modules' && request()->segment(2) == 'kitchen'])->order(70);
            }

            //Service Staff menu
             if (in_array('service_staff', $enabled_modules)) {
                 $menu->url(action('Restaurant\OrderController@index'), __('Order Queue'), ['icon' => 'fa fas fa-list-alt', 'active' => request()->segment(1) == 'modules' && request()->segment(2) == 'orders'])->order(75);
             }

            if (auth()->user()->can('delivery.view') || auth()->user()->can('delivery.create')) {
                $menu->url(action('OrderDeliveryController@index'), __('Order Delivery'), ['icon' => 'fa fas fa-list-alt', 'active' => request()->segment(1) == 'order-delivery'])->order(80);
            }

            //Notification template menu
            if (auth()->user()->can('send_notifications')) {
                $menu->url(action('NotificationTemplateController@index'), __('lang_v1.notification_templates'), ['icon' => 'fa fas fa-envelope', 'active' => request()->segment(1) == 'notification-templates'])->order(80);
            }

            //Settings Dropdown
            if (auth()->user()->can('business_settings.access') ||
                auth()->user()->can('barcode_settings.access') ||
                auth()->user()->can('invoice_settings.access') ||
                auth()->user()->can('tax_rate.view') ||
                auth()->user()->can('tax_rate.create') ||
                auth()->user()->can('access_package_subscriptions')) {
                $menu->dropdown(
                    __('business.settings'),
                    function ($sub) use ($enabled_modules) {
                        if (auth()->user()->can('business_settings.access')) {
                            $sub->url(
                                action('BusinessController@getBusinessSettings'),
                                __('business.business_settings'),
                                ['icon' => 'fa fas fa-cogs', 'active' => request()->segment(1) == 'business', 'id' => "tour_step2"]
                            );
                            $sub->url(
                                action('BusinessLocationController@index'),
                                __('business.business_locations'),
                                ['icon' => 'fa fas fa-map-marker', 'active' => request()->segment(1) == 'business-location']
                            );
                        }
                        if (auth()->user()->can('invoice_settings.access')) {
                            $sub->url(
                                action('InvoiceSchemeController@index'),
                                __('invoice.invoice_settings'),
                                ['icon' => 'fa fas fa-file', 'active' => in_array(request()->segment(1), ['invoice-schemes', 'invoice-layouts'])]
                            );
                        }
                        if (auth()->user()->can('barcode_settings.access')) {
                            $sub->url(
                                action('BarcodeController@index'),
                                __('barcode.barcode_settings'),
                                ['icon' => 'fa fas fa-barcode', 'active' => request()->segment(1) == 'barcodes']
                            );
                        }
                        if (auth()->user()->can('access_printers')) {
                            $sub->url(
                                action('PrinterController@index'),
                                __('printer.receipt_printers'),
                                ['icon' => 'fa fas fa-share-alt', 'active' => request()->segment(1) == 'printers']
                            );
                        }

                        if (auth()->user()->can('tax_rate.view') || auth()->user()->can('tax_rate.create')) {
                            $sub->url(
                                action('TaxRateController@index'),
                                __('tax_rate.tax_rates'),
                                ['icon' => 'fa fas fa-bolt', 'active' => request()->segment(1) == 'tax-rates']
                            );
                        }

                        if (in_array('tables', $enabled_modules) && auth()->user()->can('access_tables')) {
                            $sub->url(
                                action('Restaurant\TableController@index'),
                                __('restaurant.tables'),
                                ['icon' => 'fa fas fa-table', 'active' => request()->segment(1) == 'modules' && request()->segment(2) == 'tables']
                            );
                        }

                        if (in_array('modifiers', $enabled_modules) && (auth()->user()->can('product.view') || auth()->user()->can('product.create'))) {
                            $sub->url(
                                action('Restaurant\ModifierSetsController@index'),
                                __('restaurant.modifiers'),
                                ['icon' => 'fa fas fa-pizza-slice', 'active' => request()->segment(1) == 'modules' && request()->segment(2) == 'modifiers']
                            );
                        }

                        if (in_array('types_of_service', $enabled_modules) && auth()->user()->can('access_types_of_service')) {
                            $sub->url(
                                action('TypesOfServiceController@index'),
                                __('lang_v1.types_of_service'),
                                ['icon' => 'fa fas fa-user-circle', 'active' => request()->segment(1) == 'types-of-service']
                            );
                        }
                    },
                    ['icon' => 'fa fas fa-cog', 'id' => 'tour_step3']
                )->order(85);
            }

            // Smart Support Desk Menu Link
            $menu->url(
                route('smart_support.index'),
                __('Smart Support Desk'),
                [
                    'icon' => 'fa fas fa-headset', 
                    'active' => request()->segment(1) == 'smart-support'
                ]
            )->order(82);
        });

        //Add menus from modules
        $moduleUtil = new ModuleUtil;
        $moduleUtil->getModuleData('modifyAdminMenu');

        return $next($request);
    }
}