--- resources/views/sale_pos/create.blade.php (原始)
@extends('layouts.app')

@section('title', __('sale.pos_sale'))

@section('content')
        <link href="https://cdn.jsdelivr.net/gh/gitbrent/bootstrap4-toggle@3.6.1/css/bootstrap4-toggle.min.css" rel="stylesheet">

        <section style="margin-top: 20px !important;" class="content no-print">
        <input type="hidden" id="amount_rounding_method" value="{{$pos_settings['amount_rounding_method'] ?? ''}}">
        <input type="hidden" name="invoice_no" id="invoice_no" value="{{ @$invoice_no }}">
        @if(!empty($pos_settings['allow_overselling']))
                <input type="hidden" id="is_overselling_allowed">
        @endif
        @if(session('business.enable_rp') == 1)
        <input type="hidden" id="reward_point_enabled">
    @endif
    @php
                $is_discount_enabled = $pos_settings['disable_discount'] != 1 ? true : false;
                $is_rp_enabled = session('business.enable_rp') == 1 ? true : false;
        @endphp
        {!! Form::open(['url' => action('SellPosController@store'), 'method' => 'post', 'id' => 'add_pos_sell_form' ]) !!}

        <!-- Offline POS Status Dashboard -->
        <div class="row mb-2">
                <div class="col-md-12">
                        <div class="box box-solid mb-0" style="background-color: #f8f9fa; border-left: 5px solid #007bff;">
                                <div class="box-body p-2 d-flex justify-content-between align-items-center">
                                        <div>
                                                <span id="offline-status-badge" class="badge badge-success"><i class="fa fa-wifi"></i> Online</span>
                                                <span class="ml-3">Pending Sync: <strong id="pending-sync-count" class="text-danger">0</strong></span>
                                                <span class="ml-3">Last Sync: <strong id="last-sync-time" class="text-info">Never</strong></span>
                                        </div>
                                        <div style="width: 30%;">
                                                <div class="progress" style="height: 10px; margin-bottom: 0;">
                                                        <div id="sync-progress-bar" class="progress-bar progress-bar-striped progress-bar-animated bg-success" role="progressbar" style="width: 100%;"></div>
                                                </div>
                                        </div>
                                        <div>
                                                <button type="button" class="btn btn-sm btn-primary" onclick="window.SyncManager.startSync();"><i class="fa fa-refresh"></i> Manual Sync</button>
                                        </div>
                                </div>
                                <div id="sync-error-log" class="text-danger px-2 text-sm"></div>
<<<<<<< HEAD
                    <div id="offline-invoice-drafts" class="px-2 pb-1 text-sm">
                        <button type="button" class="btn btn-xs btn-info" onclick="OfflinePOS.loadDraftInvoices()">
                            <i class="fa fa-file-o"></i> Load Draft Invoices (<span id="draft-count">0</span>)
                        </button>
                    </div>
=======
>>>>>>> a5214414d25fa25747f4ad30814baca88519d5f2
                        </div>
                </div>
        </div>

        <div class="row mb-12">
                <div class="col-md-12">
                        <div class="row">
                                <div class="@if(empty($pos_settings['hide_product_suggestion'])) col-md-10 @else col-md-10 col-md-offset-1 @endif no-padding pr-12">
                                        <div class="box">
                                                <div class="box-body pb-0">
                                                        {!! Form::hidden('location_id', $default_location->id ?? null , ['id' => 'location_id', 'data-receipt_printer_type' => !empty($default_location->receipt_printer_type) ? $default_location->receipt_printer_type : 'browser', 'data-default_payment_accounts' => $default_location->default_payment_accounts ?? '']); !!}
                                                        <!-- sub_type -->
                                                        {!! Form::hidden('sub_type', isset($sub_type) ? $sub_type : null) !!}
                                                        <input type="hidden" id="item_addition_method" value="{{$business_details->item_addition_method}}">
                                                                @include('sale_pos.partials.pos_form', ['sell_details' => $sell_details])

                                                                @include('sale_pos.partials.pos_tax')

                                                                @include('sale_pos.partials.pos_form_totals')

                                                                @include('sale_pos.partials.payment_modal')

                                                                @if(empty($pos_settings['disable_suspend']))
                                                                        @include('sale_pos.partials.suspend_note_modal')
                                                                @endif

                                                                @if(empty($pos_settings['disable_recurring_invoice']))
                                                                        @include('sale_pos.partials.recurring_invoice_modal')
                                                                @endif
                                                </div>
                                        </div>
                                </div>

                                @if(empty($pos_settings['hide_product_suggestion']) && !isMobile())
                                <div class="col-md-2 no-padding">
                                        @include('sale_pos.partials.pos_sidebar')
                                </div>
                                @endif
                        </div>
                </div>
        </div>
        @include('sale_pos.partials.pos_form_actions')
        {!! Form::close() !!}
</section>

<!-- This will be printed -->
<section class="invoice print_section" id="receipt_section">
</section>

@if(empty($pos_settings['hide_product_suggestion']) && isMobile())
        @include('sale_pos.partials.mobile_product_suggestions')
@endif
<!-- /.content -->

<div class="modal fade register_details_modal" tabindex="-1" role="dialog"
        aria-labelledby="gridSystemModalLabel">
</div>
<div class="modal fade close_register_modal" tabindex="-1" role="dialog"
        aria-labelledby="gridSystemModalLabel">
</div>
<!-- quick product modal -->
<div class="modal fade quick_add_product_modal" tabindex="-1" role="dialog" aria-labelledby="modalTitle"></div>
<div class="modal fade payment_modal" tabindex="-1" role="dialog"
    aria-labelledby="gridSystemModalLabel">
</div>
@include('sale_pos.partials.configure_search_modal')

@include('sale_pos.partials.recent_transactions_modal')

@include('sale_pos.partials.weighing_scale_modal')

{{--@stop--}}
@section('css')
        <!-- include module css -->
    @if(!empty($pos_module_data))
        @foreach($pos_module_data as $key => $value)
            @if(!empty($value['module_css_path']))
                @includeIf($value['module_css_path'])
            @endif
        @endforeach
    @endif
        <style>
                .toggle.btn{
                        min-width: 5.7rem;
                        min-height: 3.50rem;
                }
                .toggle-group{
                        width: 190%;
                }
        </style>
@stop
@section('javascript')
        <script src="https://cdn.jsdelivr.net/npm/dexie@3.2.3/dist/dexie.min.js"></script>
        <script src="{{ asset('js/offline-db.js?v=' . $asset_v) }}"></script>
        <script src="{{ asset('js/sync-manager.js?v=' . $asset_v) }}"></script>
<<<<<<< HEAD
        <script src="{{ asset('js/offline-pos.js?v=' . $asset_v) }}"></script>
=======
>>>>>>> a5214414d25fa25747f4ad30814baca88519d5f2
        <script src="{{ asset('js/printer-manager.js?v=' . $asset_v) }}"></script>
        <script src="{{ asset('js/barcode-manager.js?v=' . $asset_v) }}"></script>
        <script src="{{ asset('js/pos.js?rev='.date('YmdHi').'&v=' . $asset_v) }}"></script>
        <script src="{{ asset('js/printer.js?v=' . $asset_v) }}"></script>
        <script src="{{ asset('js/product.js?v=' . $asset_v) }}"></script>
        <script src="{{ asset('js/opening_stock.js?v=' . $asset_v) }}"></script>
        <script src="https://cdn.jsdelivr.net/gh/gitbrent/bootstrap4-toggle@3.6.1/js/bootstrap4-toggle.min.js"></script>
        <script>
                // Register Service Worker for PWA & Background Sync
                if ('serviceWorker' in navigator) {
                        window.addEventListener('load', () => {
                                navigator.serviceWorker.register('/service-worker.js').then(reg => {
                                        console.log('Service Worker registered successfully.', reg);
                                        if (navigator.onLine && window.caches) {
                                                caches.open('pos-offline-cache-v4').then(cache => {
                                                        cache.put('/pos/create', new Response('<!DOCTYPE html>\n' + document.documentElement.outerHTML, {
                                                                headers: { 'Content-Type': 'text/html; charset=utf-8' }
                                                        }));
                                                });
                                        }
                                }).catch(err => {
                                        console.warn('Service Worker registration failed:', err);
                                });
                        });
                }

                // Intercept POS Form Submission when Offline
                $(document).ready(function() {
                        const form = $('#add_pos_sell_form');
<<<<<<< HEAD

                        // Enhanced offline invoice data extraction
                        function extractInvoiceData(formData) {
                                const invoiceData = {
                                        products: [],
                                        payment: [],
                                        location_id: $('#select_location_id').val(),
                                        contact_id: $('#customer_id').val(),
                                        status: 'final',
                                        transaction_date: new Date().toISOString()
                                };

                                formData.forEach(item => {
                                        if (item.name && item.value) {
                                                invoiceData[item.name] = item.value;
                                        }
                                });

                                // Extract pos table items with complete details
                                let posItems = [];
                                $('table#pos_table tbody tr').each(function() {
                                        const row = $(this);
                                        const productId = row.find('input.pos_product_id').val() || row.find('input.product_id').val();
                                        const variationId = row.find('input.pos_variation_id').val() || row.find('input.row_variation_id').val();
                                        const quantity = parseFloat(row.find('input.pos_quantity').val()) || 0;
                                        const unitPrice = parseFloat(row.find('input.pos_unit_price').val()) || 0;
                                        const name = row.find('span.product_name').text() || row.find('.product_name').text();
                                        const taxAmount = parseFloat(row.find('input.pos_line_tax_amount').val()) || 0;
                                        const discountAmount = parseFloat(row.find('input.pos_line_discount').val()) || 0;
                                        const lineTotal = parseFloat(row.find('input.pos_line_total').val()) || 0;

                                        if (productId && variationId) {
                                                posItems.push({
                                                        product_id: productId,
                                                        variation_id: variationId,
                                                        quantity: quantity,
                                                        unit_price: unitPrice,
                                                        product_name: name,
                                                        tax_amount: taxAmount,
                                                        discount_amount: discountAmount,
                                                        line_total: lineTotal
                                                });
                                        }
                                });

                                invoiceData.products = posItems;
                                invoiceData.final_total = parseFloat($('input#final_total_input').val()) ||
                                                                                  parseFloat($('input#total_after_tax').val()) || 0;

                                // Extract payment information
                                $('table#payment-table-table tbody tr').each(function() {
                                        const row = $(this);
                                        const amount = parseFloat(row.find('input[name*="amount"]').val()) || 0;
                                        const method = row.find('select[name*="method"]').val() || 'cash';
                                        const note = row.find('textarea[name*="note"]').val() || '';

                                        if (amount > 0) {
                                                invoiceData.payment.push({
                                                        amount: amount,
                                                        method: method,
                                                        note: note,
                                                        transaction_date: new Date().toISOString()
                                                });
                                        }
                                });

                                return invoiceData;
                        }

=======
>>>>>>> a5214414d25fa25747f4ad30814baca88519d5f2
                        form.on('submit', async function(e) {
                                if (!navigator.onLine) {
                                        e.preventDefault();

                                        const formData = form.serializeArray();
<<<<<<< HEAD
                                        const invoiceData = extractInvoiceData(formData);

                                        // Validate minimum required data
                                        if (!invoiceData.products || invoiceData.products.length === 0) {
                                                toastr.error('No products in cart!');
                                                return false;
                                        }

                                        if (invoiceData.final_total <= 0) {
                                                toastr.error('Invalid total amount!');
                                                return false;
                                        }

                                        try {
                                                const offlineId = await window.OfflineDBManager.saveOfflineInvoice(invoiceData);
                                                toastr.success('Offline invoice saved! Will sync when online.');

                                                // Get business info from cache if available
                                                const businessInfo = await OfflineDBManager.getSetting('business');
                                                const displayBusiness = businessInfo ? {
                                                        name: businessInfo.business_name || 'Store',
                                                        address: businessInfo.address || ''
                                                } : {
                                                        name: 'Offline Store',
                                                        address: ''
                                                };

                                                // Print receipt locally
                                                const receiptHTML = window.PrinterManager.generateInvoiceHTML(invoiceData, displayBusiness);
                                                window.PrinterManager.printReceipt(receiptHTML);

                                                // Reset POS form
                                                if (window.reset_pos_form) {
                                                        window.reset_pos_form();
                                                } else {
                                                        form[0].reset();
                                                        $('table#pos_table tbody').empty();
                                                        pos_total_row();
                                                }

                                                window.SyncManager.updateUI();

                                                // Trigger background sync when back online
                                                if ('serviceWorker' in navigator && 'sync' in window.registration) {
                                                        navigator.serviceWorker.ready.then(registration => {
                                                                registration.sync.register('sync-offline-invoices');
                                                        });
                                                }

                                                return false;
                                        } catch (error) {
                                                console.error('[Offline Submit Error]:', error);
                                                toastr.error('Failed to save offline invoice: ' + error.message);
                                                return false;
                                        }
=======
                                        const invoiceData = {
                                                products: [],
                                                payment: []
                                        };

                                        formData.forEach(item => {
                                                invoiceData[item.name] = item.value;
                                        });

                                        // Extract pos table items
                                        let posItems = [];
                                        $('table#pos_table tbody tr').each(function() {
                                                const row = $(this);
                                                const productId = row.find('input.pos_product_id').val();
                                                const variationId = row.find('input.pos_variation_id').val();
                                                const quantity = row.find('input.pos_quantity').val();
                                                const unitPrice = row.find('input.pos_unit_price').val();
                                                const name = row.find('span.product_name').text();

                                                if (productId) {
                                                        posItems.push({
                                                                product_id: productId,
                                                                variation_id: variationId,
                                                                quantity: quantity,
                                                                unit_price: unitPrice,
                                                                product_name: name
                                                        });
                                                }
                                        });

                                        invoiceData.products = posItems;
                                        invoiceData.final_total = parseFloat($('input#final_total_input').val() || invoiceData.final_total || 0);

                                        const offlineId = await window.OfflineDBManager.saveOfflineInvoice(invoiceData);
                                        toastr.success('Offline invoice saved successfully! It will automatically sync when online.');

                                        // Print receipt locally
                                        const receiptHTML = window.PrinterManager.generateInvoiceHTML(invoiceData, {
                                                name: 'Offline POS Store',
                                                address: 'Local Branch'
                                        });
                                        window.PrinterManager.printReceipt(receiptHTML);

                                        // Reset POS form
                                        if (window.reset_pos_form) {
                                                window.reset_pos_form();
                                        } else {
                                                form[0].reset();
                                                $('table#pos_table tbody').empty();
                                        }

                                        window.SyncManager.updateUI();
                                        return false;
>>>>>>> a5214414d25fa25747f4ad30814baca88519d5f2
                                }
                        });
                });

                function addToDataTableOne(id, variation_id = null, purchase_line_id = null, weighing_scale_barcode = null, quantity = 1)
                {
                    var customer_id = $("#customer_id").val();

                                $.ajax({
                                        method: 'POST',
                                        url: '/products/check_catgeory',
                                        data: {
                                                customer_id: customer_id ,
                                                id:id,
                                        },
                                        dataType: 'json',
                                        success: function(result) {
                                                if(result.success == false){
                                                        toastr.error(result.message);
                                                }else{
                                                        pos_product_row(id, purchase_line_id);
                                                        if(!$('div').hasClass('toast-error'))
                                                {
                                                                $('div#'+id).closest("tr").css({'background-color': '#808080' , 'color' : 'white'});
                                                                $('div#'+id).children('a.product-link').css({'color' : 'white'});
                                                        }
                                                }
                                        },
        });
//                      pos_product_row(id, purchase_line_id);
                        //$("#open-datatable-one").hide();
                }
                $(document).on('click', function(e) {
                        if ($(e.target).closest("#open-datatable-one").length === 0) {
                                $("#open-datatable_wrapper").hide();
                                $("#open-datatable-one").hide();
                        }
                });
                $(document).on('keydown', function(e, ui) {
                   if (e.keyCode === $.ui.keyCode.ESCAPE) {
                                $("#open-datatable_wrapper").hide();
                                $("#open-datatable-one").hide();
                                $('input#search_product_pos_one').val('');
                   }
                });
        $(function(){
                var focusedRow = null;
                $('#open-datatable').on('keydown', function(ev){
                        //console.log(ev.keyCode);
                        if(focusedRow == null) {
                                focusedRow = $('tr:nth-child(1)', '#open-datatable').next();
                                $('tr:nth-child(1)', '#open-datatable').next().find('.product-link').focus().select();
                        } else if(ev.keyCode === 38) {
                                //focusedRow.toggleClass('focused');
                                focusedRow.prev().find('.product-link').focus().select();
                                focusedRow = focusedRow.prev('tr');
                        } else if(ev.keyCode === 40) {
                                focusedRow.next().find('.product-link').focus().select();
                                //focusedRow.toggleClass('focused');
                                focusedRow = focusedRow.next();
                        }
                        focusedRow.toggleClass('focused');
                });
                //$('#open-datatable').focus();
                    $('#search_product').focus();
        });

        </script>
        @include('sale_pos.partials.keyboard_shortcuts')

        <!-- Call restaurant module if defined -->
    @if(in_array('tables' ,$enabled_modules) || in_array('modifiers' ,$enabled_modules) || in_array('service_staff' ,$enabled_modules))
        <script src="{{ asset('js/restaurant.js?v=' . $asset_v) }}"></script>
    @endif
    <!-- include module js -->
    @if(!empty($pos_module_data))
            @foreach($pos_module_data as $key => $value)
            @if(!empty($value['module_js_path']))
                @includeIf($value['module_js_path'], ['view_data' => $value['view_data']])
            @endif
            @endforeach
        @endif
@endsection

@php
    $api_key = env('GOOGLE_MAP_API_KEY');
@endphp
@if(!empty($api_key))
@section('css')
    @include('contact.partials.google_map_styles')
@endsection
@endif

@section('javascript')
    @if(!empty($api_key))
        <script>
            // This example adds a search box to a map, using the Google Place Autocomplete
            // feature. People can enter geographical searches. The search box will return a
            // pick list containing a mix of places and predicted search terms.

            // This example requires the Places library. Include the libraries=places
            // parameter when you first load the API. For example:
            // <script src="https://maps.googleapis.com/maps/api/js?key=YOUR_API_KEY&libraries=places">

            function initAutocomplete() {
                var map = new google.maps.Map(document.getElementById('map'), {
                    center: {lat: -33.8688, lng: 151.2195},
                    zoom: 10,
                    mapTypeId: 'roadmap'
                });

                if (navigator.geolocation) {
                    navigator.geolocation.getCurrentPosition(function (position) {
                        initialLocation = new google.maps.LatLng(position.coords.latitude, position.coords.longitude);
                        map.setCenter(initialLocation);
                    });
                }


                // Create the search box and link it to the UI element.
                var input = document.getElementById('shipping_address');
                var searchBox = new google.maps.places.SearchBox(input);
                map.controls[google.maps.ControlPosition.TOP_LEFT].push(input);

                // Bias the SearchBox results towards current map's viewport.
                map.addListener('bounds_changed', function () {
                    searchBox.setBounds(map.getBounds());
                });

                var markers = [];
                // Listen for the event fired when the user selects a prediction and retrieve
                // more details for that place.
                searchBox.addListener('places_changed', function () {
                    var places = searchBox.getPlaces();

                    if (places.length == 0) {
                        return;
                    }

                    // Clear out the old markers.
                    markers.forEach(function (marker) {
                        marker.setMap(null);
                    });
                    markers = [];

                    // For each place, get the icon, name and location.
                    var bounds = new google.maps.LatLngBounds();
                    places.forEach(function (place) {
                        if (!place.geometry) {
                            console.log("Returned place contains no geometry");
                            return;
                        }
                        var icon = {
                            url: place.icon,
                            size: new google.maps.Size(71, 71),
                            origin: new google.maps.Point(0, 0),
                            anchor: new google.maps.Point(17, 34),
                            scaledSize: new google.maps.Size(25, 25)
                        };

                        // Create a marker for each place.
                        markers.push(new google.maps.Marker({
                            map: map,
                            icon: icon,
                            title: place.name,
                            position: place.geometry.location
                        }));

                        //set position field value
                        var lat_long = [place.geometry.location.lat(), place.geometry.location.lng()]
                        $('#position').val(lat_long);

                        if (place.geometry.viewport) {
                            // Only geocodes have viewport.
                            bounds.union(place.geometry.viewport);
                        } else {
                            bounds.extend(place.geometry.location);
                        }
                    });
                    map.fitBounds(bounds);
                });
            }

        </script>
        <script src="https://maps.googleapis.com/maps/api/js?key={{$api_key}}&libraries=places"
                async defer></script>
        </script>
    @endif

    <script type="text/javascript">
        $(document).ready(function() {
            $("#select-all-rows").click(function () {
                $(".checkBoxClass").prop('checked', this.checked);
            });
            $(document).on('shown.bs.modal', '.contact_modal', function (e) {
                if (typeof initAutocomplete === 'function') {
                    initAutocomplete();
                }
            });

            // Offline POS Enhancements
            const OfflinePOS = {
                init() {
                    console.log("OfflinePOS: Initializing...");
                    this.reinitUI();
                    this.patchAutocomplete();
                    this.patchAjax();
                    this.patchAddToDataTableOne();
                },

                reinitUI() {
                    if (!navigator.onLine) {
                        if ($.fn.select2) {
                            $('.select2').each(function() {
                                if (!$(this).data('select2')) {
                                    $(this).select2({ width: '100%' });
                                }
                            });
                        }
                    }
                },

                patchAutocomplete() {
                    const self = this;
                    const selectors = ['#search_product', '#search_product_pos_one'];

                    selectors.forEach(selector => {
                        const el = $(selector);
                        if (el.length && el.data('ui-autocomplete')) {
                            const originalSource = el.autocomplete('option', 'source');
                            el.autocomplete('option', 'source', function(request, response) {
                                if (!navigator.onLine) {
                                    console.log("OfflinePOS: Searching for " + request.term);
                                    window.OfflineDBManager.searchProducts(request.term).then(products => {
                                        console.log("OfflinePOS: Found " + products.length + " products");
                                        const formatted = products.map(p => ({
                                            label: p.name + ' (' + (p.sku || p.sub_sku) + ')',
                                            value: p.name,
                                            id: p.product_id,
                                            variation_id: p.variation_id,
                                            product_id: p.product_id,
                                            qty_available: p.qty_available,
                                            enable_stock: p.enable_stock,
                                            selling_price: p.selling_price
                                        }));
                                        response(formatted);
                                    });
                                } else {
                                    if (typeof originalSource === 'function') {
                                        originalSource.call(this, request, response);
                                    } else {
                                        $.getJSON(originalSource, { term: request.term }, response);
                                    }
                                }
                            });
                        }
                    });
                },

                patchAjax() {
                    const self = this;
                    const originalAjax = $.ajax;
                    $.ajax = function(arg1, arg2) {
                        let options = typeof arg1 === 'object' ? arg1 : arg2 || {};
                        let url = typeof arg1 === 'string' ? arg1 : options.url || '';

                        if (!navigator.onLine) {
                            // Intercept get_product_row
                            if (url.includes('/sells/pos/get_product_row/')) {
                                console.log("OfflinePOS: Intercepted get_product_row - " + url);
                                const parts = url.split('/');
                                // Pattern: /sells/pos/get_product_row/{variation_id}/{location_id}
                                const variation_id = parts[parts.length - 2];

                                self.generateOfflineProductRow(variation_id, options.data || {}).then(result => {
                                    if (options.success) options.success(result);
                                });
                                return { abort: function() {} };
                            }

                            // Intercept DataTables listone search
                            if (url.includes('/products/listone')) {
                                const termMatch = url.match(/term=([^&]*)/);
                                const term = termMatch ? decodeURIComponent(termMatch[1]) : '';
                                window.OfflineDBManager.searchProducts(term).then(products => {
                                    const dtData = products.map(p => ({
                                        qty_available: `<div id="${p.product_id}">${p.qty_available}</div>`,
                                        name: `<a href="#" class="product-link" onclick="addToDataTableOne(${p.variation_id}, ${p.variation_id})">${p.name}</a>`,
                                        item_code: p.item_code || p.sku,
                                        default_sell_price: p.selling_price
                                    }));
                                    if (options.success) options.success({ data: dtData });
                                });
                                return { abort: function() {} };
                            }

                            // Intercept check_catgeory (DataTables validation)
                            if (url.includes('/products/check_catgeory')) {
                                if (options.success) options.success({ success: true });
                                return { abort: function() {} };
                            }
                        }
                        return originalAjax.apply($, arguments);
                    };
                },

                patchAddToDataTableOne() {
                    // Make sure addToDataTableOne uses variation_id as first param if offline
                    const original = window.addToDataTableOne;
                    window.addToDataTableOne = function(id, variation_id) {
                        if (!navigator.onLine) {
                            console.log("OfflinePOS: addToDataTableOne called for " + (variation_id || id));
                            if (typeof pos_product_row === 'function') {
                                pos_product_row(variation_id || id);
                            }
                        } else if (original) {
                            original.apply(this, arguments);
                        }
                    };
                },

                async generateOfflineProductRow(variation_id, data) {
                    try {
                        const product = await window.OfflineDBManager.db.products.where('variation_id').equals(parseInt(variation_id)).first();
                        if (!product) {
                            toastr.error("Offline Error: Product not found in cache!");
                            return { success: false, message: 'Product not found offline' };
                        }

                        const rowCount = data.product_row || $('#pos_table tbody tr.product_row').length;
                        const unitPrice = product.selling_price || 0;

                        const html = `
                        <tr class="product_row pos-last-tr" data-row_index="${rowCount}">
                            <td>
                                <img src="${product.product_image ? '/uploads/'+product.product_image : '/img/default.png'}" width="60" height="60">
                                <input type="hidden" name="product_id[]" class="productID" value="${product.product_id}">
                            </td>
                            <td class="a">
                                <span class="product-name">${product.name}<br/>${product.sub_sku} ${product.brand || ''}</span>
                                <input type="hidden" class="enable_sr_no" value="${product.enable_stock}">
                                <input type="hidden" class="product_type" name="products[${rowCount}][product_type]" value="${product.type}">
                                <input type="hidden" class="row_discount_amount" name="products[${rowCount}][discount_amount]" value="0">
                                <input type="hidden" class="row_discount_type" name="products[${rowCount}][discount_type]" value="fixed">
                                <select class="tax_id hide" name="products[${rowCount}][tax_id]">
                                    <option value="" data-rate="0" selected>None</option>
                                </select>
                                <input type="hidden" class="item_tax" name="products[${rowCount}][item_tax]" value="0">
                            </td>
                            <td class="text-center">
                                <input type="text" name="products[${rowCount}][unit_price]" class="form-control pos_unit_price pos_unit_price_val input_number" value="${unitPrice}">
                                <input type="hidden" name="products[${rowCount}][pre_loaded_unit_price]" value="${unitPrice}">
                            </td>
                            <td>
                                <input type="hidden" name="products[${rowCount}][product_id]" class="form-control product_id" value="${product.product_id}">
                                <input type="hidden" value="${product.variation_id}" name="products[${rowCount}][variation_id]" class="row_variation_id">
                                <input type="hidden" value="${product.enable_stock}" name="products[${rowCount}][enable_stock]">
                                <input type="text" class="form-control pos_quantity input_number mousetrap" value="1" name="products[${rowCount}][quantity]">
                            </td>
                            <td class="text-center">${product.qty_available} [${product.unit}]</td>
                            <td class="text-center">0</td>
                            <td class="text-center">0</td>
                            <td class="text-center">
                                <input type="hidden" class="form-control pos_line_total" value="${unitPrice}">
                                <span class="display_currency pos_line_total_text">${unitPrice}</span>
                            </td>
                            <td class="text-center">0</td>
                            <td class="text-center">0</td>
                            <td class="text-center">${product.updated_at || ''}</td>
                            <td class="text-center">${product.catName || ''}</td>
                            <td class="text-center">${product.subCatName || ''}</td>
                            <td class="text-center">
                                <i class="fa fa-times text-danger pos_remove_row cursor-pointer" aria-hidden="true"></i>
                            </td>
                        </tr>`;

                        toastr.success("Offline: Product added!");
                        return {
                            success: true,
                            html_content: html,
                            enable_sr_no: product.enable_stock == 1 ? '1' : '0'
                        };
                    } catch (e) {
                        console.error("OfflinePOS Error:", e);
                        toastr.error("Offline Error: " + e.message);
                        return { success: false, message: e.message };
                    }
                }
            };

            setTimeout(() => {
                OfflinePOS.init();
            }, 2000);
        });
    </script>
@endsection

+++ resources/views/sale_pos/create.blade.php (修改后)
@extends('layouts.app')

@section('title', __('sale.pos_sale'))

@section('content')
        <link href="https://cdn.jsdelivr.net/gh/gitbrent/bootstrap4-toggle@3.6.1/css/bootstrap4-toggle.min.css" rel="stylesheet">

        <section style="margin-top: 20px !important;" class="content no-print">
        <input type="hidden" id="amount_rounding_method" value="{{$pos_settings['amount_rounding_method'] ?? ''}}">
        <input type="hidden" name="invoice_no" id="invoice_no" value="{{ @$invoice_no }}">
        @if(!empty($pos_settings['allow_overselling']))
                <input type="hidden" id="is_overselling_allowed">
        @endif
        @if(session('business.enable_rp') == 1)
        <input type="hidden" id="reward_point_enabled">
    @endif
    @php
                $is_discount_enabled = $pos_settings['disable_discount'] != 1 ? true : false;
                $is_rp_enabled = session('business.enable_rp') == 1 ? true : false;
        @endphp
        {!! Form::open(['url' => action('SellPosController@store'), 'method' => 'post', 'id' => 'add_pos_sell_form' ]) !!}

        <!-- Offline POS Status Dashboard -->
        <div class="row mb-2">
                <div class="col-md-12">
                        <div class="box box-solid mb-0" style="background-color: #f8f9fa; border-left: 5px solid #007bff;">
                                <div class="box-body p-2 d-flex justify-content-between align-items-center">
                                        <div>
                                                <span id="offline-status-badge" class="badge badge-success"><i class="fa fa-wifi"></i> Online</span>
                                                <span class="ml-3">Pending Sync: <strong id="pending-sync-count" class="text-danger">0</strong></span>
                                                <span class="ml-3">Last Sync: <strong id="last-sync-time" class="text-info">Never</strong></span>
                                        </div>
                                        <div style="width: 30%;">
                                                <div class="progress" style="height: 10px; margin-bottom: 0;">
                                                        <div id="sync-progress-bar" class="progress-bar progress-bar-striped progress-bar-animated bg-success" role="progressbar" style="width: 100%;"></div>
                                                </div>
                                        </div>
                                        <div>
                                                <button type="button" class="btn btn-sm btn-primary" onclick="window.SyncManager.startSync();"><i class="fa fa-refresh"></i> Manual Sync</button>
                                        </div>
                                </div>
                                <div id="sync-error-log" class="text-danger px-2 text-sm"></div>
                    <div id="offline-invoice-drafts" class="px-2 pb-1 text-sm">
                        <button type="button" class="btn btn-xs btn-info" onclick="OfflinePOS.loadDraftInvoices()">
                            <i class="fa fa-file-o"></i> Load Draft Invoices (<span id="draft-count">0</span>)
                        </button>
                    </div>
                        </div>
                </div>
        </div>

        <div class="row mb-12">
                <div class="col-md-12">
                        <div class="row">
                                <div class="@if(empty($pos_settings['hide_product_suggestion'])) col-md-10 @else col-md-10 col-md-offset-1 @endif no-padding pr-12">
                                        <div class="box">
                                                <div class="box-body pb-0">
                                                        {!! Form::hidden('location_id', $default_location->id ?? null , ['id' => 'location_id', 'data-receipt_printer_type' => !empty($default_location->receipt_printer_type) ? $default_location->receipt_printer_type : 'browser', 'data-default_payment_accounts' => $default_location->default_payment_accounts ?? '']); !!}
                                                        <!-- sub_type -->
                                                        {!! Form::hidden('sub_type', isset($sub_type) ? $sub_type : null) !!}
                                                        <input type="hidden" id="item_addition_method" value="{{$business_details->item_addition_method}}">
                                                                @include('sale_pos.partials.pos_form', ['sell_details' => $sell_details])

                                                                @include('sale_pos.partials.pos_tax')

                                                                @include('sale_pos.partials.pos_form_totals')

                                                                @include('sale_pos.partials.payment_modal')

                                                                @if(empty($pos_settings['disable_suspend']))
                                                                        @include('sale_pos.partials.suspend_note_modal')
                                                                @endif

                                                                @if(empty($pos_settings['disable_recurring_invoice']))
                                                                        @include('sale_pos.partials.recurring_invoice_modal')
                                                                @endif
                                                </div>
                                        </div>
                                </div>

                                @if(empty($pos_settings['hide_product_suggestion']) && !isMobile())
                                <div class="col-md-2 no-padding">
                                        @include('sale_pos.partials.pos_sidebar')
                                </div>
                                @endif
                        </div>
                </div>
        </div>
        @include('sale_pos.partials.pos_form_actions')
        {!! Form::close() !!}
</section>

<!-- This will be printed -->
<section class="invoice print_section" id="receipt_section">
</section>

@if(empty($pos_settings['hide_product_suggestion']) && isMobile())
        @include('sale_pos.partials.mobile_product_suggestions')
@endif
<!-- /.content -->

<div class="modal fade register_details_modal" tabindex="-1" role="dialog"
        aria-labelledby="gridSystemModalLabel">
</div>
<div class="modal fade close_register_modal" tabindex="-1" role="dialog"
        aria-labelledby="gridSystemModalLabel">
</div>
<!-- quick product modal -->
<div class="modal fade quick_add_product_modal" tabindex="-1" role="dialog" aria-labelledby="modalTitle"></div>
<div class="modal fade payment_modal" tabindex="-1" role="dialog"
    aria-labelledby="gridSystemModalLabel">
</div>
@include('sale_pos.partials.configure_search_modal')

@include('sale_pos.partials.recent_transactions_modal')

@include('sale_pos.partials.weighing_scale_modal')

{{--@stop--}}
@section('css')
        <!-- include module css -->
    @if(!empty($pos_module_data))
        @foreach($pos_module_data as $key => $value)
            @if(!empty($value['module_css_path']))
                @includeIf($value['module_css_path'])
            @endif
        @endforeach
    @endif
        <style>
                .toggle.btn{
                        min-width: 5.7rem;
                        min-height: 3.50rem;
                }
                .toggle-group{
                        width: 190%;
                }
        </style>
@stop
@section('javascript')
        <script src="https://cdn.jsdelivr.net/npm/dexie@3.2.3/dist/dexie.min.js"></script>
        <script src="{{ asset('js/offline-db.js?v=' . $asset_v) }}"></script>
        <script src="{{ asset('js/sync-manager.js?v=' . $asset_v) }}"></script>
        <script src="{{ asset('js/offline-pos.js?v=' . $asset_v) }}"></script>
        <script src="{{ asset('js/printer-manager.js?v=' . $asset_v) }}"></script>
        <script src="{{ asset('js/barcode-manager.js?v=' . $asset_v) }}"></script>
        <script src="{{ asset('js/pos.js?rev='.date('YmdHi').'&v=' . $asset_v) }}"></script>
        <script src="{{ asset('js/printer.js?v=' . $asset_v) }}"></script>
        <script src="{{ asset('js/product.js?v=' . $asset_v) }}"></script>
        <script src="{{ asset('js/opening_stock.js?v=' . $asset_v) }}"></script>
        <script src="https://cdn.jsdelivr.net/gh/gitbrent/bootstrap4-toggle@3.6.1/js/bootstrap4-toggle.min.js"></script>
        <script>
                // Register Service Worker for PWA & Background Sync
                if ('serviceWorker' in navigator) {
                        window.addEventListener('load', () => {
                                navigator.serviceWorker.register('/service-worker.js').then(reg => {
                                        console.log('Service Worker registered successfully.', reg);
                                        if (navigator.onLine && window.caches) {
                                                caches.open('pos-offline-cache-v4').then(cache => {
                                                        cache.put('/pos/create', new Response('<!DOCTYPE html>\n' + document.documentElement.outerHTML, {
                                                                headers: { 'Content-Type': 'text/html; charset=utf-8' }
                                                        }));
                                                });
                                        }
                                }).catch(err => {
                                        console.warn('Service Worker registration failed:', err);
                                });
                        });
                }

                // Intercept POS Form Submission when Offline
                $(document).ready(function() {
                        const form = $('#add_pos_sell_form');

                        // Enhanced offline invoice data extraction
                        function extractInvoiceData(formData) {
                                const invoiceData = {
                                        products: [],
                                        payment: [],
                                        location_id: $('#select_location_id').val(),
                                        contact_id: $('#customer_id').val(),
                                        status: 'final',
                                        transaction_date: new Date().toISOString()
                                };

                                formData.forEach(item => {
                                        if (item.name && item.value) {
                                                invoiceData[item.name] = item.value;
                                        }
                                });

                                // Extract pos table items with complete details
                                let posItems = [];
                                $('table#pos_table tbody tr').each(function() {
                                        const row = $(this);
                                        const productId = row.find('input.pos_product_id').val() || row.find('input.product_id').val();
                                        const variationId = row.find('input.pos_variation_id').val() || row.find('input.row_variation_id').val();
                                        const quantity = parseFloat(row.find('input.pos_quantity').val()) || 0;
                                        const unitPrice = parseFloat(row.find('input.pos_unit_price').val()) || 0;
                                        const name = row.find('span.product_name').text() || row.find('.product_name').text();
                                        const taxAmount = parseFloat(row.find('input.pos_line_tax_amount').val()) || 0;
                                        const discountAmount = parseFloat(row.find('input.pos_line_discount').val()) || 0;
                                        const lineTotal = parseFloat(row.find('input.pos_line_total').val()) || 0;

                                        if (productId && variationId) {
                                                posItems.push({
                                                        product_id: productId,
                                                        variation_id: variationId,
                                                        quantity: quantity,
                                                        unit_price: unitPrice,
                                                        product_name: name,
                                                        tax_amount: taxAmount,
                                                        discount_amount: discountAmount,
                                                        line_total: lineTotal
                                                });
                                        }
                                });

                                invoiceData.products = posItems;
                                invoiceData.final_total = parseFloat($('input#final_total_input').val()) ||
                                                                                  parseFloat($('input#total_after_tax').val()) || 0;

                                // Extract payment information
                                $('table#payment-table-table tbody tr').each(function() {
                                        const row = $(this);
                                        const amount = parseFloat(row.find('input[name*="amount"]').val()) || 0;
                                        const method = row.find('select[name*="method"]').val() || 'cash';
                                        const note = row.find('textarea[name*="note"]').val() || '';

                                        if (amount > 0) {
                                                invoiceData.payment.push({
                                                        amount: amount,
                                                        method: method,
                                                        note: note,
                                                        transaction_date: new Date().toISOString()
                                                });
                                        }
                                });

                                return invoiceData;
<<<<<<< HEAD
                        }

                        form.on('submit', async function(e) {
                                if (!navigator.onLine) {
                                        e.preventDefault();

                                        const formData = form.serializeArray();
                                        const invoiceData = extractInvoiceData(formData);

                                        // Validate minimum required data
                                        if (!invoiceData.products || invoiceData.products.length === 0) {
                                                toastr.error('No products in cart!');
                                                return false;
                                        }

                                        if (invoiceData.final_total <= 0) {
                                                toastr.error('Invalid total amount!');
                                                return false;
                                        }

                                        try {
                                                const offlineId = await window.OfflineDBManager.saveOfflineInvoice(invoiceData);
                                                toastr.success('Offline invoice saved! Will sync when online.');

                                                // Get business info from cache if available
                                                const businessInfo = await OfflineDBManager.getSetting('business');
                                                const displayBusiness = businessInfo ? {
                                                        name: businessInfo.business_name || 'Store',
                                                        address: businessInfo.address || ''
                                                } : {
                                                        name: 'Offline Store',
                                                        address: ''
                                                };

                                                // Print receipt locally
                                                const receiptHTML = window.PrinterManager.generateInvoiceHTML(invoiceData, displayBusiness);
                                                window.PrinterManager.printReceipt(receiptHTML);

                                                // Reset POS form
                                                if (window.reset_pos_form) {
                                                        window.reset_pos_form();
                                                } else {
                                                        form[0].reset();
                                                        $('table#pos_table tbody').empty();
                                                        pos_total_row();
                                                }

                                                window.SyncManager.updateUI();

                                                // Trigger background sync when back online
                                                if ('serviceWorker' in navigator && 'sync' in window.registration) {
                                                        navigator.serviceWorker.ready.then(registration => {
                                                                registration.sync.register('sync-offline-invoices');
                                                        });
                                                }

                                                return false;
                                        } catch (error) {
                                                console.error('[Offline Submit Error]:', error);
                                                toastr.error('Failed to save offline invoice: ' + error.message);
                                                return false;
                                        }
                                }
                        });
                });

                function addToDataTableOne(id, variation_id = null, purchase_line_id = null, weighing_scale_barcode = null, quantity = 1)
                {
                    // Offline mode check
                    if (!navigator.onLine) {
                        console.log('[OfflinePOS] Adding product in offline mode:', variation_id || id);

                        // Validate stock offline
                        if (window.OfflineDBManager) {
                            window.OfflineDBManager.getProduct(variation_id || id).then(product => {
                                if (!product) {
                                    toastr.error('Product not found in cache');
                                    return;
                                }

                                // Check stock
                                if (product.enable_stock == 1 && product.qty_available <= 0) {
                                    const isOversellingAllowed = $('input#is_overselling_allowed').length > 0;
                                    if (!isOversellingAllowed || product.qty_available >= 0) {
                                        toastr.error('Out of stock! Available: ' + (product.qty_available || 0));
                                        return;
                                    }
                                }

                                // Add to cart directly
                                pos_product_row(variation_id || id, purchase_line_id);

                                // Highlight the row
                                if(!$('div').hasClass('toast-error')) {
                                    $('div#'+(variation_id || id)).closest("tr").css({'background-color': '#808080' , 'color' : 'white'});
                                    $('div#'+(variation_id || id)).children('a.product-link').css({'color' : 'white'});
                                }
                            }).catch(err => {
                                console.error('[OfflinePOS] Error getting product:', err);
                                toastr.error('Failed to add product');
                            });
                        } else {
                            // Fallback if OfflineDBManager not available
                            pos_product_row(variation_id || id, purchase_line_id);
                        }
                        return;
                    }

                    // Online mode - original behavior
                    var customer_id = $("#customer_id").val();

                                $.ajax({
                                        method: 'POST',
                                        url: '/products/check_catgeory',
                                        data: {
                                                customer_id: customer_id ,
                                                id:id,
                                        },
                                        dataType: 'json',
                                        success: function(result) {
                                                if(result.success == false){
                                                        toastr.error(result.message);
                                                }else{
                                                        pos_product_row(id, purchase_line_id);
                                                        if(!$('div').hasClass('toast-error'))
                                                {
                                                                $('div#'+id).closest("tr").css({'background-color': '#808080' , 'color' : 'white'});
                                                                $('div#'+id).children('a.product-link').css({'color' : 'white'});
                                                        }
                                                }
                                        },
        });
//                      pos_product_row(id, purchase_line_id);
                        //$("#open-datatable-one").hide();
                }
                $(document).on('click', function(e) {
                        if ($(e.target).closest("#open-datatable-one").length === 0) {
                                $("#open-datatable_wrapper").hide();
                                $("#open-datatable-one").hide();
                        }
                });
                $(document).on('keydown', function(e, ui) {
                   if (e.keyCode === $.ui.keyCode.ESCAPE) {
                                $("#open-datatable_wrapper").hide();
                                $("#open-datatable-one").hide();
                                $('input#search_product_pos_one').val('');
                   }
                });
        $(function(){
                var focusedRow = null;
                $('#open-datatable').on('keydown', function(ev){
                        //console.log(ev.keyCode);
                        if(focusedRow == null) {
                                focusedRow = $('tr:nth-child(1)', '#open-datatable').next();
                                $('tr:nth-child(1)', '#open-datatable').next().find('.product-link').focus().select();
                        } else if(ev.keyCode === 38) {
                                //focusedRow.toggleClass('focused');
                                focusedRow.prev().find('.product-link').focus().select();
                                focusedRow = focusedRow.prev('tr');
                        } else if(ev.keyCode === 40) {
                                focusedRow.next().find('.product-link').focus().select();
                                //focusedRow.toggleClass('focused');
                                focusedRow = focusedRow.next();
                        }
                        focusedRow.toggleClass('focused');
                });
                //$('#open-datatable').focus();
                    $('#search_product').focus();
        });

=======
                        }

                        form.on('submit', async function(e) {
                                if (!navigator.onLine) {
                                        e.preventDefault();

                                        const formData = form.serializeArray();
                                        const invoiceData = extractInvoiceData(formData);

                                        // Validate minimum required data
                                        if (!invoiceData.products || invoiceData.products.length === 0) {
                                                toastr.error('No products in cart!');
                                                return false;
                                        }

                                        if (invoiceData.final_total <= 0) {
                                                toastr.error('Invalid total amount!');
                                                return false;
                                        }

                                        try {
                                                const offlineId = await window.OfflineDBManager.saveOfflineInvoice(invoiceData);
                                                toastr.success('Offline invoice saved! Will sync when online.');

                                                // Get business info from cache if available
                                                const businessInfo = await OfflineDBManager.getSetting('business');
                                                const displayBusiness = businessInfo ? {
                                                        name: businessInfo.business_name || 'Store',
                                                        address: businessInfo.address || ''
                                                } : {
                                                        name: 'Offline Store',
                                                        address: ''
                                                };

                                                // Print receipt locally
                                                const receiptHTML = window.PrinterManager.generateInvoiceHTML(invoiceData, displayBusiness);
                                                window.PrinterManager.printReceipt(receiptHTML);

                                                // Reset POS form
                                                if (window.reset_pos_form) {
                                                        window.reset_pos_form();
                                                } else {
                                                        form[0].reset();
                                                        $('table#pos_table tbody').empty();
                                                        pos_total_row();
                                                }

                                                window.SyncManager.updateUI();

                                                // Trigger background sync when back online
                                                if ('serviceWorker' in navigator && 'sync' in window.registration) {
                                                        navigator.serviceWorker.ready.then(registration => {
                                                                registration.sync.register('sync-offline-invoices');
                                                        });
                                                }

                                                return false;
                                        } catch (error) {
                                                console.error('[Offline Submit Error]:', error);
                                                toastr.error('Failed to save offline invoice: ' + error.message);
                                                return false;
                                        }
                                }
                        });
                });

                function addToDataTableOne(id, variation_id = null, purchase_line_id = null, weighing_scale_barcode = null, quantity = 1)
                {
                    var customer_id = $("#customer_id").val();

                                $.ajax({
                                        method: 'POST',
                                        url: '/products/check_catgeory',
                                        data: {
                                                customer_id: customer_id ,
                                                id:id,
                                        },
                                        dataType: 'json',
                                        success: function(result) {
                                                if(result.success == false){
                                                        toastr.error(result.message);
                                                }else{
                                                        pos_product_row(id, purchase_line_id);
                                                        if(!$('div').hasClass('toast-error'))
                                                {
                                                                $('div#'+id).closest("tr").css({'background-color': '#808080' , 'color' : 'white'});
                                                                $('div#'+id).children('a.product-link').css({'color' : 'white'});
                                                        }
                                                }
                                        },
        });
//                      pos_product_row(id, purchase_line_id);
                        //$("#open-datatable-one").hide();
                }
                $(document).on('click', function(e) {
                        if ($(e.target).closest("#open-datatable-one").length === 0) {
                                $("#open-datatable_wrapper").hide();
                                $("#open-datatable-one").hide();
                        }
                });
                $(document).on('keydown', function(e, ui) {
                   if (e.keyCode === $.ui.keyCode.ESCAPE) {
                                $("#open-datatable_wrapper").hide();
                                $("#open-datatable-one").hide();
                                $('input#search_product_pos_one').val('');
                   }
                });
        $(function(){
                var focusedRow = null;
                $('#open-datatable').on('keydown', function(ev){
                        //console.log(ev.keyCode);
                        if(focusedRow == null) {
                                focusedRow = $('tr:nth-child(1)', '#open-datatable').next();
                                $('tr:nth-child(1)', '#open-datatable').next().find('.product-link').focus().select();
                        } else if(ev.keyCode === 38) {
                                //focusedRow.toggleClass('focused');
                                focusedRow.prev().find('.product-link').focus().select();
                                focusedRow = focusedRow.prev('tr');
                        } else if(ev.keyCode === 40) {
                                focusedRow.next().find('.product-link').focus().select();
                                //focusedRow.toggleClass('focused');
                                focusedRow = focusedRow.next();
                        }
                        focusedRow.toggleClass('focused');
                });
                //$('#open-datatable').focus();
                    $('#search_product').focus();
        });

>>>>>>> a5214414d25fa25747f4ad30814baca88519d5f2
        </script>
        @include('sale_pos.partials.keyboard_shortcuts')

        <!-- Call restaurant module if defined -->
    @if(in_array('tables' ,$enabled_modules) || in_array('modifiers' ,$enabled_modules) || in_array('service_staff' ,$enabled_modules))
        <script src="{{ asset('js/restaurant.js?v=' . $asset_v) }}"></script>
    @endif
    <!-- include module js -->
    @if(!empty($pos_module_data))
            @foreach($pos_module_data as $key => $value)
            @if(!empty($value['module_js_path']))
                @includeIf($value['module_js_path'], ['view_data' => $value['view_data']])
            @endif
            @endforeach
        @endif
@endsection

@php
    $api_key = env('GOOGLE_MAP_API_KEY');
@endphp
@if(!empty($api_key))
@section('css')
    @include('contact.partials.google_map_styles')
@endsection
@endif

@section('javascript')
    @if(!empty($api_key))
        <script>
            // This example adds a search box to a map, using the Google Place Autocomplete
            // feature. People can enter geographical searches. The search box will return a
            // pick list containing a mix of places and predicted search terms.

            // This example requires the Places library. Include the libraries=places
            // parameter when you first load the API. For example:
            // <script src="https://maps.googleapis.com/maps/api/js?key=YOUR_API_KEY&libraries=places">

            function initAutocomplete() {
                var map = new google.maps.Map(document.getElementById('map'), {
                    center: {lat: -33.8688, lng: 151.2195},
                    zoom: 10,
                    mapTypeId: 'roadmap'
                });

                if (navigator.geolocation) {
                    navigator.geolocation.getCurrentPosition(function (position) {
                        initialLocation = new google.maps.LatLng(position.coords.latitude, position.coords.longitude);
                        map.setCenter(initialLocation);
                    });
                }


                // Create the search box and link it to the UI element.
                var input = document.getElementById('shipping_address');
                var searchBox = new google.maps.places.SearchBox(input);
                map.controls[google.maps.ControlPosition.TOP_LEFT].push(input);

                // Bias the SearchBox results towards current map's viewport.
                map.addListener('bounds_changed', function () {
                    searchBox.setBounds(map.getBounds());
                });

                var markers = [];
                // Listen for the event fired when the user selects a prediction and retrieve
                // more details for that place.
                searchBox.addListener('places_changed', function () {
                    var places = searchBox.getPlaces();

                    if (places.length == 0) {
                        return;
                    }

                    // Clear out the old markers.
                    markers.forEach(function (marker) {
                        marker.setMap(null);
                    });
                    markers = [];

                    // For each place, get the icon, name and location.
                    var bounds = new google.maps.LatLngBounds();
                    places.forEach(function (place) {
                        if (!place.geometry) {
                            console.log("Returned place contains no geometry");
                            return;
                        }
                        var icon = {
                            url: place.icon,
                            size: new google.maps.Size(71, 71),
                            origin: new google.maps.Point(0, 0),
                            anchor: new google.maps.Point(17, 34),
                            scaledSize: new google.maps.Size(25, 25)
                        };

                        // Create a marker for each place.
                        markers.push(new google.maps.Marker({
                            map: map,
                            icon: icon,
                            title: place.name,
                            position: place.geometry.location
                        }));

                        //set position field value
                        var lat_long = [place.geometry.location.lat(), place.geometry.location.lng()]
                        $('#position').val(lat_long);

                        if (place.geometry.viewport) {
                            // Only geocodes have viewport.
                            bounds.union(place.geometry.viewport);
                        } else {
                            bounds.extend(place.geometry.location);
                        }
                    });
                    map.fitBounds(bounds);
                });
            }

        </script>
        <script src="https://maps.googleapis.com/maps/api/js?key={{$api_key}}&libraries=places"
                async defer></script>
        </script>
    @endif

    <script type="text/javascript">
        $(document).ready(function() {
            $("#select-all-rows").click(function () {
                $(".checkBoxClass").prop('checked', this.checked);
            });
            $(document).on('shown.bs.modal', '.contact_modal', function (e) {
                if (typeof initAutocomplete === 'function') {
                    initAutocomplete();
                }
            });

            // Offline POS Enhancements
            const OfflinePOS = {
                init() {
                    console.log("OfflinePOS: Initializing...");
                    this.reinitUI();
                    this.patchAutocomplete();
                    this.patchAjax();
                    this.patchAddToDataTableOne();
                },

                reinitUI() {
                    if (!navigator.onLine) {
                        if ($.fn.select2) {
                            $('.select2').each(function() {
                                if (!$(this).data('select2')) {
                                    $(this).select2({ width: '100%' });
                                }
                            });
                        }
                    }
                },

                patchAutocomplete() {
                    const self = this;
                    const selectors = ['#search_product', '#search_product_pos_one'];

                    selectors.forEach(selector => {
                        const el = $(selector);
                        if (el.length && el.data('ui-autocomplete')) {
                            const originalSource = el.autocomplete('option', 'source');
                            el.autocomplete('option', 'source', function(request, response) {
                                if (!navigator.onLine) {
                                    console.log("OfflinePOS: Searching for " + request.term);
                                    window.OfflineDBManager.searchProducts(request.term).then(products => {
                                        console.log("OfflinePOS: Found " + products.length + " products");
                                        const formatted = products.map(p => ({
                                            label: p.name + ' (' + (p.sku || p.sub_sku) + ')',
                                            value: p.name,
                                            id: p.product_id,
                                            variation_id: p.variation_id,
                                            product_id: p.product_id,
                                            qty_available: p.qty_available,
                                            enable_stock: p.enable_stock,
                                            selling_price: p.selling_price
                                        }));
                                        response(formatted);
                                    });
                                } else {
                                    if (typeof originalSource === 'function') {
                                        originalSource.call(this, request, response);
                                    } else {
                                        $.getJSON(originalSource, { term: request.term }, response);
                                    }
                                }
                            });
                        }
                    });
                },

                patchAjax() {
                    const self = this;
                    const originalAjax = $.ajax;
                    $.ajax = function(arg1, arg2) {
                        let options = typeof arg1 === 'object' ? arg1 : arg2 || {};
                        let url = typeof arg1 === 'string' ? arg1 : options.url || '';

                        if (!navigator.onLine) {
                            // Intercept get_product_row
                            if (url.includes('/sells/pos/get_product_row/')) {
                                console.log("OfflinePOS: Intercepted get_product_row - " + url);
                                const parts = url.split('/');
                                // Pattern: /sells/pos/get_product_row/{variation_id}/{location_id}
                                const variation_id = parts[parts.length - 2];

                                self.generateOfflineProductRow(variation_id, options.data || {}).then(result => {
                                    if (options.success) options.success(result);
                                });
                                return { abort: function() {} };
                            }

                            // Intercept DataTables listone search
                            if (url.includes('/products/listone')) {
                                const termMatch = url.match(/term=([^&]*)/);
                                const term = termMatch ? decodeURIComponent(termMatch[1]) : '';
                                window.OfflineDBManager.searchProducts(term).then(products => {
                                    const dtData = products.map(p => ({
                                        qty_available: `<div id="${p.product_id}">${p.qty_available}</div>`,
                                        name: `<a href="#" class="product-link" onclick="addToDataTableOne(${p.variation_id}, ${p.variation_id})">${p.name}</a>`,
                                        item_code: p.item_code || p.sku,
                                        default_sell_price: p.selling_price
                                    }));
                                    if (options.success) options.success({ data: dtData });
                                });
                                return { abort: function() {} };
                            }

                            // Intercept check_catgeory (DataTables validation)
                            if (url.includes('/products/check_catgeory')) {
                                if (options.success) options.success({ success: true });
                                return { abort: function() {} };
                            }
                        }
                        return originalAjax.apply($, arguments);
                    };
                },

                patchAddToDataTableOne() {
                    // Make sure addToDataTableOne uses variation_id as first param if offline
                    const original = window.addToDataTableOne;
                    window.addToDataTableOne = function(id, variation_id) {
                        if (!navigator.onLine) {
                            console.log("OfflinePOS: addToDataTableOne called for " + (variation_id || id));
                            if (typeof pos_product_row === 'function') {
                                pos_product_row(variation_id || id);
                            }
                        } else if (original) {
                            original.apply(this, arguments);
                        }
                    };
                },

                async generateOfflineProductRow(variation_id, data) {
                    try {
                        const product = await window.OfflineDBManager.db.products.where('variation_id').equals(parseInt(variation_id)).first();
                        if (!product) {
                            toastr.error("Offline Error: Product not found in cache!");
                            return { success: false, message: 'Product not found offline' };
                        }

                        const rowCount = data.product_row || $('#pos_table tbody tr.product_row').length;
                        const unitPrice = product.selling_price || 0;

                        const html = `
                        <tr class="product_row pos-last-tr" data-row_index="${rowCount}">
                            <td>
                                <img src="${product.product_image ? '/uploads/'+product.product_image : '/img/default.png'}" width="60" height="60">
                                <input type="hidden" name="product_id[]" class="productID" value="${product.product_id}">
                            </td>
                            <td class="a">
                                <span class="product-name">${product.name}<br/>${product.sub_sku} ${product.brand || ''}</span>
                                <input type="hidden" class="enable_sr_no" value="${product.enable_stock}">
                                <input type="hidden" class="product_type" name="products[${rowCount}][product_type]" value="${product.type}">
                                <input type="hidden" class="row_discount_amount" name="products[${rowCount}][discount_amount]" value="0">
                                <input type="hidden" class="row_discount_type" name="products[${rowCount}][discount_type]" value="fixed">
                                <select class="tax_id hide" name="products[${rowCount}][tax_id]">
                                    <option value="" data-rate="0" selected>None</option>
                                </select>
                                <input type="hidden" class="item_tax" name="products[${rowCount}][item_tax]" value="0">
                            </td>
                            <td class="text-center">
                                <input type="text" name="products[${rowCount}][unit_price]" class="form-control pos_unit_price pos_unit_price_val input_number" value="${unitPrice}">
                                <input type="hidden" name="products[${rowCount}][pre_loaded_unit_price]" value="${unitPrice}">
                            </td>
                            <td>
                                <input type="hidden" name="products[${rowCount}][product_id]" class="form-control product_id" value="${product.product_id}">
                                <input type="hidden" value="${product.variation_id}" name="products[${rowCount}][variation_id]" class="row_variation_id">
                                <input type="hidden" value="${product.enable_stock}" name="products[${rowCount}][enable_stock]">
                                <input type="text" class="form-control pos_quantity input_number mousetrap" value="1" name="products[${rowCount}][quantity]">
                            </td>
                            <td class="text-center">${product.qty_available} [${product.unit}]</td>
                            <td class="text-center">0</td>
                            <td class="text-center">0</td>
                            <td class="text-center">
                                <input type="hidden" class="form-control pos_line_total" value="${unitPrice}">
                                <span class="display_currency pos_line_total_text">${unitPrice}</span>
                            </td>
                            <td class="text-center">0</td>
                            <td class="text-center">0</td>
                            <td class="text-center">${product.updated_at || ''}</td>
                            <td class="text-center">${product.catName || ''}</td>
                            <td class="text-center">${product.subCatName || ''}</td>
                            <td class="text-center">
                                <i class="fa fa-times text-danger pos_remove_row cursor-pointer" aria-hidden="true"></i>
                            </td>
                        </tr>`;

                        toastr.success("Offline: Product added!");
                        return {
                            success: true,
                            html_content: html,
                            enable_sr_no: product.enable_stock == 1 ? '1' : '0'
                        };
                    } catch (e) {
                        console.error("OfflinePOS Error:", e);
                        toastr.error("Offline Error: " + e.message);
                        return { success: false, message: e.message };
                    }
                }
            };

            setTimeout(() => {
                OfflinePOS.init();
            }, 2000);
        });
    </script>
@endsectio