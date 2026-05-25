@extends('layouts.app')
@section('title', 'AI Call Manager')

@section('content')
    <!-- Content Header (Page header) -->
    <section class="content-header">
        <h1>AI Call Manager
            <small>Manage campaigns and view call history</small>
        </h1>
    </section>

    <!-- Main content -->
    <section class="content">
        <div class="row">
            <div class="col-md-12">
                @component('components.widget', ['class' => 'box-primary', 'title' => 'Call History'])
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped" id="call_history_table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Customer</th>
                                    <th>Call ID</th>
                                    <th>Status</th>
                                    <th>Duration</th>
                                    <th>Outcome</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($call_logs as $log)
                                    <tr>
                                        <td>{{ $log->created_at }}</td>
                                        <td>{{ $log->contact->name ?? 'N/A' }}</td>
                                        <td>{{ $log->call_id }}</td>
                                        <td>{{ $log->status }}</td>
                                        <td>{{ $log->duration }}s</td>
                                        <td>{{ $log->outcome }}</td>
                                        <td>
                                            @if($log->recording_url)
                                                <a href="{{ $log->recording_url }}" target="_blank" class="btn btn-xs btn-info"><i class="fa fa-play"></i> Listen</a>
                                            @endif
                                            @if($log->messages->count() > 0)
                                                <button class="btn btn-xs btn-primary view_chat" data-messages="{{ json_encode($log->messages) }}" data-recording="{{ $log->recording_url }}" data-customer-name="{{ $log->contact->name ?? 'Customer' }}">
                                                    <i class="fa fa-comments"></i> Chat History
                                                </button>
                                            @elseif($log->transcript)
                                                <button class="btn btn-xs btn-default view_transcript" data-transcript="{{ $log->transcript }}">
                                                    <i class="fa fa-file-text"></i> Transcript
                                                </button>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endcomponent
            </div>
        </div>
    </section>

    <!-- Modal for Transcript -->
    <div class="modal fade" id="transcript_modal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title" id="modal_title">Call Transcript</h4>
                </div>
                <div class="modal-body" id="modal_body">
                    <pre id="transcript_content" style="white-space: pre-wrap;"></pre>
                    <div id="chat_content" style="display:none;"></div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('javascript')
<script>
    $(document).ready(function() {
        $('#call_history_table').DataTable();

        $(document).on('click', '.view_transcript', function() {
            var transcript = $(this).data('transcript');
            $('#modal_title').text('Call Transcript');
            $('#transcript_content').text(transcript).show();
            $('#chat_content').hide();
            $('#transcript_modal').modal('show');
        });

        $(document).on('click', '.view_chat', function() {
            var messages = $(this).data('messages');
            var recording = $(this).data('recording');
            var customer_name = $(this).data('customer-name') || 'Customer';
            
            $('#modal_title').text('Chat History');
            $('#transcript_content').hide();
            
            var chat_html = '';
            
            if (recording) {
                chat_html += '<div style="text-align: center; margin-bottom: 15px;">';
                chat_html += '<audio src="' + recording + '" controls style="width: 100%;"></audio>';
                chat_html += '</div>';
            }
            
            if (messages && messages.length > 0) {
                $.each(messages, function(index, msg) {
                    var role = msg.role;
                    var align = 'left';
                    var bg = 'label-info';
                    var label = 'AI';
                    
                    if (role == 'assistant' || role == 'bot') {
                        align = 'right';
                        bg = 'label-info';
                        label = 'AI';
                    } else if (role == 'user' || role == 'customer') {
                        align = 'left';
                        bg = 'label-success';
                        label = customer_name;
                    } else if (role == 'system') {
                        align = 'left';
                        bg = 'label-warning';
                        label = 'System';
                    }
                    
                    chat_html += '<div style="text-align: ' + align + '; margin-bottom: 10px;">';
                    chat_html += '<span class="label ' + bg + '">' + label + '</span><br>';
                    chat_html += '<div style="display: inline-block; max-width: 70%; padding: 8px; border-radius: 5px; text-align: left; background-color: ' + (role == 'assistant' || role == 'bot' ? '#d9edf7' : (role == 'system' ? '#fcf8e3' : '#dff0d8')) + '; color: #333;">' + msg.message + '</div>';
                    chat_html += '</div>';
                });
            } else {
                chat_html += '<div class="text-center">No messages found.</div>';
            }
            
            $('#chat_content').html(chat_html).show();
            $('#transcript_modal').modal('show');
        });
    });
</script>
@endsection
