@extends('layouts.guest')
@section('title', $title)
@section('content')

<style>
    #invoice_content {
        max-width: 800px;
        width: 100%;
        margin: 0 auto;
        padding: 15px;
        box-sizing: border-box;
        background: white;
        font-family: 'Inter', Arial, Helvetica, sans-serif !important;
        -webkit-font-smoothing: antialiased;
        -moz-osx-font-smoothing: grayscale;
        text-rendering: optimizeLegibility;
    }
    #invoice_content * {
        font-family: 'Inter', Arial, Helvetica, sans-serif !important;
        box-sizing: border-box;
    }
</style>

<div class="container">
    <div id="loaderbg" style="position: fixed; top: 0px; left: 0px; background: rgba(0, 0, 0, 0.6) none repeat scroll 0% 0%;
     z-index: 5; width: 100%; height: 100%; display: none;" class="no-print">
        <div id="loader" class="no-print"></div>
    </div>
    <div class="spacer"></div>
    <div class="row">
        <div class="col-md-12 text-right" >
            @auth
            <button type="button" class="btn btn-primary no-print " id="send_message"
                 aria-label="Email"><i class="fas fa-envelope"></i> Send Message
            </button>
            <button type="button" class="btn btn-primary no-print  hide" id="email_invoice"
                 aria-label="Email"><i class="fas fa-envelope"></i> Email Invoice
            </button>
            <input type="hidden" id="tid" class="no-print" value="{{$tid}}">
            @endauth
            <button type="button" class="btn btn-primary no-print" id="print_invoice"
                 aria-label="Print"><i class="fas fa-print"></i> @lang( 'messages.print')
            </button>

        <!-- <a href="#" class="print-packing" data-href="' . route('sell.printInvoice', [$row->id]) . '"><i class="fas fa-file-alt" aria-hidden="true"></i> pack Slip</a> -->

            @auth
                <a href="{{action('SellController@index')}}" class="btn btn-success no-print" ><i class="fas fa-backward"></i>
                </a>
               <a href="{{action('Restaurant\OrderController@index')}}" class="btn btn-primary" ><i class="fa fas fa-list-alt"></i>
                Order Queue</a>
            @endauth
        </div>
    </div>
   <!--  <div class="row">
        <div class="col-md-8 col-md-offset-2 col-sm-12" style="border: 1px solid #ccc;">
            <div class="spacer"></div> -->
            <div id="invoice_content">
                {!! $receipt['html_content2'] !!}
            </div>
            <!-- <div class="spacer"></div>
        </div>
    </div> -->
    <div class="spacer"></div>
</div>
@stop

@section('javascript')
<script type="text/javascript">
//for send email.
$(document).ready(function(){
    $(document).on('click', '#email_invoice', function(){
        var tid = $("#tid").val();
        if(tid!="")
        {
            $.ajax({
                    method: 'GET',
                    url: '/sendemailforinvoice/'+tid,
                    dataType: 'json',
                    data : {invoice_show_type:'packing_slip'},
                    beforeSend: function() {
                      showPageloader();
                    },
                    success: function(result) {
                        if(result.success == false){
                            hidePageloader();
                            toastr.error(result.message);
                        }else{
                            hidePageloader();
                            toastr.success(result.message);
                        }
                    },
                });
        }
    });




    $(document).on('click', '#send_message', function(){
        var tid = $("#tid").val();
        if(tid != "")
        {
            number = '';
            @auth

            number = '{{ $wa_number ?? "" }}';

            @endauth

            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            });
            $.ajax({
                method: 'POST',
                url: '/api-waha',
                dataType: 'json',
                data: {
                    number: number,
                    tid: tid,
                },
                beforeSend: function() {
                    toastr.warning('Sending message, please wait ...');
                },
                success: function(result) {
                    toastr.info(result.msg);
                },
            });

        }
    });
});
function showPageloader() {
        document.getElementById("loaderbg").style.display = "";
}
function hidePageloader() {
    document.getElementById("loaderbg").style.display = "none";
}
//for printing page .
$(document).ready(function(){
    $(document).on('click', '#print_invoice', function(){
        $('#invoice_content').printThis();
    });
});

</script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/js/all.min.js" crossorigin="anonymous"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js" integrity="sha512-GsLlZN/3F2ErC5ifS5QtgpiJtWd43JWSuIgh7mbzZ8zBps+dvLusV+eNQATqgA/HdeKFVgA5v3S/cIrLF7QnIg==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script type="text/javascript">
@if(!empty(request()->input('download')))
    $(window).on('load', function(){
        var element = document.getElementById('invoice_content');
        var opt = {
            margin:       0.2,
            filename:     'PackingSlip-{{ $tid }}.pdf',
            pagebreak:    { mode: ['css', 'legacy'], avoid: 'tr' },
            image:        { type: 'png' },
            html2canvas:  { scale: 3, useCORS: true, letterRendering: true },
            jsPDF:        { unit: 'in', format: 'letter', orientation: 'portrait' }
        };
        html2pdf().from(element).set(opt).save();
    });
@elseif(!empty(request()->input('print_on_load')))
    $(window).on('load', function(){
        $('#invoice_content').printThis();
    });
@endif
    </script>
@endsection