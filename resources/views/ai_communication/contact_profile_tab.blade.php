<div class="table-responsive">
    <table class="table table-bordered table-striped" id="contact_ai_calls_table">
        <thead>
            <tr>
                <th>Date</th>
                <th>Status</th>
                <th>Duration</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            @foreach($call_logs as $log)
                <tr>
                    <td>{{ $log->created_at }}</td>
                    <td>{{ $log->status }}</td>
                    <td>{{ $log->duration }}s</td>
                    <td>
                        @if($log->recording_url)
                            <a href="{{ $log->recording_url }}" target="_blank" class="btn btn-xs btn-info"><i class="fa fa-play"></i> Listen</a>
                        @endif
                        @if($log->messages->count() > 0)
                            <button class="btn btn-xs btn-primary view_chat_profile" data-messages="{{ json_encode($log->messages) }}" data-recording="{{ $log->recording_url }}" data-customer-name="{{ $contact->name }}">
                                <i class="fa fa-comments"></i> Chat History
                            </button>
                        @elseif($log->transcript)
                            <button class="btn btn-xs btn-default view_transcript_profile" data-transcript="{{ $log->transcript }}">
                                <i class="fa fa-file-text"></i> Transcript
                            </button>
                        @endif
                    </td>
                </tr>
            @endforeach
            @if($call_logs->count() == 0)
                <tr>
                    <td colspan="4" class="text-center">No AI calls found for this customer.</td>
                </tr>
            @endif
        </tbody>
    </table>
</div>

<!-- Modal for Transcript/Chat in Profile -->
<div class="modal fade" id="profile_chat_modal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title" id="profile_modal_title">Call Details</h4>
            </div>
            <div class="modal-body">
                <pre id="profile_transcript_content" style="white-space: pre-wrap; display:none;"></pre>
                <div id="profile_chat_content" style="display:none;"></div>
            </div>
        </div>
    </div>
</div>

<script>
    $('#contact_ai_calls_table').DataTable({
        searching: false,
        paging: true,
        info: true,
        pageLength: 5,
        lengthMenu: [5, 10, 25, 50]
    });

    $(document).on('click', '.view_transcript_profile', function() {
        console.log('Transcript clicked');
        var transcript = $(this).data('transcript');
        $('#profile_modal_title').text('Call Transcript');
        $('#profile_transcript_content').text(transcript).show();
        $('#profile_chat_content').hide();
        $('#profile_chat_modal').modal('show');
    });

    $(document).on('click', '.view_chat_profile', function() {
        console.log('Chat clicked');
        var messages = $(this).data('messages');
        var recording = $(this).data('recording');
        var customer_name = $(this).data('customer-name') || 'Customer';
        
        console.log('Messages:', messages);
        console.log('Recording:', recording);
        console.log('Customer Name:', customer_name);
        
        $('#profile_modal_title').text('Chat History');
        $('#profile_transcript_content').hide();
        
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
                
                if (role == 'assistant') {
                    align = 'right';
                    bg = 'label-info';
                    label = 'Assistant';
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
                chat_html += '<div style="display: inline-block; max-width: 70%; padding: 8px; border-radius: 5px; text-align: left; background-color: ' + (role == 'assistant' ? '#d9edf7' : (role == 'system' ? '#fcf8e3' : '#dff0d8')) + '; color: #333;">' + msg.message + '</div>';
                chat_html += '</div>';
            });
        } else {
            chat_html += '<div class="text-center">No messages found.</div>';
        }
        
        $('#profile_chat_content').html(chat_html).show();
        $('#profile_chat_modal').modal('show');
    });
</script>
