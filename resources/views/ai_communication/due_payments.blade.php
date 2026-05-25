@extends('layouts.app')
@section('title', 'Due Payment Calls')

@section('content')
    <!-- Content Header (Page header) -->
    <section class="content-header">
        <h1>AI Due Payment Calls
            <small>Manage AI calls for customers with due payments</small>
        </h1>
    </section>

    <!-- Main content -->
    <section class="content">
        <!-- Filters -->
        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title"><i class="fa fa-filter"></i> Filters</h3>
            </div>
            <div class="box-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Customer:</label>
                            <select id="filter_customer" class="form-control select2" style="width:100%">
                                <option value="">All</option>
                                @foreach ($due_customers->unique('customer_id') as $c)
                                    <option value="{{ $c->customer_id }}">{{ $c->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Payment Status:</label>
                            <select id="filter_payment_status" class="form-control select2" style="width:100%">
                                <option value="">All</option>
                                <option value="partial">Partial</option>
                                <option value="due">Due</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @component('components.widget', ['class' => 'box-primary', 'title' => 'Customers with Due Payments'])
            @slot('tool')
                <div class="box-tools">
                    <button type="button" class="btn btn-primary" id="start_bulk_calls">
                        <i class="fa fa-phone"></i> Start Live Calls
                    </button>
                </div>
            @endslot

            <div class="table-responsive">
                <table class="table table-bordered table-striped" id="due_payments_table">
                    <thead>
                        <tr>
                            <th><input type="checkbox" id="select_all"></th>
                            <th>Customer Name</th>
                            <th>Phone</th>
                            <th>Total Amount</th>
                            <th>Paid Amount</th>
                            <th>Due Amount</th>
                            <th>Due Date</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($due_customers as $customer)
                            <tr>
                                <td><input type="checkbox" class="customer_checkbox" value="{{ $customer->customer_id }}"></td>
                                <td>{{ $customer->name }}</td>
                                <td>{{ $customer->mobile }}</td>
                                <td>{{ $customer->final_total }}</td>
                                <td>{{ $customer->final_total - ($customer->due_amount ?? 0) }}</td>
                                <td>{{ $customer->due_amount ?? $customer->final_total }}</td>
                                <td>{{ $customer->due_date ?? 'N/A' }}</td>
                                <td>{{ $customer->payment_status }}</td>
                                <td>
                                    <button class="btn btn-xs btn-success trigger_single_call"
                                        data-customer_id="{{ $customer->customer_id }}"
                                        data-due_amount="{{ $customer->due_amount ?? $customer->final_total }}">
                                        <i class="fa fa-phone"></i> AI Call
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endcomponent
    </section>
@endsection

@section('javascript')
    <script>
        $(document).ready(function() {
            var table = $('#due_payments_table').DataTable();

            // Initialize Select2 (if available in layout)
            if ($.isFunction($.fn.select2)) {
                $('.select2').select2();
            }

            // Filter handlers
            $('#filter_customer').change(function() {
                var val = $(this).find('option:selected').text();
                if (val == 'All') val = '';
                table.column(1).search(val).draw();
            });

            $('#filter_payment_status').change(function() {
                var val = $(this).val();
                table.column(7).search(val).draw();
            });

            $('#select_all').click(function() {
                $('.customer_checkbox').prop('checked', this.checked);
            });

            $(document).on('click', '.trigger_single_call', function() {
                var customer_id = $(this).data('customer_id');
                var due_amount = $(this).data('due_amount');
                var $btn = $(this);
                $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Calling...');

                $.ajax({
                    url: "{{ route('ai_communication.trigger_call') }}",
                    method: 'POST',
                    data: {
                        customer_id: customer_id,
                        due_amount: due_amount,
                        _token: "{{ csrf_token() }}"
                    },
                    success: function(response) {
                        if (response.status === 'success') {
                            $btn.removeClass('btn-success').addClass('btn-primary')
                                .html('<i class="fa fa-check"></i> Called');
                            toastr.success('Call triggered successfully!');
                        } else {
                            $btn.prop('disabled', false).html(
                                '<i class="fa fa-phone"></i> AI Call');
                            toastr.error(response.message || 'Call failed!');
                        }
                    },
                    error: function() {
                        $btn.prop('disabled', false).html(
                        '<i class="fa fa-phone"></i> AI Call');
                        toastr.error('Server error. Please try again.');
                    }
                });
            });

            $('#start_bulk_calls').click(function() {
                var selected_customers = [];
                $('.customer_checkbox:checked').each(function() {
                    selected_customers.push($(this).val());
                });

                if (selected_customers.length == 0) {
                    alert('Please select at least one customer.');
                    return;
                }

                $.ajax({
                    url: "{{ route('ai_communication.bulk_call') }}",
                    method: 'POST',
                    data: {
                        customer_ids: selected_customers,
                        _token: "{{ csrf_token() }}"
                    },
                    success: function(response) {
                        alert('Bulk calls queued successfully!');
                    }
                });
            });
        });
    </script>
@endsection