@extends('layouts.app')
@section('title', 'Zelle Payment URL Generator')
@section('content')

<!-- Content Header (Page header) -->
<section class="content-header no-print">
    <h1>Zelle Payment URL Generator
        <small>Select outstanding invoices and generate instant direct Zelle deep-links</small>
    </h1>
</section>

<!-- Main content -->
<section class="content no-print">
    <!-- Settings Bar -->
    <div class="box box-solid" style="border-top: 4px solid #6c1cd1;">
        <div class="box-body">
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-0">
                        <label style="color: #6c1cd1; font-weight: bold;"><i class="fa fa-university"></i> Recipient Zelle ID (Email / Phone):</label>
                        <input type="text" id="zelle_recipient_id" class="form-control" value="{{ $default_zelle_id }}" placeholder="e.g. billing@yourbusiness.com">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-0">
                        <label style="color: #6c1cd1; font-weight: bold;"><i class="fa fa-tag"></i> Recipient Type:</label>
                        <select id="zelle_recipient_type" class="form-control">
                            <option value="email" selected>Email Address</option>
                            <option value="phone">Phone Number</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Invoice Table Box -->
    <div class="box box-solid">
        <div class="box-header with-border">
            <h3 class="box-title" style="font-weight: bold; color: #333;"><i class="fa fa-file-invoice-dollar"></i> Outstanding Client Invoices</h3>
        </div>
        <div class="box-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover" id="invoices_table" style="margin-bottom: 0;">
                    <thead>
                        <tr style="background-color: #f8fafc;">
                            <th style="width: 5%; text-center;">
                                <input type="checkbox" id="select_all_invoices" style="cursor: pointer;">
                            </th>
                            <th style="width: 15%;">Invoice #</th>
                            <th style="width: 25%;">Client Name</th>
                            <th style="width: 20%;">Due Date</th>
                            <th style="width: 15%;">Status</th>
                            <th style="width: 20%; text-align: right;">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($invoices as $invoice)
                            @php
                                $due_date = \Carbon\Carbon::parse($invoice->transaction_date)->addDays(30);
                                $now = \Carbon\Carbon::now();
                                $diff = $now->diffInDays($due_date, false);
                                $is_paid = strtolower($invoice->payment_status) === 'paid';
                                
                                if ($is_paid) {
                                    $status_text = 'Paid';
                                    $status_class = 'label-success';
                                } elseif ($diff < 0) {
                                    $status_text = 'Overdue';
                                    $status_class = 'label-danger';
                                } elseif ($diff <= 5) {
                                    $status_text = 'Due Soon';
                                    $status_class = 'label-warning';
                                } else {
                                    $status_text = 'Pending';
                                    $status_class = 'label-primary';
                                }
                                // Calculate outstanding
                                $amount = $invoice->final_total;
                            @endphp
                            <tr class="invoice-row {{ $is_paid ? 'is-paid' : '' }}" data-id="{{ $invoice->invoice_no }}" data-amount="{{ number_format($amount, 2, '.', '') }}" style="{{ $is_paid ? 'background-color: #f8fafc; opacity: 0.75;' : 'cursor: pointer;' }} transition: background-color 0.2s;">
                                <td class="text-center" @if(!$is_paid) onclick="event.stopPropagation(); toggleRowSelection(this.closest('tr'));" @endif>
                                    @if($is_paid)
                                        <i class="fa fa-check text-success" title="Already Fully Paid"></i>
                                    @else
                                        <input type="checkbox" class="invoice-checkbox" value="{{ $invoice->invoice_no }}" style="cursor: pointer;" onclick="event.stopPropagation(); toggleRowSelection(this.closest('tr'));">
                                    @endif
                                </td>
                                <td><strong style="color: #6c1cd1;">{{ $invoice->invoice_no }}</strong></td>
                                <td>{{ $invoice->contact->supplier_business_name ?: $invoice->contact->name }}</td>
                                <td>{{ $due_date->format('M d, Y') }}</td>
                                <td><span class="label {{ $status_class }}" style="font-size: 11px; padding: 4px 8px; font-weight: bold;">{{ $status_text }}</span></td>
                                <td style="text-align: right; font-weight: bold; font-size: 15px;">${{ number_format($amount, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted" style="padding: 40px 10px;">
                                    <i class="fa fa-check-circle" style="font-size: 36px; color: #cbd5e1; margin-bottom: 10px; display: block;"></i>
                                    <span style="font-size: 15px; font-weight: 500;">No invoices found!</span>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Summary Bar & Generate Action -->
        <div class="box-footer" style="background-color: #f8fafc; border-top: 1px solid #e2e8f0; padding: 20px;">
            <div class="row items-center" style="display: flex; align-items: center; flex-wrap: wrap;">
                <div class="col-md-8">
                    <div style="font-size: 16px;">
                        <span style="color: #64748b; font-weight: 600;">Selected Invoices:</span> 
                        <strong id="selected_count" style="color: #6c1cd1; font-size: 18px; margin-right: 15px;">0</strong>
                        
                        <span style="color: #64748b; font-weight: 600;">Total Sum Due:</span> 
                        <strong id="selected_total" style="color: #6c1cd1; font-size: 22px; margin-right: 15px;">$0.00</strong>
                    </div>
                    <div style="margin-top: 5px; font-size: 13px; color: #64748b;">
                        <span>Invoice IDs:</span> <code id="selected_ids" style="background: #e2e8f0; padding: 2px 6px; border-radius: 4px; color: #334155;">None</code>
                    </div>
                </div>
                <div class="col-md-4 text-right">
                    <button type="button" id="btn_generate_url" class="btn btn-lg" style="background-color: #6c1cd1; color: white; font-weight: bold; border-radius: 6px; padding: 10px 24px; box-shadow: 0 4px 12px rgba(108, 28, 209, 0.3); width: 100%; transition: all 0.2s;" disabled onclick="generateZelleUrl()">
                        <i class="fa fa-bolt"></i> Generate Zelle Link
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Generated URL Result Card (hidden by default) -->
    <div class="box box-solid" id="result_card" style="display: none; border-top: 4px solid #10b981; border-radius: 8px; overflow: hidden; box-shadow: 0 10px 25px -5px rgba(0,0,0,0.1);">
        <div class="box-header" style="background-color: #ecfdf5; padding: 15px 20px;">
            <h3 class="box-title" style="color: #065f46; font-weight: bold;"><i class="fa fa-check-circle" style="color: #10b981;"></i> Zelle Deep-Link Generated Successfully</h3>
        </div>
        <div class="box-body" style="padding: 25px;">
            <div style="background-color: #0f172a; padding: 15px 20px; border-radius: 8px; margin-bottom: 20px;">
                <span style="color: #94a3b8; font-size: 11px; text-transform: uppercase; letter-spacing: 1px; display: block; margin-bottom: 5px; font-weight: bold;">Zelle Direct Deep-Link Protocol</span>
                <textarea id="generated_url_box" readonly class="form-control font-mono select-all" style="background: transparent; color: #10b981; border: none; resize: none; font-size: 15px; font-weight: 600; padding: 0; box-shadow: none; height: 60px; line-height: 1.4;"></textarea>
            </div>

            <!-- Action Buttons Grid -->
            <div class="row">
                <div class="col-md-3 mb-2">
                    <button type="button" onclick="openZelleApp()" class="btn btn-block btn-lg" style="background-color: #10b981; color: white; font-weight: bold; border-radius: 6px; padding: 12px;">
                        <i class="fa fa-external-link-alt"></i> Open Zelle App
                    </button>
                </div>
                <div class="col-md-3 mb-2">
                    <button type="button" onclick="copyJustUrl()" class="btn btn-block btn-lg" style="background-color: #6c1cd1; color: white; font-weight: bold; border-radius: 6px; padding: 12px;">
                        <i class="fa fa-copy"></i> Copy URL Only
                    </button>
                </div>
                <div class="col-md-3 mb-2">
                    <button type="button" onclick="copyWhatsAppMessage()" class="btn btn-block btn-lg" style="background-color: #25D366; color: white; font-weight: bold; border-radius: 6px; padding: 12px;">
                        <i class="fa-brands fa-whatsapp"></i> WhatsApp Msg
                    </button>
                </div>
                <div class="col-md-3 mb-2">
                    <button type="button" onclick="copyEmailMessage()" class="btn btn-block btn-lg" style="background-color: #3b82f6; color: white; font-weight: bold; border-radius: 6px; padding: 12px;">
                        <i class="fa fa-envelope"></i> Copy Email Draft
                    </button>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
    .invoice-row.selected {
        background-color: rgba(108, 28, 209, 0.12) !important;
    }
    .invoice-row:hover:not(.is-paid) {
        background-color: #f1f5f9;
    }
    #btn_generate_url:hover:not([disabled]) {
        background-color: #5814ab !important;
        transform: translateY(-1px);
    }
    #btn_generate_url[disabled] {
        opacity: 0.5;
        cursor: not-allowed;
    }
</style>

@stop

@section('javascript')
<script type="text/javascript">
    var selectedInvoices = {};

    $(document).ready(function() {
        // Handle select all checkbox
        $('#select_all_invoices').on('click', function(e) {
            var checked = $(this).is(':checked');
            $('.invoice-row:not(.is-paid)').each(function() {
                var row = $(this);
                var cb = row.find('.invoice-checkbox');
                cb.prop('checked', checked);
                if (checked) {
                    row.addClass('selected');
                    selectedInvoices[row.data('id')] = parseFloat(row.data('amount'));
                } else {
                    row.removeClass('selected');
                    delete selectedInvoices[row.data('id')];
                }
            });
            updateSummary();
        });

        // Handle direct row click
        $('.invoice-row:not(.is-paid)').on('click', function(e) {
            if ($(e.target).is('input[type="checkbox"]')) return;
            toggleRowSelection($(this)[0]);
        });
    });

    function toggleRowSelection(rowEl) {
        var row = $(rowEl);
        var cb = row.find('.invoice-checkbox');
        var id = row.data('id');
        var amount = parseFloat(row.data('amount'));

        var isChecked = !cb.prop('checked');
        cb.prop('checked', isChecked);

        if (isChecked) {
            row.addClass('selected');
            selectedInvoices[id] = amount;
        } else {
            row.removeClass('selected');
            delete selectedInvoices[id];
            $('#select_all_invoices').prop('checked', false);
        }

        updateSummary();
    }

    function updateSummary() {
        var count = 0;
        var total = 0;
        var ids = [];

        for (var id in selectedInvoices) {
            count++;
            total += selectedInvoices[id];
            ids.push(id);
        }

        $('#selected_count').text(count);
        $('#selected_total').text('$' + total.toFixed(2));
        $('#selected_ids').text(ids.length > 0 ? ids.join(', ') : 'None');

        if (count > 0) {
            $('#btn_generate_url').prop('disabled', false);
        } else {
            $('#btn_generate_url').prop('disabled', true);
            $('#result_card').slideUp(200);
        }
    }

    var currentGeneratedUrl = "";
    var currentGeneratedTotal = "0.00";
    var currentGeneratedIds = "";

    function generateZelleUrl() {
        var recipientValue = $('#zelle_recipient_id').val().trim();
        var recipientType = $('#zelle_recipient_type').val();

        if (recipientValue === "") {
            toastr.error("Please enter a valid Recipient Zelle ID.");
            $('#zelle_recipient_id').focus();
            return;
        }

        var total = 0;
        var ids = [];
        for (var id in selectedInvoices) {
            total += selectedInvoices[id];
            ids.push(id);
        }

        currentGeneratedTotal = total.toFixed(2);
        currentGeneratedIds = ids.join(',');

        // zelle://send?amount=TOTAL&memo=INV-ID1,INV-ID2&recipientValue=ZELLE_ID&recipientType=email
        currentGeneratedUrl = "zelle://send?amount=" + currentGeneratedTotal + "&memo=" + encodeURIComponent(currentGeneratedIds) + "&recipientValue=" + encodeURIComponent(recipientValue) + "&recipientType=" + recipientType;

        $('#generated_url_box').val(currentGeneratedUrl);
        $('#result_card').slideDown(300);

        $('html, body').animate({
            scrollTop: $("#result_card").offset().top - 50
        }, 500);

        toastr.success("Zelle deep-link generated successfully!");
    }

    function openZelleApp() {
        if (!currentGeneratedUrl) return;
        window.open(currentGeneratedUrl, '_blank');
        toastr.info("Opening Zelle App protocol...");
    }

    function copyJustUrl() {
        if (!currentGeneratedUrl) return;
        navigator.clipboard.writeText(currentGeneratedUrl).then(function() {
            toastr.success("URL copied to clipboard!");
        });
    }

    function copyWhatsAppMessage() {
        if (!currentGeneratedUrl) return;
        var msg = "Hello! Aapke pending ERP invoices (" + currentGeneratedIds + ") ka total outstanding amount $" + currentGeneratedTotal + " hai.\n\nZelle app se instant zero-fee pay karne ke liye is link par click karein:\n" + currentGeneratedUrl + "\n\nThank you for your business!";
        
        navigator.clipboard.writeText(msg).then(function() {
            toastr.success("WhatsApp message copied to clipboard!");
        });
    }

    function copyEmailMessage() {
        if (!currentGeneratedUrl) return;
        var msg = "Subject: Invoice Payment Due - Invoices: " + currentGeneratedIds + "\n\nDear Client,\n\nThis is a formal reminder regarding your outstanding invoice(s): " + currentGeneratedIds + " for a total balance of $" + currentGeneratedTotal + ".\n\nYou can easily settle this amount securely via Zelle using our direct deep link below:\n" + currentGeneratedUrl + "\n\nIf you have already paid, please disregard this notice.\n\nBest regards,\nAccounting & Finance Department";
        
        navigator.clipboard.writeText(msg).then(function() {
            toastr.success("Formal email draft copied to clipboard!");
        });
    }
</script>
@endsection