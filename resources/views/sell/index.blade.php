@extends('layouts.app')
@section('title', __( 'lang_v1.all_sales'))
@section('css')
<style>
    .dataTables_scrollBody{
        min-height: 500px;
    }
</style>
@endsection
@section('content')

<!-- Content Header (Page header) -->
<section class="content-header no-print">
    <h1>@lang( 'sale.sells')
    </h1>
</section>

<!-- Main content -->
<section class="content no-print">
    @component('components.filters', ['title' => __('report.filters')])
        @include('sell.partials.sell_list_filters')
        @if($is_woocommerce)
            <div class="col-md-3">
                <div class="form-group">
                    <div class="checkbox">
                        <label>
                            <br/>
                          {!! Form::checkbox('only_woocommerce_sells', 1, false,
                          [ 'class' => 'input-icheck', 'id' => 'synced_from_woocommerce']); !!} {{ __('lang_v1.synced_from_woocommerce') }}
                        </label>
                    </div>
                </div>
            </div>
        @endif
    @endcomponent
    @component('components.widget', ['class' => 'box-primary', 'title' => __( 'lang_v1.all_sales')])
        @can('sell.create')
            @slot('tool')
                <div class="box-tools">
                    <a class="btn btn-block btn-primary" href="{{action('SellPosController@create')}}">
                    <i class="fa fa-plus"></i> @lang('messages.add')</a>
                </div>
            @endslot
        @endcan
        @if(auth()->user()->can('direct_sell.access') ||  auth()->user()->can('view_own_sell_only'))
        @php
            $custom_labels = json_decode(session('business.custom_labels'), true);
         @endphp
            <table class="table table-bordered table-striped ajax_view" id="sell_table">
                <thead>
                    <tr>
                        <th><input type="checkbox" id="select-all-row" ></th>
                        <th>@lang('messages.action')</th>
                        <th>@lang('messages.date')</th>
                        <th>@lang('sale.invoice_no')</th>
                        <th>@lang('sale.customer_name')</th>
                        <th>Status</th>
                        <th>@lang('lang_v1.contact_no')</th>
                        <th>@lang('Picked By')</th>
                        <th>@lang('Packed By')</th>
                        <th>@lang('sale.location')</th>
                        <th>@lang('lang_v1.payment_method')</th>
                        <th>@lang('sale.total_amount')</th>
                        @can('show_gp')
                            <th>@lang('Total GP')</th>
                        @endcan
                        <th>@lang('Discount Amount')</th>
                        <th>@lang('sale.total_paid')</th>
                        <th>@lang('lang_v1.sell_due')</th>
                        <th>Open Balance</th>
                        <!--<th>@lang('lang_v1.sell_return_due')</th>-->
                        <th>@lang('Order Status')</th>
                        <th>@lang('sale.payment_status')</th>
                        <th>@lang('lang_v1.shipping_status')</th>
                        <th>Shipping Charges</th>
                        <th>@lang('lang_v1.total_items')</th>
                        <th>@lang('lang_v1.types_of_service')</th>
                        <th>{{ $custom_labels['types_of_service']['custom_field_1'] ?? __('lang_v1.service_custom_field_1' )}}</th>
                        <th>@lang('lang_v1.added_by')</th>
                        <th>@lang('sale.sell_note')</th>
                        <th>@lang('sale.staff_note')</th>
                        <th>@lang('sale.shipping_details')</th>
                        <th>@lang('Web Order No')</th>
                        <th>@lang('restaurant.table')</th>
                        <th>@lang('restaurant.service_staff')</th>
                    </tr>
                </thead>
                <tbody></tbody>
                <tfoot>
                    <tr>
                        <td colspan="">
                            <div style="display: flex;">
                                &nbsp;
                                 {!! Form::hidden('selected_rows', null, ['id' => 'selected_rows']); !!}
                                 {!! Form::submit(__('Send SMS'), array('class' => 'btn btn-xs btn-danger', 'id' => 'send-bulk-sms')) !!}
                                <button type="button" class="btn btn-xs btn-primary" id="generate-combined-pay-link" style="margin-left: 10px;">
                                    <i class="fa fa-link"></i> Generate Payment Link
                                </button>
                                <button type="button" class="btn btn-xs btn-info" id="bulk-open-invoice" style="margin-left: 10px; font-weight: bold;">
                                    <i class="fas fa-file-invoice"></i> Bulk Open Invoice
                                </button>
                                <button type="button" class="btn btn-xs btn-success" id="bulk-packing-slip" style="margin-left: 10px; font-weight: bold;">
                                    <i class="fas fa-file-invoice"></i> Bulk Packing slip W price
                                </button>
                                {!! Form::close() !!}

                            </div>
                        </td>
                    </tr>
                </tfoot>
                <tfoot>
                    <tr class="bg-gray font-17 footer-total text-center">
                        <td colspan="8"><strong>@lang('sale.total'):</strong></td>
                        <td class="footer_payment_status_count"></td>
                        <td class="payment_method_count"></td>
                        <td class="footer_sale_total"></td>
                        <td class="footer_gross_profit"></td>
                        <td class="footer_total_paid"></td>
                        <td class="footer_total_remaining"></td>
                        <!--<td class="footer_total_sell_return_due"></td>-->
                        <td></td>
                        <td colspan="2"></td>
                        <td class="service_type_count"></td>
                        <td colspan="7"></td>
                    </tr>
                </tfoot>
            </table>
        @endif
    @endcomponent
</section>
<!-- /.content -->
<div class="modal fade payment_modal pay_due_modal" tabindex="-1" role="dialog" data-backdrop="static"
    aria-labelledby="gridSystemModalLabel">
</div>

<div class="modal fade edit_payment_modal" tabindex="-1" role="dialog" data-backdrop="static"
    aria-labelledby="gridSystemModalLabel">
</div>

<div class="modal fade combined_pay_link_modal" tabindex="-1" role="dialog" data-backdrop="static"
    aria-labelledby="gridSystemModalLabel">
</div>

<!-- Bulk Progress Modal -->
<div class="modal fade" id="bulk-download-modal" tabindex="-1" role="dialog" data-backdrop="static" aria-labelledby="bulkDownloadModalLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content" style="border-radius: 8px;">
            <div class="modal-header">
                <h4 class="modal-title" id="bulkDownloadModalLabel" style="font-weight: bold; color: #333;">Generating Bulk Zip Archive</h4>
            </div>
            <div class="modal-body text-center" style="padding: 30px 20px;">
                <div style="margin-bottom: 20px;">
                    <i class="fas fa-cog fa-spin" style="font-size: 40px; color: #3c8dbc;"></i>
                </div>
                <div class="progress" style="height: 20px; margin-bottom: 20px; border-radius: 10px; box-shadow: inset 0 1px 2px rgba(0,0,0,0.1); background-color: #f5f5f5;">
                    <div id="bulk-download-progress-bar" class="progress-bar progress-bar-striped active progress-bar-animated progress-bar-info" role="progressbar" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100" style="width: 0%; font-weight: bold; line-height: 20px; transition: width 0.2s ease; background-color: #3c8dbc;">
                        0%
                    </div>
                </div>
                <div id="bulk-download-status" style="font-size: 16px; font-weight: bold; color: #555;">Preparing PDF downloads...</div>
                <div id="bulk-download-detail" style="font-size: 13px; color: #888; margin-top: 5px;">Starting process...</div>
            </div>
        </div>
    </div>
</div>

<!-- This will be printed -->
<!-- <section class="invoice print_section" id="receipt_section">
</section> -->

@stop

@section('javascript')
<script type="text/javascript">
$(document).ready( function(){

    $(document).on('click','.send-sms-btn',function(){
        var msg_content = $(this).data('msg-content');
        var contact_no = $(this).data('contact-no');
        $.ajax({
            method: 'post',
            url: "/api-textbelt/send",
            data:{
                msg_content: msg_content,
                contact_no: contact_no,
            },
            dataType: 'json',
            success: function(result) {
                if (result) {
                    if(result.success == true){
                        toastr.success(result.msg);
                    } else {
                        toastr.error(result.msg);
                    }
                }
            },
        });
    });


    $(document).on('click','.send-wa-btn',function(){
        var msg_content = $(this).data('msg-content');
        var contact_no = $(this).data('contact-no');
        $.ajax({
            method: 'post',
            url: "/api-waha",
            data:{
                msg: msg_content,
                number: contact_no,
            },
            dataType: 'json',
            success: function(result) {
                if (result) {
                    if(result.success == 1){
                        toastr.success(result.msg);
                    } else {
                        toastr.error(result.msg);
                    }
                }
            },
        });
    });


    var pageLength = -1;
    var is_loaded = 1;
    window.globally_selected_rows = {};

    function updateSelectAllCheckboxState() {
        var all_checked = true;
        var any_checkbox = false;
        $(".row-select").each(function() {
            any_checkbox = true;
            if (!this.checked) {
                all_checked = false;
            }
        });
        if (any_checkbox) {
            $("#select-all-row").prop('checked', all_checked);
        } else {
            $("#select-all-row").prop('checked', false);
        }
    }
    @php
        $start_date = new DateTime();
    @endphp
    // dateRangeSettings.startDate = '{{ $start_date->modify("-29 day")->format("m-d-Y") }}';//new Date();
    // dateRangeSettings.endDate = '{{ date("m-d-Y") }}';

    dateRangeSettings.startDate = moment().add(-3, 'day').format('MM/DD/YYYY');
    dateRangeSettings.endDate = moment().format('MM/DD/YYYY');

    ranges['Last Three Months'] = [
        moment().add(-3, 'month'),
        moment().add(1, 'day')
    ];

    //Date range as a button
    $('#sell_list_filter_date_range').daterangepicker(
        dateRangeSettings,
        function (start, end) {
            $('#sell_list_filter_date_range').val(start.format(moment_date_format) + ' ~ ' + end.format(moment_date_format));
            if(pageLength == -1 && is_loaded == 1){
                is_loaded = 0;
                pageLength = 25;
                sell_table.page.len( 25 ).draw();
            }
            sell_table.ajax.reload();
        }
    );
    $('#sell_list_filter_date_range').on('cancel.daterangepicker', function(ev, picker) {
        $('#sell_list_filter_date_range').val('');
        if(pageLength == -1 && is_loaded == 1){
            is_loaded = 0;
            pageLength = 25;
            sell_table.page.len( 25 ).draw();
        }
        sell_table.ajax.reload();
    });

    sell_table = $('#sell_table').DataTable({
        processing: true,
        serverSide: true,
        aaSorting: [[3, 'desc']],
        iDisplayLength:pageLength,
        "ajax": {
            "url": "/sells",
            "data": function ( d ) {
                if($('#sell_list_filter_date_range').val()) {
                    var start = $('#sell_list_filter_date_range').data('daterangepicker').startDate.format('YYYY-MM-DD');
                    var end = $('#sell_list_filter_date_range').data('daterangepicker').endDate.format('YYYY-MM-DD');
                    d.start_date = start;
                    d.end_date = end;
                }
                d.is_direct_sale = 1;
                // d.length = pageLength;
                d.location_id = $('#sell_list_filter_location_id').val();
                d.customer_id = $('#sell_list_filter_customer_id').val();
                d.payment_status = $('#sell_list_filter_payment_status').val();
                d.created_by = $('#created_by').val();
                d.sales_cmsn_agnt = $('#sales_cmsn_agnt').val();
                d.tax_rates = $('#tax_rates').val();
                d.service_staffs = $('#service_staffs').val();

                if($('#shipping_status').length) {
                    d.shipping_status = $('#shipping_status').val();
                }

                if($('#orderStatuses').length) {
                    d.order_status = $('#orderStatuses').val();
                }
                @if($is_woocommerce)
                    if($('#synced_from_woocommerce').is(':checked')) {
                        d.only_woocommerce_sells = 1;
                    }
                @endif

                if($('#only_subscriptions').is(':checked')) {
                    d.only_subscriptions = 1;
                }

                if($('#product_category').length) {
                    d.product_category = $('#product_category').val();;
                }

                d = __datatable_ajax_callback(d);
            }
        },
        scrollY:        "75vh",
        scrollX:        true,
        scrollCollapse: true,
        columns: [
            { data: 'bulk_sms',name: 'bulk_sms', orderable: false , searchable:false},
            { data: 'action', name: 'action', orderable: false, "searchable": false},
            { data: 'transaction_date', name: 'transaction_date'  },
            { data: 'invoice_no', name: 'invoice_no'},
            { data: 'name', name: 'contacts.name'},
            { data: 'p_status', name: 'p_status',"searchable": false,visible: false },
            { data: 'mobile', name: 'contacts.mobile',  visible: false},
            { data: 'picked_by', name: 'au.first_name',  visible: false},
            { data: 'packed_by', name: 'pb.first_name',  visible: false},
            { data: 'business_location', name: 'bl.name',  visible: false},
            { data: 'payment_methods', orderable: false, "searchable": false, visible: false},
            { data: 'final_total', name: 'final_total'},
            @can('show_gp')
            {
                data: 'total_gp', name: 'total_gp',  visible: false
            },
            @endcan
            { data: 'discount_amount', name: 'discount_amount',visible: false},
            { data: 'total_paid', name: 'total_paid', "searchable": false},
            { data: 'total_remaining', name: 'total_remaining'},
            // { data: 'return_due', orderable: false, "searchable": false},
            { data: 'balance_due', name: 'balance_due', "searchable": false},

            { data: 'order_status', name: 'order_status', orderable: false, "searchable": false},
            { data: 'payment_status', name: 'payment_status'},
            { data: 'shipping_status', name: 'shipping_status'},
            { data: 'shipping_charges', name: 'shipping_charges', "searchable": false},
            { data: 'total_items', name: 'total_items', "searchable": false, visible:false},
            { data: 'types_of_service_name', name: 'tos.name', @if(empty($is_types_service_enabled)) visible: false @endif},
            { data: 'service_custom_field_1', name: 'service_custom_field_1', @if(empty($is_types_service_enabled)) visible: false @endif},
            { data: 'added_by', name: 'u.first_name'},
            { data: 'additional_notes', name: 'additional_notes'},
            { data: 'staff_note', name: 'staff_note'},
            { data: 'shipping_details', name: 'shipping_details'},
            { data: 'woocommerce_order_id', name: 'woocommerce_order_id'},
            { data: 'table_name', name: 'tables.name', @if(empty($is_tables_enabled)) visible: false @endif },
            { data: 'waiter', name: 'ss.first_name',  visible: false },
        ],
        "fnDrawCallback": function (oSettings) {
            __currency_convert_recursively($('#sell_table'));
        },
        "footerCallback": function ( row, data, start, end, display ) {
            var row_count = sell_table.data().count();
            var footer_gross_total = 0;
            var footer_sale_total = 0;
            var footer_total_paid = 0;
            var footer_total_remaining = 0;
            var footer_total_sell_return_due = 0;
            for (var r in data){
                footer_sale_total += $(data[r].final_total).data('orig-value') ? parseFloat($(data[r].final_total).data('orig-value')) : 0;
                footer_gross_total += $(data[r].total_gp).data('orig-value') ? parseFloat($(data[r].total_gp).data('orig-value')) : 0;
                footer_total_paid += $(data[r].total_paid).data('orig-value') ? parseFloat($(data[r].total_paid).data('orig-value')) : 0;
                footer_total_remaining += $(data[r].total_remaining).data('orig-value') ? parseFloat($(data[r].total_remaining).data('orig-value')) : 0;
                footer_total_sell_return_due += $(data[r].return_due).data('orig-value') ? parseFloat($(data[r].return_due).data('orig-value')) : 0;
            }
            var total_gp = footer_gross_total.toFixed(2);
            var gross_profit_avg = total_gp / row_count;
            var gross_profit = gross_profit_avg.toFixed(2);
            var grossprofit = gross_profit +'%';

            $('.footer_total_sell_return_due').html(__currency_trans_from_en(footer_total_sell_return_due));
            $('.footer_total_remaining').html(__currency_trans_from_en(footer_total_remaining));
            $('.footer_total_paid').html(__currency_trans_from_en(footer_total_paid));
            $('.footer_sale_total').html(__currency_trans_from_en(footer_sale_total));
            @can('show_gp')
                $('.footer_gross_profit').html((grossprofit));
            @endcan

            $('.footer_payment_status_count').html(__count_status(data, 'payment_status'));
            $('.service_type_count').html(__count_status(data, 'types_of_service_name'));
            $('.payment_method_count').html(__count_status(data, 'payment_methods'));
        },
        createdRow: function( row, data, dataIndex ) {
            $( row ).find('td:eq(6)').attr('class', 'clickable_td');
            $(row).find('td:eq(0)').attr('class', 'selectable_td');
        }
    });

    sell_table.on('draw.dt', function () {
        $(".row-select").each(function () {
            var id = $(this).val();
            if (globally_selected_rows[id]) {
                $(this).prop('checked', true);
            } else {
                $(this).prop('checked', false);
            }
        });
        updateSelectAllCheckboxState();
    });

    $(document).on('change', '#sell_list_filter_location_id, #sell_list_filter_customer_id, #sell_list_filter_payment_status, #created_by, #sales_cmsn_agnt, #service_staffs, #shipping_status , #orderStatuses, #tax_rates',  function() {
        if(pageLength == -1 && is_loaded == 1){
            is_loaded = 0;
            pageLength = 25;
            sell_table.page.len( 25 ).draw();
        }
        sell_table.ajax.reload();
    });
    @if($is_woocommerce)
        $('#synced_from_woocommerce').on('ifChanged', function(event){
            if(pageLength == -1 && is_loaded == 1){
                is_loaded = 0;
                pageLength = 25;
                sell_table.page.len( 25 ).draw();
            }
            sell_table.ajax.reload();
        });
    @endif

    $('#only_subscriptions').on('ifChanged', function(event){
        if(pageLength == -1 && is_loaded == 1){
            is_loaded = 0;
            pageLength = 25;
            sell_table.page.len( 25 ).draw();
        }
        sell_table.ajax.reload();
    });
    $('#product_category').on('change', function(event){
        if(pageLength == -1 && is_loaded == 1){
            is_loaded = 0;
            pageLength = 25;
            sell_table.page.len( 25 ).draw();
        }
        sell_table.ajax.reload();
    });



    $(document).on('change ifChanged', '.row-select', function() {
        var id = $(this).val();
        var is_checked = $(this).is(':checked');
        if (is_checked) {
            var tr = $(this).closest('tr');
            var row_data = sell_table.row(tr).data();
            var invoice_no = '';
            var due = 0;
            var mobile = $(this).attr("data-mobile") || '';
            
            if (row_data) {
                var full_html = $('<div>' + row_data.invoice_no + '</div>');
                invoice_no = full_html.contents().filter(function() {
                    return this.nodeType === 3;
                }).text().trim() || row_data.invoice_no;

                var due_val = $(row_data.total_remaining).data('orig-value');
                due = due_val ? parseFloat(due_val) : 0;
            }

            globally_selected_rows[id] = {
                id: id,
                invoice_no: invoice_no,
                mobile: mobile,
                due: due
            };
        } else {
            delete globally_selected_rows[id];
        }
        updateSelectAllCheckboxState();
    });

    $(document).on("click change ifChanged", "#select-all-row", function(){
        var is_checked = $(this).is(':checked');
        $(".row-select").each(function() {
            if ($(this).is(':checked') !== is_checked) {
                $(this).prop('checked', is_checked);
                if (typeof $(this).iCheck === 'function') {
                    $(this).iCheck(is_checked ? 'check' : 'uncheck');
                }
                $(this).trigger('change');
            }
        });
    });



    $(document).on('click', '#send-bulk-sms', function (e) {
        e.preventDefault();
        var selected_rows = [];
        var selected_mobile = [];
        
        Object.keys(globally_selected_rows).forEach(function(key) {
            var item = globally_selected_rows[key];
            selected_rows.push(item.id);
            selected_mobile.push(item.mobile);
        });

        if (selected_rows.length > 0) {
            $('input#selected_rows').val(selected_rows);

            swal({
                title: LANG.sure,
                icon: "warning",
                buttons: true,
                dangerMode: true,
            }).then((confirmed) => {
                if (confirmed) {
                    $.ajax({
                        method: 'post',
                        url: "/notification/get-bulk-notification",
                        data:{
                            selected_rows:selected_rows,
                            mobile_number : selected_mobile,
                            notification_type: 'sms_only',
                            template_for: 'payment_reminder',
                        },
                        success: function(result) {
                            if (result) {
                                if(result.success == true){
                                    toastr.success(result.msg);
                                } else {
                                    toastr.error(result.msg);
                                }
                            }
                        },
                    });
                }
            });
        } else {
            $('input#selected_rows').val('');
            swal('@lang("lang_v1.no_row_selected")');
        }
    });

    // Combined Payment Link Generation Event
    $(document).on('click', '#generate-combined-pay-link', function(e) {
        e.preventDefault();
        var selected_invoices = [];
        var total_due = 0;

        Object.keys(globally_selected_rows).forEach(function(key) {
            var item = globally_selected_rows[key];
            selected_invoices.push({
                id: item.id,
                invoice_no: item.invoice_no,
                due: item.due
            });
            total_due += item.due;
        });

        if (selected_invoices.length > 0) {
                var transaction_ids = selected_invoices.map(function(item) { return item.id; });
                
                // Save database record & retrieve secure checkout URL
                $.ajax({
                    url: '/sells/create-pay-link',
                    method: 'POST',
                    data: {
                        transaction_ids: transaction_ids,
                        expiry_days: 7,
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        if (response.success) {
                            var checkout_url = response.checkout_url;
                            
                            // Fetch and open the pay link generator modal
                            $.ajax({
                                url: '/sells/pay-link-modal',
                                method: 'GET',
                                success: function(modal_html) {
                                    $('.combined_pay_link_modal').html(modal_html).modal('show');
                                    
                                    // Populate modal lists
                                    var list_html = '';
                                    selected_invoices.forEach(function(item) {
                                        list_html += '<tr>' +
                                            '<td><strong>' + item.invoice_no + '</strong></td>' +
                                            '<td class="text-right">$' + item.due.toFixed(2) + '</td>' +
                                        '</tr>';
                                    });
                                    $('#selected-invoices-list').html(list_html);
                                    $('#combined-grand-total').text('$' + total_due.toFixed(2));
                                    
                                    // LocalStorage for payee handles
                                    var saved_cashapp = localStorage.getItem('erp_cashapp_tag') || '';
                                    var saved_venmo = localStorage.getItem('erp_venmo_user') || '';
                                    $('#modal-cashapp-tag').val(saved_cashapp);
                                    $('#modal-venmo-user').val(saved_venmo);
                                    
                                    // Render Initial Live Summary Message with Checkout URL!
                                    updateLiveMessagePreview(selected_invoices, total_due, checkout_url);
                                    
                                    // Setup dynamic refresh handlers
                                    $('#modal-cashapp-tag, #modal-venmo-user, #modal-link-expiry').on('input change', function() {
                                        localStorage.setItem('erp_cashapp_tag', $('#modal-cashapp-tag').val());
                                        localStorage.setItem('erp_venmo_user', $('#modal-venmo-user').val());
                                        updateLiveMessagePreview(selected_invoices, total_due, checkout_url);
                                    });
                                }
                            });
                        } else {
                            toastr.error(response.message || 'Failed to create payment link.');
                        }
                    },
                    error: function(xhr) {
                        var err = xhr.responseJSON ? xhr.responseJSON.message : 'Something went wrong.';
                        toastr.error(err);
                    }
                });
            } else {
                swal('@lang("lang_v1.no_row_selected")');
            }
        });

        // Live text message generation engine
        function updateLiveMessagePreview(invoices, total, checkout_url) {
            var cashapp = $('#modal-cashapp-tag').val().trim();
            var venmo = $('#modal-venmo-user').val().trim();
            
            var invoice_nos = invoices.map(function(item) { return item.invoice_no; }).join(', ');
            
            // Format / Clean handles
            if (cashapp && !cashapp.startsWith('$')) {
                cashapp = '$' + cashapp;
            }
            if (venmo && venmo.startsWith('@')) {
                venmo = venmo.substring(1);
            }
            
            var message = "Dear Customer,\n\n" +
                "Below is the outstanding payment summary for your invoices:\n";
                
            invoices.forEach(function(item) {
                message += "- Invoice #" + item.invoice_no + ": $" + item.due.toFixed(2) + "\n";
            });
            
            message += "-----------------------------------------\n" +
                "👉 Total Due: $" + total.toFixed(2) + "\n\n" +
                "💳 Pay Safely Online (Card, ACH, Apple/Google Pay, PayPal):\n" +
                checkout_url + "\n\n";
                
            if (cashapp || venmo) {
                message += "Or pay directly via P2P apps:\n\n";
            }
            
            if (cashapp) {
                message += "💵 Cash App:\n" +
                    "https://cash.app/" + cashapp + "/" + total.toFixed(2) + "?note=Invoices:" + invoice_nos + "\n\n";
            }
            
            if (venmo) {
                message += "📱 Venmo:\n" +
                    "venmo://paycharge?txn=pay&recipients=" + venmo + "&amount=" + total.toFixed(2) + "&note=Invoices:" + invoice_nos + "\n\n";
            }
            
            message += "⚡ Or pay directly via Zelle (0% processing fees):\n" +
                checkout_url + "?gateway=zelle\n\n";

            message += "Thank you for your business!";
            
            $('#live-message-preview').val(message);
            $('#modal-direct-checkout-url').val(checkout_url);
            $('#modal-zelle-checkout-url').val(checkout_url + "?gateway=zelle");
        }

        // Clip-board helper with fallback mechanisms
        $(document).on('click', '#btn-copy-payment-summary', function() {
            var text = $('#live-message-preview').val();
            if (navigator.clipboard) {
                navigator.clipboard.writeText(text).then(function() {
                    $('#copy-success-alert').fadeIn(200).delay(2000).fadeOut(200);
                }, function() {
                    fallbackCopyText(text);
                });
            } else {
                fallbackCopyText(text);
            }
        });

        $(document).on('click', '#btn-copy-only-url', function() {
            var text = $('#modal-direct-checkout-url').val();
            if (navigator.clipboard) {
                navigator.clipboard.writeText(text).then(function() {
                    $('#copy-success-alert').fadeIn(200).delay(2000).fadeOut(200);
                }, function() {
                    fallbackCopyText(text);
                });
            } else {
                fallbackCopyText(text);
            }
        });

        $(document).on('click', '#btn-copy-zelle-url', function() {
            var text = $('#modal-zelle-checkout-url').val();
            if (navigator.clipboard) {
                navigator.clipboard.writeText(text).then(function() {
                    $('#copy-success-alert').fadeIn(200).delay(2000).fadeOut(200);
                }, function() {
                    fallbackCopyText(text);
                });
            } else {
                fallbackCopyText(text);
            }
        });

        function fallbackCopyText(text) {
            var copy_textarea = document.createElement("textarea");
            copy_textarea.value = text;
            document.body.appendChild(copy_textarea);
            copy_textarea.select();
            document.execCommand("copy");
            document.body.removeChild(copy_textarea);
            $('#copy-success-alert').fadeIn(200).delay(2000).fadeOut(200);
        }
});



//action droupdown open
$(document).click(function (event) {
    //hide all our dropdowns
    $('.dropdown-menu[data-parent]').hide();
    $('.dataTables_scrollBody').css('overflow', "auto");


});
$('.dataTables_scrollBody').css('overflow', "auto");

$(document).on('click', '.table-striped [data-toggle="dropdown"]', function () {
    // if the button is inside a modal
    if ($('body').hasClass('modal-open')) {
        throw new Error("This solution is not working inside a striped table inside a modal, you need to find out a way to calculate the modal Z-index and add it to the element")
        return true;
    }

    $buttonGroup = $(this).parent();
    if (!$buttonGroup.attr('data-attachedUl')) {
        var ts = +new Date;
        $ul = $(this).siblings('ul');
        $ul.attr('data-parent', ts);
        $buttonGroup.attr('data-attachedUl', ts);
        $(window).resize(function () {
            $ul.css('display', 'none').data('top');
        });
    } else {
        $ul = $('[data-parent=' + $buttonGroup.attr('data-attachedUl') + ']');
    }
    if (!$buttonGroup.hasClass('open')) {
        $ul.css('display', 'none');
        return;
    }
    dropDownFixPosition($(this).parent(), $ul);
    function dropDownFixPosition(button, dropdown) {
        var dropDownTop = button.offset().top + button.outerHeight();
        dropdown.css('top', dropDownTop + "px");
        dropdown.css('left', button.offset().left + "px");
        dropdown.css('position', "absolute");
        $('.dataTables_scrollBody').css('overflow', "hidden");

        dropdown.css('width', dropdown.width());
        dropdown.css('heigt', dropdown.height());
        dropdown.css('display', 'block');
        dropdown.appendTo('body');
    }
});
//action droupdown open
// (function () {
//     var dropdownMenu;
//     $(window).on('show.bs.dropdown', function (e) {
//     dropdownMenu = $('div .btn-group').find('.dropdown-menu');
//     $('body').append(dropdownMenu.detach());

//     var eOffset = $(e.target).offset();

//     dropdownMenu.css({
//         'display': 'block',
//             'top': eOffset.top + $(e.target).outerHeight(),
//             'left': eOffset.left
//       });
//     });

//     $(window).on('hide.bs.dropdown', function (e) {
//         $(e.target).append(dropdownMenu.detach());
//         dropdownMenu.hide();
//     });
// })();
</script>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js" integrity="sha512-GsLlZN/3F2ErC5ifS5QtgpiJtWd43JWSuIgh7mbzZ8zBps+dvLusV+eNQATqgA/HdeKFVgA5v3S/cIrLF7QnIg==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>

<script type="text/javascript">
$(document).ready(function() {
    $(document).on('click', '#bulk-open-invoice, #bulk-packing-slip', function (e) {
        e.preventDefault();
        var type = $(this).attr('id') === 'bulk-open-invoice' ? 'invoice' : 'packingslip';
        var selected_items = [];

        Object.keys(globally_selected_rows).forEach(function(key) {
            var item = globally_selected_rows[key];
            var invoice_no = item.invoice_no.replace(/[\/\\:\*\?\"<>\|]/g, '_');
            selected_items.push({
                id: item.id,
                invoice_no: invoice_no
            });
        });

        if (selected_items.length === 0) {
            swal('Please select at least one row.');
            return;
        }

        generateBulkZip(selected_items, type);
    });

    async function generateBulkZip(items, type) {
        $('#bulk-download-modal').modal('show');
        $('#bulk-download-progress-bar').css('width', '0%').text('0%');
        $('#bulk-download-status').text('Preparing process...');
        $('#bulk-download-detail').text('0 of ' + items.length + ' files processed');

        var zip = new JSZip();
        var iframe = document.getElementById('bulk-pdf-iframe');
        if (!iframe) {
            iframe = document.createElement('iframe');
            iframe.id = 'bulk-pdf-iframe';
            iframe.style.position = 'absolute';
            iframe.style.left = '-9999px';
            iframe.style.top = '0';
            iframe.style.width = '1024px';
            iframe.style.height = '768px';
            document.body.appendChild(iframe);
        }

        try {
            for (var i = 0; i < items.length; i++) {
                var item = items[i];
                var percent = Math.round((i / items.length) * 100);
                $('#bulk-download-progress-bar').css('width', percent + '%').text(percent + '%');
                $('#bulk-download-status').text('Generating PDF ' + (i + 1) + ' of ' + items.length);
                $('#bulk-download-detail').text('Processing ' + (type === 'invoice' ? 'Invoice' : 'Packing Slip') + ' #' + item.invoice_no);

                var url = '';
                if (type === 'invoice') {
                    url = '/v2/invoice-manager/print/' + item.id;
                } else {
                    url = '/sells/pos/packing_slip_blank/' + item.id;
                }

                await new Promise(function (resolve, reject) {
                    iframe.onload = function () { resolve(); };
                    iframe.onerror = function () { reject(new Error('Failed to load ' + url)); };
                    iframe.src = url;
                });

                // Wait 600ms for browser rendering, styles, and images to stabilize
                await new Promise(function (resolve) { setTimeout(resolve, 600); });

                var iframeDoc = iframe.contentDocument || iframe.contentWindow.document;
                var element = iframeDoc.getElementById('invoice_content');
                if (!element) {
                    console.error('Content element not found inside iframe for id ' + item.id);
                    continue;
                }

                // Inject html2pdf inside iframe context if not already loaded there
                if (!iframe.contentWindow.html2pdf) {
                    await new Promise(function (resolveScript, rejectScript) {
                        var script = iframeDoc.createElement('script');
                        script.src = "https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js";
                        script.onload = function () { resolveScript(); };
                        script.onerror = function () { rejectScript(new Error('Failed to load html2pdf inside iframe')); };
                        iframeDoc.head.appendChild(script);
                    });
                }

                var filename = (type === 'invoice' ? 'Invoice-' : 'PackingSlip-') + item.invoice_no + '.pdf';

                var opt = {
                    margin:       0.2,
                    filename:     filename,
                    pagebreak:    { mode: ['css', 'legacy'], avoid: 'tr' },
                    image:        { type: 'png' },
                    html2canvas:  { scale: 3, useCORS: true, letterRendering: true },
                    jsPDF:        { unit: 'in', format: 'letter', orientation: 'portrait' }
                };

                // Run html2pdf within the iframe context
                var pdfBlob = await iframe.contentWindow.html2pdf().from(element).set(opt).output('blob');
                zip.file(filename, pdfBlob);
            }

            $('#bulk-download-progress-bar').css('width', '100%').text('100%');
            $('#bulk-download-status').text('Creating Zip archive...');
            $('#bulk-download-detail').text('Packaging all generated PDFs, please wait...');

            var zipBlob = await zip.generateAsync({type: 'blob'});
            var zipName = (type === 'invoice' ? 'Bulk_Invoices_' : 'Bulk_PackingSlips_') + moment().format('YYYYMMDD_HHmmss') + '.zip';

            var link = document.createElement('a');
            link.href = URL.createObjectURL(zipBlob);
            link.download = zipName;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);

            $('#bulk-download-status').text('Success!');
            $('#bulk-download-detail').text('Zip archive downloaded successfully.');
            setTimeout(function () {
                $('#bulk-download-modal').modal('hide');
            }, 1500);

        } catch (err) {
            console.error(err);
            $('#bulk-download-status').text('Error Occurred');
            $('#bulk-download-detail').text(err.message || 'Failed to generate bulk downloads.');
            var closeBtn = $('<button type="button" class="btn btn-default" data-dismiss="modal" style="margin-top: 15px;">Close</button>');
            $('#bulk-download-modal .modal-body').append(closeBtn);
        }
    }
});
</script>
<script src="{{ asset('js/payment.js?v=' . $asset_v) }}"></script>
@endsection