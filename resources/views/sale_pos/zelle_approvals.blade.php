@extends('layouts.app')
@section('title', 'Zelle Verification Dashboard')
@section('content')

<!-- Content Header (Page header) -->
<section class="content-header no-print">
    <h1>Zelle Verification Approvals
        <small>Review manual Zelle transaction screenshot proofs & reconcile ERP ledgers</small>
    </h1>
</section>

<!-- Main content -->
<section class="content no-print">
    @component('components.widget', ['class' => 'box-success', 'title' => 'Pending Zelle Transactions'])
        <div class="table-responsive">
            <table class="table table-bordered table-striped" id="zelle_pending_table">
                <thead>
                    <tr class="bg-green text-white">
                        <th style="width: 15%">Date Uploaded</th>
                        <th style="width: 20%">Customer</th>
                        <th style="width: 15%">Matching Memo</th>
                        <th style="width: 15%">Amount</th>
                        <th style="width: 15%">Proof Screenshot</th>
                        <th style="width: 20%">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pending_links as $link)
                        <tr id="row-link-{{ $link->id }}">
                            <td>{{ $link->updated_at->format('M d, Y h:i A') }}</td>
                            <td>
                                <strong>{{ $link->customer->supplier_business_name ?: $link->customer->name }}</strong>
                                <br>
                                <small class="text-muted"><i class="fa fa-envelope"></i> {{ $link->customer->email ?: 'No email' }}</small>
                            </td>
                            <td>
                                 <span class="label label-primary font-mono select-all" style="font-size: 11px; padding: 4px 8px; letter-spacing: 0.5px; display: inline-block; margin-bottom: 4px;">
                                     {{ $link->zelle_memo ?: 'N/A' }}
                                 </span>
                                 <div style="margin-top: 4px;">
                                     @if($link->zelle_ocr_status === 'matched')
                                         <span class="label label-success" style="font-size: 10px; font-weight: bold; display: inline-block;" title="AI matches both Zelle Memo Code and Total Amount inside the receipt screenshot automatically!">
                                             <i class="fa fa-check-circle"></i> AI OCR: 100% Match
                                         </span>
                                     @elseif($link->zelle_ocr_status === 'memo_matched')
                                         <span class="label label-info" style="font-size: 10px; font-weight: bold; display: inline-block;" title="AI verified the Zelle Memo Code inside the receipt screenshot automatically!">
                                             <i class="fa fa-check-circle"></i> AI OCR: Memo Match
                                         </span>
                                     @elseif($link->zelle_ocr_status === 'mismatched')
                                         <span class="label label-warning" style="font-size: 10px; font-weight: bold; display: inline-block; color: #111 !important;" title="AI detected a mismatch or could not find the exact Memo/Amount. Please review manual proof below.">
                                             <i class="fa fa-exclamation-triangle"></i> AI OCR: Review Required
                                         </span>
                                     @else
                                         <span class="label label-default" style="font-size: 10px; font-weight: bold; display: inline-block;">
                                             <i class="fa fa-eye"></i> No OCR Data
                                         </span>
                                     @endif

                                     @if($link->zelle_ocr_text)
                                         <div style="margin-top: 4px;">
                                             <button type="button" class="btn btn-default btn-xs" style="font-size: 9px; padding: 1px 4px; border: 1px solid #cbd5e1;" onclick="showOcrText('{{ addslashes(str_replace(["\r", "\n", "'", '"'], " ", $link->zelle_ocr_text)) }}')" title="View raw text scanned from the receipt">
                                                 <i class="fa fa-search"></i> View Scanned Text
                                             </button>
                                         </div>
                                     @endif
                                 </div>
                             </td>
                            <td>
                                <strong class="text-success" style="font-size: 15px;">
                                    ${{ number_format($link->total_amount, 2) }}
                                </strong>
                                <br>
                                <span class="text-muted" style="font-size: 11px;">
                                    For {{ $link->items->count() }} Invoice(s)
                                </span>
                            </td>
                            <td>
                                @if($link->zelle_receipt)
                                    @php $is_pdf = strtolower(pathinfo($link->zelle_receipt, PATHINFO_EXTENSION)) === 'pdf'; @endphp
                                    @if($is_pdf)
                                        <a href="{{ asset($link->zelle_receipt) }}" target="_blank" class="btn btn-xs btn-danger">
                                            <i class="fa fa-file-pdf"></i> View PDF Document
                                        </a>
                                    @else
                                        <div class="thumbnail-wrapper" style="cursor: pointer; max-width: 120px;" onclick="openLightbox('{{ asset($link->zelle_receipt) }}', '{{ $link->zelle_memo }}')">
                                            <img src="{{ asset($link->zelle_receipt) }}" alt="Receipt" class="img-thumbnail img-responsive hover-shadow" style="max-height: 55px; border-radius: 4px; transition: transform 0.2s;">
                                        </div>
                                    @endif
                                @else
                                    <span class="text-muted">No Receipt</span>
                                @endif
                            </td>
                            <td>
                                <div class="btn-group-vertical btn-group-sm" style="width: 100%;">
                                    <button type="button" class="btn btn-success btn-sm font-weight-bold" onclick="approveZelle({{ $link->id }}, '{{ $link->zelle_memo }}')">
                                        <i class="fa fa-check-circle"></i> Approve Ledger Match
                                    </button>
                                    <button type="button" class="btn btn-danger btn-sm text-left" style="margin-top: 4px;" onclick="declineZelle({{ $link->id }})">
                                        <i class="fa fa-times-circle"></i> Decline / Reject Proof
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted" style="padding: 40px 10px;">
                                <i class="fa fa-clipboard-check" style="font-size: 32px; color: #cbd5e1; margin-bottom: 10px; display: block;"></i>
                                <span style="font-size: 14px; font-weight: 500;">All clear! No pending Zelle proofs require verification.</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endcomponent
</section>

<!-- Beautiful Lightbox Modal -->
<div id="lightboxModal" class="modal fade" role="dialog" style="background: rgba(15, 23, 42, 0.85); backdrop-filter: blur(8px);">
    <div class="modal-dialog modal-lg" style="margin-top: 50px;">
        <div class="modal-content" style="background: #1e293b; color: #fff; border-radius: 12px; border: 1px solid rgba(255,255,255,0.1); overflow: hidden;">
            <div class="modal-header" style="border-bottom: 1px solid rgba(255,255,255,0.1); padding: 15px 20px;">
                <button type="button" class="close" data-dismiss="modal" style="color: #fff; opacity: 0.8;">&times;</button>
                <h4 class="modal-title" id="lightboxTitle" style="font-weight: bold; font-size: 16px;">Bank Receipt Proof</h4>
            </div>
            <div class="modal-body text-center" style="background: #0f172a; padding: 20px;">
                <img id="lightboxImg" src="" alt="Proof View" class="img-responsive" style="max-height: 70vh; margin: 0 auto; border-radius: 8px; box-shadow: 0 10px 25px -5px rgba(0,0,0,0.5);">
            </div>
            <div class="modal-footer" style="border-top: 1px solid rgba(255,255,255,0.1); padding: 12px 20px;">
                <button type="button" class="btn btn-default" data-dismiss="modal" style="background: rgba(255,255,255,0.1); border: none; color: #fff;">Close Preview</button>
            </div>
        </div>
    </div>
</div>

<style>
    .hover-shadow:hover {
        transform: scale(1.04);
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    }
</style>

@stop

@section('javascript')
<script type="text/javascript">
    function openLightbox(imgSrc, memo) {
        $('#lightboxImg').attr('src', imgSrc);
        $('#lightboxTitle').html('Zelle Bank Receipt Proof for Memo: <strong>' + memo + '</strong>');
        $('#lightboxModal').modal('show');
    }

    function approveZelle(linkId, memo) {
        swal({
            title: "Reconcile Ledger Match?",
            text: "Are you sure you want to approve Zelle transaction " + memo + "? This will instantly mark the associated invoices as PAID and create payment records in the ERP ledger.",
            icon: "warning",
            buttons: true,
            dangerMode: false,
        }).then((willApprove) => {
            if (willApprove) {
                // Trigger action
                $.ajax({
                    method: 'POST',
                    url: '/sells/zelle-approvals/' + linkId + '/action',
                    data: {
                        _token: '{{ csrf_token() }}',
                        action: 'approve'
                    },
                    success: function(result) {
                        if (result.success) {
                            toastr.success(result.message);
                            $('#row-link-' + linkId).fadeOut(500, function() {
                                $(this).remove();
                                if ($('#zelle_pending_table tbody tr').length === 0) {
                                    location.reload();
                                }
                            });
                        } else {
                            toastr.error(result.message);
                        }
                    },
                    error: function(xhr) {
                        toastr.error(xhr.responseJSON?.message || "Reconciliation failed. Please try again.");
                    }
                });
            }
        });
    }

    function declineZelle(linkId) {
        swal({
            title: "Decline Payment Proof?",
            text: "Please provide a brief reason for declining this payment proof. The link will be returned to Pending status so the customer can upload a valid receipt:",
            content: {
                element: "input",
                attributes: {
                    placeholder: "Reason (e.g., Screenshot cut off, Incorrect amount, No memo)",
                    type: "text",
                },
            },
            icon: "warning",
            buttons: true,
            dangerMode: true,
        }).then((reason) => {
            if (reason !== null) {
                if (reason.trim() === "") {
                    toastr.warning("A decline reason is mandatory.");
                    return;
                }
                $.ajax({
                    method: 'POST',
                    url: '/sells/zelle-approvals/' + linkId + '/action',
                    data: {
                        _token: '{{ csrf_token() }}',
                        action: 'decline',
                        reason: reason
                    },
                    success: function(result) {
                        if (result.success) {
                            toastr.info(result.message);
                            $('#row-link-' + linkId).fadeOut(500, function() {
                                $(this).remove();
                                if ($('#zelle_pending_table tbody tr').length === 0) {
                                    location.reload();
                                }
                            });
                        } else {
                            toastr.error(result.message);
                        }
                    },
                    error: function(xhr) {
                        toastr.error(xhr.responseJSON?.message || "Declining failed. Please try again.");
                    }
                });
            }
        });
    }

    function showOcrText(text) {
        swal({
            title: "Scanned Receipt Text (AI OCR)",
            text: text,
            icon: "info",
            button: "Close Preview"
        });
    }
</script>
@endsection
