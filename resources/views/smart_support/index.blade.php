@extends('layouts.app')
@section('title', 'Smart Support Desk')

@section('content')
<!-- Main content -->
<section class="content no-print">
<div class="support-system-wrapper">
    <!-- Premium Header and Simulation Role Switcher Bar -->
    <div class="support-header-bar">
        <div class="header-info">
            <span class="header-tag">Enterprise SLA Desk</span>
            <h1 class="header-title">ERP Smart Support & Communication</h1>
            <p class="header-subtitle">Real-time collaboration workspace between Clients and Engineering Team</p>
        </div>
        
        <!-- Premium Live Switcher Simulation Toggle -->
        <div class="simulation-role-switcher-card">
            <div class="switcher-label">
                <span class="switcher-pulse-dot"></span>
                <strong>SIMULATE LOGIN ROLE:</strong>
            </div>
            <div class="btn-group role-selector-group" role="group">
                <button type="button" class="btn role-btn active" data-role="client">
                    <i class="fa fas fa-user"></i> Client
                </button>
                <button type="button" class="btn role-btn" data-role="agent">
                    <i class="fa fas fa-user-shield"></i> Support Agent
                </button>
                <button type="button" class="btn role-btn" data-role="developer">
                    <i class="fa fas fa-laptop-code"></i> Developer
                </button>
                <button type="button" class="btn role-btn" data-role="admin">
                    <i class="fa fas fa-users-cog"></i> Admin
                </button>
            </div>
        </div>
    </div>

    <!-- MAIN 3-SECTION GRID CONTAINER -->
    <div class="support-grid-container">
        
        <!-- SECTION 1: LEFT SIDEBAR - SESSIONS & FILTERS -->
        <div class="support-left-sidebar">
            <div class="sidebar-action-header">
                <h3 class="panel-main-title">Support Sessions</h3>
                <button class="btn btn-create-ticket" id="btnOpenCreateModal" data-toggle="modal" data-target="#createTicketModal">
                    <i class="fa fas fa-plus"></i> New Ticket
                </button>
            </div>

            <!-- Search Inputs -->
            <div class="search-box-wrapper">
                <i class="fa fas fa-search search-icon"></i>
                <input type="text" id="ticketSearchInput" class="form-control search-input" placeholder="Search ID, Client, Module...">
            </div>

            <!-- Ticket Status Filter Tabs -->
            <div class="filter-tabs-wrapper">
                <button class="filter-tab-btn active" data-filter="all">All</button>
                <button class="filter-tab-btn" data-filter="open">Open</button>
                <button class="filter-tab-btn" data-filter="checking">Checking</button>
                <button class="filter-tab-btn" data-filter="in_progress">Progress</button>
                <button class="filter-tab-btn" data-filter="resolved">Resolved</button>
                <button class="filter-tab-btn" data-filter="closed">Closed</button>
            </div>

            <!-- Active Tickets Dynamic Scroller -->
            <div class="tickets-list-container" id="ticketsListContainer">
                <div class="loading-state">
                    <div class="loading-spinner"></div>
                    <p>Loading sessions...</p>
                </div>
            </div>
        </div>

        <!-- SECTION 2: CENTER PANEL - CHAT INTERFACE -->
        <div class="support-center-chat-panel">
            
            <!-- Active Chat Header -->
            <div class="active-chat-header" id="activeChatHeader">
                <div class="empty-chat-header-state">
                    <h4>No active support session selected</h4>
                    <p>Select a ticket from the left sidebar to start communicating in real time.</p>
                </div>
            </div>

            <!-- Chat Conversational History Scroller -->
            <div class="chat-messages-scroller" id="chatMessagesScroller">
                <div class="chat-empty-display">
                    <div class="empty-icon-bubble">
                        <i class="fa fas fa-comments"></i>
                    </div>
                    <h3>Start a Conversation</h3>
                    <p>Choose an issue ticket from the panel. You can share screenshots, files, and voice notes instantly with developer desk engineers.</p>
                </div>
            </div>

            <!-- Live Typing State Alert Banner -->
            <div class="typing-indicator-banner" id="typingIndicatorBanner">
                <div class="typing-dots">
                    <span></span><span></span><span></span>
                </div>
                <span id="typingIndicatorText">Developer is reviewing...</span>
            </div>

            <!-- Message Input Workspace Control Bar -->
            <div class="chat-input-workspace" id="chatInputWorkspace" style="display: none;">
                
                <!-- Reply-to Banner Panel -->
                <div class="reply-target-preview" id="replyTargetPreview" style="display: none;">
                    <div class="reply-preview-details">
                        <i class="fa fas fa-reply"></i>
                        <span>Replying to message: <strong id="replyPreviewText"></strong></span>
                    </div>
                    <button class="btn-cancel-reply" id="btnCancelReply">
                        <i class="fa fas fa-times"></i>
                    </button>
                </div>

                <!-- Input Elements Row -->
                <div class="chat-input-row">
                    <!-- Dropdown/Popups Trigger buttons -->
                    <div class="chat-input-addons">
                        <!-- Custom Screen Recorder Trigger -->
                        <button class="btn-addon" id="btnScreenRecorder" title="Record Screen">
                            <i class="fa fas fa-desktop"></i>
                        </button>
                        
                        <!-- Canvas Screenshot Annotator Tool Trigger -->
                        <button class="btn-addon" id="btnOpenAnnotator" title="Annotation Screenshot">
                            <i class="fa fas fa-paint-brush"></i>
                        </button>
                        
                        <!-- Emoji Picker trigger -->
                        <button class="btn-addon" id="btnEmojiToggle" title="Add Emoji">
                            <i class="fa fas fa-smile"></i>
                        </button>
                    </div>

                    <!-- File Drag Drop Dropzone Area Wrapper -->
                    <div class="input-text-area-zone" id="inputTextAreaZone">
                        <textarea class="form-control message-text-area" id="messageTextArea" rows="1" placeholder="Type your message here... Drag & Drop files directly to upload!"></textarea>
                        
                        <!-- Hidden File Inputs -->
                        <input type="file" id="attachmentFileInput" class="hidden-file-input" style="display:none;" multiple>
                    </div>

                    <!-- Action and Recording Controls -->
                    <div class="chat-action-controls">
                        <!-- Audio/Mic Voice Recording Toggle -->
                        <button class="btn-addon btn-mic-record" id="btnMicRecord" title="Record Voice Note">
                            <i class="fa fas fa-microphone" id="micRecordIcon"></i>
                        </button>

                        <button class="btn-addon btn-file-clip" id="btnFileAttach" title="Attach Files">
                            <i class="fa fas fa-paperclip"></i>
                        </button>

                        <!-- Send Button -->
                        <button class="btn btn-send-message" id="btnSendMessage">
                            <i class="fa fas fa-paper-plane"></i>
                        </button>
                    </div>
                </div>

                <!-- Live Mic Recording Visual Panel -->
                <div class="voice-recording-overlay" id="voiceRecordingOverlay" style="display: none;">
                    <div class="record-pulse-dot"></div>
                    <div class="record-timer" id="recordTimer">00:00</div>
                    <div class="recording-animation-waves">
                        <span></span><span></span><span></span><span></span><span></span>
                    </div>
                    <button class="btn btn-danger btn-sm" id="btnCancelRecord">Cancel</button>
                    <button class="btn btn-success btn-sm" id="btnSaveRecord">Send Voice</button>
                </div>
            </div>
        </div>

        <!-- SECTION 3: RIGHT PANEL - DIAGNOSTICS & DEV TOOLS -->
        <div class="support-right-panel" id="supportRightPanel">
            
            <!-- Detail Tabs Header -->
            <div class="details-tabs-header">
                <button class="detail-tab-btn active" data-target="diagnostics-tab">
                    <i class="fa fas fa-microchip"></i> Diagnostics
                </button>
                <button class="detail-tab-btn" id="btnDevDeskTab" data-target="dev-desk-tab">
                    <i class="fa fas fa-laptop-code"></i> Developer Desk
                </button>
                <button class="detail-tab-btn" data-target="activity-tab">
                    <i class="fa fas fa-history"></i> Activity
                </button>
            </div>

            <!-- Details Content Container -->
            <div class="details-content-container">
                
                <!-- TAB 1: DIAGNOSTICS METADATA PANEL -->
                <div class="details-tab-panel active" id="diagnostics-tab">
                    <h4 class="details-panel-heading">Smart Metadata Tracking</h4>
                    <p class="details-panel-sub">Captured automatically at the time of ticket submission</p>

                    <table class="table table-bordered metadata-table">
                        <tbody>
                            <tr>
                                <td><strong>Ticket ID</strong></td>
                                <td id="metaTicketId">-</td>
                            </tr>
                            <tr>
                                <td><strong>Active Module</strong></td>
                                <td id="metaModule"><span class="badge label-info">-</span></td>
                            </tr>
                            <tr>
                                <td><strong>Page URL</strong></td>
                                <td class="meta-url-cell"><span id="metaUrl" title="">-</span></td>
                            </tr>
                            <tr>
                                <td><strong>Browser</strong></td>
                                <td id="metaBrowser">-</td>
                            </tr>
                            <tr>
                                <td><strong>OS</strong></td>
                                <td id="metaOS">-</td>
                            </tr>
                            <tr>
                                <td><strong>Device Model</strong></td>
                                <td id="metaDevice">-</td>
                            </tr>
                            <tr>
                                <td><strong>ERP Version</strong></td>
                                <td id="metaVersion">-</td>
                            </tr>
                        </tbody>
                    </table>

                    <!-- Interactive Session Replay -->
                    <div class="session-replay-widget-wrapper">
                        <div class="widget-header">
                            <h5><i class="fa fas fa-play-circle text-primary"></i> Client Action Replayer</h5>
                            <button class="btn btn-xs btn-primary" id="btnPlayReplay">Play Trail</button>
                        </div>
                        <div class="replay-scroller" id="replayActionsScroller">
                            <p class="text-muted small">No session replay logs available.</p>
                        </div>
                    </div>

                    <!-- Client Error Logs Console -->
                    <div class="error-console-panel">
                        <div class="console-header">
                            <span><i class="fa fas fa-terminal"></i> Debug Console logs</span>
                            <button class="btn-console-copy" id="btnCopyLogs" title="Copy Log trace"><i class="fa fas fa-copy"></i></button>
                        </div>
                        <pre class="console-body" id="consoleLogsBody">-- Terminal Logs Idle --</pre>
                    </div>
                </div>

                <!-- TAB 2: DEVELOPER DESK PANEL -->
                <div class="details-tab-panel" id="dev-desk-tab">
                    <h4 class="details-panel-heading">Developer Desk controls</h4>
                    <p class="details-panel-sub text-warning"><i class="fa fas fa-exclamation-triangle"></i> Restricted to Support, Developers, and Admins</p>

                    <!-- Status Changer Dropdown -->
                    <div class="form-group">
                        <label class="control-label"><strong>Ticket Status:</strong></label>
                        <select class="form-control" id="devStatusChanger">
                            <option value="open">Open</option>
                            <option value="checking">Checking</option>
                            <option value="in_progress">In Progress</option>
                            <option value="testing">Testing</option>
                            <option value="resolved">Resolved</option>
                            <option value="closed">Closed</option>
                            <option value="reopened">Reopened</option>
                        </select>
                    </div>

                    <!-- Teammate Assignment Dropdown -->
                    <div class="form-group">
                        <label class="control-label"><strong>Assigned Developer:</strong></label>
                        <select class="form-control" id="devAssignChanger">
                            <option value="">Unassigned</option>
                            @foreach($developers as $dev)
                                <option value="{{ $dev->id }}">{{ $dev->first_name }} {{ $dev->last_name }} ({{ $dev->username }})</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Tag Manager list -->
                    <div class="form-group">
                        <label class="control-label"><strong>Classification Tags:</strong></label>
                        <div class="tags-pill-editor" id="tagsPillEditor">
                            <span class="tag-pill" data-tag="Bug">Bug</span>
                            <span class="tag-pill" data-tag="Customization">Customization</span>
                            <span class="tag-pill" data-tag="Payment">Payment</span>
                            <span class="tag-pill" data-tag="GST">GST</span>
                            <span class="tag-pill" data-tag="Inventory">Inventory</span>
                            <span class="tag-pill" data-tag="Urgent">Urgent</span>
                        </div>
                    </div>

                    <!-- Private Internal Developer Notes section -->
                    <div class="developer-private-notes-panel">
                        <div class="notes-header">
                            <span><i class="fa fas fa-user-lock"></i> Private Developer Notes</span>
                            <span class="private-badge">Hidden from Client</span>
                        </div>
                        <div class="notes-history-scroller" id="notesHistoryScroller">
                            <!-- Notes loaded dynamically -->
                        </div>
                        <div class="notes-input-box">
                            <textarea class="form-control" id="privateNoteInput" rows="2" placeholder="Write private note..."></textarea>
                            <button class="btn btn-sm btn-warning btn-block" id="btnSavePrivateNote" style="margin-top: 5px;">
                                <i class="fa fas fa-save"></i> Save Private Note
                            </button>
                        </div>
                    </div>
                </div>

                <!-- TAB 3: ACTIVITY TIMELINE TRACK PANEL -->
                <div class="details-tab-panel" id="activity-tab">
                    <h4 class="details-panel-heading">Ticket Audit Log</h4>
                    <p class="details-panel-sub">Complete system action trail of ticket changes</p>

                    <!-- Activity timeline scroller track -->
                    <div class="vertical-activity-track" id="verticalActivityTrack">
                        <!-- Loaded dynamically -->
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Preloaded Sound Alerts for support system notifications -->
<audio id="success-audio" src="/audio/success.mp3" preload="auto"></audio>
<audio id="error-audio" src="/audio/error.mp3" preload="auto"></audio>
<audio id="warning-audio" src="/audio/warning.mp3" preload="auto"></audio>
</section>

<!-- ===================================================
  POPUP MODAL: CREATE SUPPORT TICKET 
=================================================== -->
<div class="modal fade" id="createTicketModal" tabindex="-1" role="dialog" aria-labelledby="createTicketModalLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content modal-support-styled">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="createTicketModalLabel"><i class="fa fas fa-headset text-primary"></i> Log New Support Request</h4>
            </div>
            <form id="createTicketForm">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="ticketTitle" class="control-label">Issue Summary / Title:*</label>
                        <input type="text" class="form-control" id="ticketTitle" required placeholder="E.g. Taxes mapping error on WooCommerce sync">
                    </div>
                    <div class="form-group">
                        <label for="ticketDescription" class="control-label">Detailed Description of Problem:*</label>
                        <textarea class="form-control" id="ticketDescription" rows="4" required placeholder="Describe what actions triggered the issue and include any explicit variables or outputs..."></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="ticketPriority" class="control-label">Severity Level / Priority:*</label>
                                <select class="form-control" id="ticketPriority">
                                    <option value="low">Low (General Query)</option>
                                    <option value="medium" selected>Medium (Standard Bug)</option>
                                    <option value="high">High (Production Blocked)</option>
                                    <option value="critical">Critical (Data Lock / Integrity Fail)</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="ticketModule" class="control-label">Active ERP Module:*</label>
                                <select class="form-control" id="ticketModule">
                                    <option value="POS Sell Screen">POS Sell Screen</option>
                                    <option value="Inventory Adjustments">Inventory Adjustments</option>
                                    <option value="WooCommerce Connection">WooCommerce Connection</option>
                                    <option value="Sales Reports">Sales Reports</option>
                                    <option value="Accounts Management">Accounts Management</option>
                                    <option value="General Settings">General Settings</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="ticketTags" class="control-label">Labels / Tags:</label>
                        <input type="text" class="form-control" id="ticketTags" placeholder="E.g. Bug, GST, Payment (comma separated)">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="btnSubmitTicket">Submit Desk Ticket</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ===================================================
  POPUP MODAL: SCREENSHOT CANVAS ANNOTATOR TOOL
=================================================== -->
<div class="modal fade" id="annotatorModal" tabindex="-1" role="dialog" aria-labelledby="annotatorModalLabel" data-backdrop="static">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content modal-annotator-styled">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="annotatorModalLabel"><i class="fa fas fa-paint-brush"></i> Interactive Screenshot Annotator</h4>
            </div>
            <div class="modal-body">
                <!-- Editor Toolbar options -->
                <div class="annotator-toolbar">
                    <div class="tool-section">
                        <button class="btn btn-tool active" data-tool="arrow" title="Draw Arrow"><i class="fa fas fa-long-arrow-alt-right"></i> Arrow</button>
                        <button class="btn btn-tool" data-tool="circle" title="Draw Circle"><i class="fa fas fa-circle-notch"></i> Circle</button>
                        <button class="btn btn-tool" data-tool="highlight" title="Highlight Area"><i class="fa fas fa-highlighter"></i> Highlight</button>
                        <button class="btn btn-tool" data-tool="text" title="Add Text"><i class="fa fas fa-font"></i> Text</button>
                    </div>
                    <div class="tool-section">
                        <label>Brush/Stroke Color:</label>
                        <input type="color" id="annotatorColor" value="#ff0000">
                    </div>
                    <div class="tool-section">
                        <button class="btn btn-sm btn-default" id="btnAnnotatorClear"><i class="fa fas fa-trash"></i> Clear</button>
                        <button class="btn btn-sm btn-default" id="btnAnnotatorUndo"><i class="fa fas fa-undo"></i> Undo</button>
                    </div>
                </div>

                <!-- File Import Zone if blank canvas -->
                <div class="annotator-upload-area" id="annotatorUploadArea">
                    <div class="drag-text-wrapper">
                        <i class="fa fas fa-file-image upload-icon"></i>
                        <h4>Upload screenshot or image to annotate</h4>
                        <p>Drag and drop a file, copy-paste (Ctrl+V), or select to load onto editing board.</p>
                        <input type="file" id="annotatorFileLoader" accept="image/*" class="form-control" style="max-width:300px;margin:15px auto;">
                        <button class="btn btn-sm btn-default" id="btnLoadSimulatedFrame">Or Load Simulated ERP Screen</button>
                    </div>
                </div>

                <!-- Editing Interactive Canvas -->
                <div class="canvas-canvas-viewport" id="canvasCanvasViewport" style="display: none;">
                    <canvas id="annotatorCanvas"></canvas>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" id="btnCancelAnnotator">Reset Board</button>
                <button type="button" class="btn btn-success" id="btnSaveAnnotation">Submit to Active Chat</button>
            </div>
        </div>
    </div>
</div>

<!-- ===================================================
  POPUP MODAL: SCREEN RECORDER PANEL
=================================================== -->
<div class="modal fade" id="screenRecorderModal" tabindex="-1" role="dialog" aria-labelledby="screenRecorderModalLabel" data-backdrop="static">
    <div class="modal-dialog" role="document">
        <div class="modal-content modal-recorder-styled">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="screenRecorderModalLabel"><i class="fa fas fa-desktop"></i> Direct Screen Recorder</h4>
            </div>
            <div class="modal-body text-center">
                <div class="screen-recorder-box">
                    <div class="recorder-icon-pulse" id="recorderIconPulse">
                        <i class="fa fas fa-video"></i>
                    </div>
                    <h3 id="recorderHeaderStatus">Ready to Capture Screen</h3>
                    <p class="text-muted">Record actions on your screen and submit as a video note to support instantly.</p>
                    
                    <div class="recorded-video-preview-wrapper" id="recordedVideoPreviewWrapper" style="display: none;">
                        <video id="recordedVideoPreview" controls style="max-width: 100%; border-radius: 8px; margin-bottom: 15px; border: solid 1px #ddd;"></video>
                    </div>

                    <div id="recorderDuration" style="font-size: 28px; font-weight: bold; margin: 15px 0; color: #ff3c3c; display: none;">00:00</div>
                    
                    <div class="recorder-controls">
                        <button class="btn btn-primary btn-lg" id="btnStartScreenRecord"><i class="fa fas fa-dot-circle"></i> Start Capture</button>
                        <button class="btn btn-danger btn-lg" id="btnStopScreenRecord" style="display: none;"><i class="fa fas fa-stop"></i> Stop Capture</button>
                        <button class="btn btn-success btn-lg" id="btnUploadScreenRecord" style="display: none;"><i class="fa fas fa-cloud-upload-alt"></i> Submit Video Note</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@section('css')
<!-- Embedded High-End CSS Styling system for pure responsive controls -->
<style>
:root {
    --primary-gradient: linear-gradient(135deg, #4F46E5 0%, #7C3AED 100%);
    --success-gradient: linear-gradient(135deg, #10B981 0%, #059669 100%);
    --danger-gradient: linear-gradient(135deg, #EF4444 0%, #DC2626 100%);
    --warning-gradient: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);
    --glass-bg: rgba(255, 255, 255, 0.85);
    --glass-border: rgba(226, 232, 240, 0.8);
    --font-heading: 'DM Sans', sans-serif;
    --font-body: 'Inter', sans-serif;
}

/* Page Reset & Workspace styles */
.support-system-wrapper {
    background-color: #f8fafc;
    border-radius: 16px;
    padding: 20px;
    box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05), 0 8px 10px -6px rgba(0, 0, 0, 0.05);
    margin-bottom: 30px;
    font-family: var(--font-body);
    width: 100%;
    max-width: 100%;
    overflow: hidden;
}

/* Header bar styling */
.support-header-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    padding-bottom: 20px;
    border-bottom: solid 1px #e2e8f0;
    margin-bottom: 20px;
}
.header-tag {
    background: #e0e7ff;
    color: #4338ca;
    padding: 4px 12px;
    border-radius: 50px;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    display: inline-block;
    margin-bottom: 6px;
}
.header-title {
    font-family: var(--font-heading);
    font-weight: 800;
    font-size: 26px;
    color: #0f172a;
    margin: 0;
}
.header-subtitle {
    margin: 4px 0 0 0;
    color: #64748b;
    font-size: 14px;
}

/* Simulation Switcher widget */
.simulation-role-switcher-card {
    background: #ffffff;
    border: solid 1px #e2e8f0;
    padding: 10px 15px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    gap: 12px;
    box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
}
.switcher-label {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 12px;
    color: #334155;
}
.switcher-pulse-dot {
    width: 8px;
    height: 8px;
    background-color: #10b981;
    border-radius: 50%;
    display: inline-block;
    animation: pulseGlow 1.5s infinite;
}
@keyframes pulseGlow {
    0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); }
    70% { transform: scale(1); box-shadow: 0 0 0 6px rgba(16, 185, 129, 0); }
    100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
}
.role-selector-group .role-btn {
    background-color: #f1f5f9;
    border: none;
    color: #64748b;
    font-weight: 600;
    font-size: 12px;
    padding: 6px 14px;
    transition: all 0.2s ease;
}
.role-selector-group .role-btn.active {
    background: var(--primary-gradient);
    color: white !important;
}

/* 3-Section layout structure grid - Optimized for responsive widths inside AdminLTE */
.support-grid-container {
    display: grid;
    grid-template-columns: 290px 1fr 310px;
    height: 75vh;
    background: white;
    border-radius: 16px;
    overflow: hidden;
    border: solid 1px #e2e8f0;
    max-width: 100%;
}

/* Panel Titles */
.panel-main-title {
    font-family: var(--font-heading);
    font-weight: 700;
    font-size: 18px;
    margin: 0;
    color: #0f172a;
}

/* LEFT SIDEBAR - SESSIONS list styles */
.support-left-sidebar {
    border-right: solid 1px #e2e8f0;
    display: flex;
    flex-direction: column;
    background: #f8fafc;
}
.sidebar-action-header {
    padding: 15px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.btn-create-ticket {
    background: var(--primary-gradient);
    color: white !important;
    border: none;
    font-weight: 600;
    font-size: 11px;
    padding: 6px 12px;
    border-radius: 8px;
    box-shadow: 0 4px 10px rgba(79, 70, 229, 0.2);
}
.search-box-wrapper {
    position: relative;
    margin: 0 15px 12px 15px;
}
.search-icon {
    position: absolute;
    left: 10px;
    top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
    font-size: 13px;
}
.search-input {
    padding-left: 32px !important;
    font-size: 12px;
    border-radius: 8px;
    border: solid 1px #cbd5e1;
}
.filter-tabs-wrapper {
    display: flex;
    gap: 4px;
    padding: 0 15px 10px 15px;
    overflow-x: auto;
    border-bottom: solid 1px #e2e8f0;
}
.filter-tabs-wrapper::-webkit-scrollbar { height: 4px; }
.filter-tabs-wrapper::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
.filter-tab-btn {
    background: none;
    border: none;
    color: #64748b;
    font-size: 11px;
    font-weight: 600;
    padding: 4px 10px;
    border-radius: 6px;
    white-space: nowrap;
    transition: all 0.15s ease;
}
.filter-tab-btn:hover { background: #f1f5f9; color: #334155; }
.filter-tab-btn.active { background: #e0e7ff; color: #4338ca; }

/* Scrollable Sessions List */
.tickets-list-container {
    flex-grow: 1;
    overflow-y: auto;
    padding: 10px 0;
}
.tickets-list-container::-webkit-scrollbar { width: 5px; }
.tickets-list-container::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }

/* Individual Ticket Item Card */
.ticket-item-card {
    padding: 12px 15px;
    border-bottom: solid 1px #f1f5f9;
    cursor: pointer;
    transition: all 0.2s ease;
    border-left: solid 4px transparent;
}
.ticket-item-card:hover {
    background: #f1f5f9;
}
.ticket-item-card.active {
    background: #e0e7ff50;
    border-left-color: #4F46E5;
}
.ticket-card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 4px;
}
.ticket-meta-id {
    font-family: var(--font-heading);
    font-weight: 700;
    font-size: 12px;
    color: #4F46E5;
}
.ticket-time {
    font-size: 10px;
    color: #94a3b8;
}
.ticket-title-text {
    font-weight: 600;
    font-size: 13px;
    color: #1e293b;
    margin: 0 0 6px 0;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.ticket-card-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.client-info-sub {
    font-size: 11px;
    color: #64748b;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 170px;
}
.badge-priority-low { background-color: #94a3b8; color: white; font-size: 9px; padding: 2px 6px; border-radius: 50px; text-transform: uppercase; }
.badge-priority-medium { background-color: #3b82f6; color: white; font-size: 9px; padding: 2px 6px; border-radius: 50px; text-transform: uppercase; }
.badge-priority-high { background-color: #f97316; color: white; font-size: 9px; padding: 2px 6px; border-radius: 50px; text-transform: uppercase; }
.badge-priority-critical { background-color: #ef4444; color: white; font-size: 9px; padding: 2px 6px; border-radius: 50px; text-transform: uppercase; animation: shakeCritical 0.5s infinite; }
@keyframes shakeCritical {
    0% { transform: scale(1); }
    50% { transform: scale(1.05); }
    100% { transform: scale(1); }
}
.unread-badge {
    background-color: #ef4444;
    color: white;
    font-size: 10px;
    font-weight: 700;
    padding: 2px 6px;
    border-radius: 50px;
}

/* SECTION 2: CHAT PANEL */
.support-center-chat-panel {
    display: flex;
    flex-direction: column;
    background: #ffffff;
    border-right: solid 1px #e2e8f0;
}
.active-chat-header {
    padding: 15px;
    border-bottom: solid 1px #e2e8f0;
    background: #ffffff;
}
.chat-header-flex {
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.active-ticket-id-tag {
    font-size: 11px;
    font-weight: 700;
    color: #4F46E5;
    background: #e0e7ff;
    padding: 2px 8px;
    border-radius: 50px;
    margin-right: 6px;
}
.active-ticket-title {
    font-family: var(--font-heading);
    font-weight: 700;
    font-size: 16px;
    color: #0f172a;
    margin: 4px 0 0 0;
}
.active-ticket-desc {
    margin: 4px 0 0 0;
    font-size: 12px;
    color: #64748b;
    max-height: 34px;
    overflow: hidden;
    text-overflow: ellipsis;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
}
.status-pill-badge {
    text-transform: uppercase;
    font-size: 10px;
    font-weight: 700;
    padding: 4px 10px;
    border-radius: 50px;
}
.status-open { background: #fee2e2; color: #ef4444; }
.status-checking { background: #fef3c7; color: #d97706; }
.status-in_progress { background: #e0f2fe; color: #0284c7; }
.status-testing { background: #f5f3ff; color: #7c3aed; }
.status-resolved { background: #ecfdf5; color: #059669; }
.status-closed { background: #f1f5f9; color: #64748b; }
.status-reopened { background: #fdf2f8; color: #db2777; }

/* Empty state header */
.empty-chat-header-state {
    text-align: center;
    padding: 10px 0;
}
.empty-chat-header-state h4 { color: #94a3b8; font-weight: 700; margin: 0; }
.empty-chat-header-state p { margin: 4px 0 0 0; color: #94a3b8; font-size: 12px; }

/* Chat Conversational View Scroller */
.chat-messages-scroller {
    flex-grow: 1;
    overflow-y: auto;
    padding: 20px;
    background: #f1f5f940;
    display: flex;
    flex-direction: column;
    gap: 15px;
}
.chat-messages-scroller::-webkit-scrollbar { width: 5px; }
.chat-messages-scroller::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }

/* Chat Bubble Layout styles */
.message-bubble-wrapper {
    display: flex;
    flex-direction: column;
    max-width: 75%;
}
.message-bubble-wrapper.outgoing {
    align-self: flex-end;
}
.message-bubble-wrapper.incoming {
    align-self: flex-start;
}
.message-meta-sender {
    font-size: 11px;
    font-weight: 600;
    color: #64748b;
    margin-bottom: 2px;
    padding: 0 4px;
}
.message-bubble {
    padding: 10px 14px;
    border-radius: 16px;
    font-size: 13px;
    line-height: 1.45;
    position: relative;
    box-shadow: 0 2px 4px rgba(0,0,0,0.02);
}
.message-bubble-wrapper.outgoing .message-bubble {
    background: var(--primary-gradient);
    color: white;
    border-bottom-right-radius: 2px;
}
.message-bubble-wrapper.incoming .message-bubble {
    background: #ffffff;
    color: #1e293b;
    border: solid 1px #e2e8f0;
    border-bottom-left-radius: 2px;
}

/* System bot message styles */
.message-bubble-wrapper.system-bot {
    align-self: center;
    max-width: 85%;
    margin: 10px 0;
}
.message-bubble-wrapper.system-bot .message-bubble {
    background: #f8fafc;
    border: dashed 1.5px #cbd5e1;
    color: #334155;
    border-radius: 12px;
    padding: 12px 16px;
    box-shadow: 0 4px 6px -1px rgba(0,0,0,0.02);
}

.message-timestamp-status {
    font-size: 9px;
    margin-top: 2px;
    display: flex;
    justify-content: flex-end;
    gap: 4px;
    color: #94a3b8;
}
.message-bubble-wrapper.outgoing .message-timestamp-status { color: #e2e8f0; align-self: flex-end; }

/* Media Chat rendering */
.chat-attachment-render {
    margin-top: 6px;
    border-radius: 8px;
    overflow: hidden;
    max-width: 100%;
}
.chat-image-attachment {
    max-width: 250px;
    max-height: 200px;
    object-fit: cover;
    border-radius: 8px;
    cursor: pointer;
    border: solid 1px rgba(0,0,0,0.05);
}
.chat-file-attachment-card {
    background: #f8fafc;
    border: solid 1px #cbd5e1;
    border-radius: 8px;
    padding: 8px 12px;
    display: flex;
    align-items: center;
    gap: 10px;
    text-decoration: none !important;
    color: #334155 !important;
}
.file-icon { font-size: 20px; color: #4F46E5; }
.file-info-details { display: flex; flex-direction: column; }
.file-name-text { font-weight: 600; font-size: 11px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 140px; }
.file-size-sub { font-size: 9px; color: #64748b; }

/* Replied-to Quote bubble nested */
.nested-reply-quote {
    background: rgba(0, 0, 0, 0.05);
    border-left: solid 3px rgba(0, 0, 0, 0.2);
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 11px;
    margin-bottom: 6px;
    color: inherit;
    opacity: 0.85;
}

/* Voice Note custom UI design */
.custom-audio-player-bubble {
    display: flex;
    align-items: center;
    gap: 8px;
    background: rgba(0,0,0,0.05);
    padding: 6px 12px;
    border-radius: 30px;
    margin-top: 5px;
}
.btn-audio-play-pause {
    background: white;
    border: none;
    color: #4F46E5;
    width: 28px;
    height: 28px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 2px 4px rgba(0,0,0,0.05);
}
.audio-visual-wave {
    display: flex;
    align-items: center;
    gap: 2px;
    height: 15px;
    width: 80px;
}
.audio-visual-wave span {
    display: inline-block;
    width: 2px;
    height: 5px;
    background: currentColor;
    border-radius: 4px;
}
.audio-visual-wave.playing span {
    animation: bounceAudio 0.8s infinite alternate;
}
@keyframes bounceAudio {
    0% { height: 4px; }
    100% { height: 14px; }
}
.audio-duration-tag {
    font-size: 10px;
    font-weight: 600;
}

/* Typing state alert */
.typing-indicator-banner {
    display: none;
    align-items: center;
    gap: 10px;
    padding: 6px 20px;
    background: #ffffff;
    border-top: solid 1px #f1f5f9;
}
.typing-dots span {
    width: 6px;
    height: 6px;
    background-color: #94a3b8;
    border-radius: 50%;
    display: inline-block;
    animation: typingBounce 1.4s infinite ease-in-out both;
}
.typing-dots span:nth-child(1) { animation-delay: -0.32s; }
.typing-dots span:nth-child(2) { animation-delay: -0.16s; }
@keyframes typingBounce {
    0%, 80%, 100% { transform: scale(0); }
    40% { transform: scale(1); }
}
#typingIndicatorText {
    font-size: 11px;
    color: #64748b;
    font-style: italic;
}

/* Chat Input Bar Workspace */
.chat-input-workspace {
    background: #ffffff;
    border-top: solid 1px #e2e8f0;
    padding: 12px 15px;
    position: relative;
}
.reply-target-preview {
    background: #f1f5f9;
    border-left: solid 4px #4F46E5;
    padding: 6px 12px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-top-left-radius: 8px;
    border-top-right-radius: 8px;
    margin-bottom: 8px;
}
.reply-preview-details { font-size: 11px; color: #475569; display: flex; align-items: center; gap: 6px; }
.btn-cancel-reply { background: none; border: none; color: #94a3b8; }

.chat-input-row {
    display: flex;
    align-items: center;
    gap: 10px;
}
.chat-input-addons {
    display: flex;
    gap: 4px;
}
.btn-addon {
    background: none;
    border: none;
    color: #64748b;
    font-size: 16px;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.15s ease;
}
.btn-addon:hover { background: #f1f5f9; color: #0f172a; }
.input-text-area-zone {
    flex-grow: 1;
    display: flex;
    align-items: center;
}
.message-text-area {
    width: 100% !important;
    font-size: 13px !important;
    border-radius: 20px !important;
    padding: 8px 16px !important;
    border: solid 1px #cbd5e1;
    resize: none;
    max-height: 80px;
}
.chat-action-controls {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-shrink: 0;
}
.btn-send-message {
    background: var(--primary-gradient);
    color: white !important;
    border: none;
    width: 38px;
    height: 38px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 10px rgba(79, 70, 229, 0.25);
}
.btn-mic-record:hover { color: #ef4444; background: #fee2e2; }
.btn-mic-record.recording { color: white !important; background: #ef4444 !important; animation: micPulse 1s infinite alternate; }
@keyframes micPulse {
    0% { transform: scale(1); }
    100% { transform: scale(1.1); }
}

/* Voice overlay state panel */
.voice-recording-overlay {
    background: #ffffff;
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 15px;
    padding: 10px;
    border-radius: 12px;
    z-index: 10;
}
.record-pulse-dot { width: 10px; height: 10px; background: #ef4444; border-radius: 50%; animation: blinkRed 0.8s infinite; }
@keyframes blinkRed { 0% { opacity: 0.2; } 100% { opacity: 1; } }
.record-timer { font-size: 15px; font-weight: 700; color: #334155; }
.recording-animation-waves { display: flex; align-items: center; gap: 3px; }
.recording-animation-waves span { display: inline-block; width: 3px; height: 8px; background: #ef4444; border-radius: 50px; animation: waveGrow 0.5s infinite alternate; }
.recording-animation-waves span:nth-child(2) { animation-delay: 0.1s; }
.recording-animation-waves span:nth-child(3) { animation-delay: 0.2s; }
.recording-animation-waves span:nth-child(4) { animation-delay: 0.3s; }
@keyframes waveGrow { 0% { height: 4px; } 100% { height: 16px; } }

/* SECTION 3: RIGHT PANEL */
.support-right-panel {
    background: #f8fafc;
    display: flex;
    flex-direction: column;
}
.details-tabs-header {
    display: grid;
    grid-template-columns: 1fr 1fr 1fr;
    border-bottom: solid 1px #e2e8f0;
    background: #ffffff;
}
.detail-tab-btn {
    background: none;
    border: none;
    border-bottom: solid 2.5px transparent;
    padding: 12px 5px;
    font-size: 11px;
    font-weight: 700;
    color: #64748b;
    text-align: center;
    transition: all 0.2s ease;
}
.detail-tab-btn i { margin-right: 4px; }
.detail-tab-btn:hover { color: #475569; }
.detail-tab-btn.active {
    color: #4F46E5;
    border-bottom-color: #4F46E5;
}
.details-content-container {
    flex-grow: 1;
    overflow-y: auto;
    padding: 15px;
}
.details-content-container::-webkit-scrollbar { width: 4px; }
.details-content-container::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }

.details-tab-panel {
    display: none;
}
.details-tab-panel.active {
    display: block;
}
.details-panel-heading {
    font-family: var(--font-heading);
    font-weight: 700;
    font-size: 14px;
    margin: 0 0 2px 0;
    color: #0f172a;
}
.details-panel-sub {
    font-size: 11px;
    color: #64748b;
    margin: 0 0 15px 0;
}

/* Metadata tables */
.metadata-table {
    font-size: 11px;
    background: white;
}
.metadata-table td { padding: 6px 8px !important; }
.meta-url-cell {
    max-width: 190px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

/* Console logs panels */
.error-console-panel {
    border-radius: 8px;
    overflow: hidden;
    margin-top: 15px;
    border: solid 1px #1e293b;
}
.console-header {
    background: #1e293b;
    color: #94a3b8;
    padding: 6px 10px;
    font-size: 10px;
    font-family: monospace;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.btn-console-copy { background: none; border: none; color: #94a3b8; }
.btn-console-copy:hover { color: white; }
.console-body {
    background: #0f172a;
    color: #38bdf8;
    margin: 0;
    border: none;
    border-radius: 0;
    font-family: monospace;
    font-size: 10px;
    padding: 10px;
    max-height: 120px;
    overflow-y: auto;
    white-space: pre-wrap;
}

/* Vertical activity tracks */
.vertical-activity-track {
    display: flex;
    flex-direction: column;
    position: relative;
    padding-left: 15px;
}
.vertical-activity-track::before {
    content: '';
    position: absolute;
    left: 4px;
    top: 10px;
    bottom: 10px;
    width: 2px;
    background: #e2e8f0;
}
.timeline-item-row {
    position: relative;
    padding-bottom: 15px;
}
.timeline-item-row::before {
    content: '';
    position: absolute;
    left: -15px;
    top: 4px;
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background: #cbd5e1;
    border: solid 2px #ffffff;
    box-shadow: 0 0 0 1px #e2e8f0;
    z-index: 1;
}
.timeline-item-row.active::before {
    background: #4F46E5;
    box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.15);
}
.timeline-item-title { font-size: 11px; font-weight: 700; color: #334155; }
.timeline-item-desc { font-size: 11px; color: #64748b; margin-top: 1px; }

/* Session action replay simulator styling */
.session-replay-widget-wrapper {
    background: #ffffff;
    border: solid 1px #e2e8f0;
    border-radius: 10px;
    padding: 10px 12px;
    margin-top: 15px;
}
.widget-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 8px;
}
.widget-header h5 { font-family: var(--font-heading); font-weight: 700; margin: 0; font-size: 12px; color: #334155; }
.replay-scroller {
    max-height: 110px;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.replay-step-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: #f8fafc;
    border-radius: 6px;
    padding: 5px 8px;
    font-size: 10.5px;
    border-left: solid 3px #cbd5e1;
}
.replay-step-row.playing {
    border-left-color: #10b981;
    background: #ecfdf5;
}
.replay-step-time { color: #94a3b8; font-size: 9px; }

/* Tag editor elements */
.tags-pill-editor { display: flex; flex-wrap: wrap; gap: 4px; margin-top: 4px; }
.tag-pill {
    font-size: 10px;
    font-weight: 600;
    background: #e2e8f0;
    color: #475569;
    padding: 2px 8px;
    border-radius: 50px;
    cursor: pointer;
    transition: all 0.15s ease;
}
.tag-pill.selected {
    background: #fee2e2;
    color: #ef4444;
}

/* Private team internal notes widget */
.developer-private-notes-panel {
    background: #fffbeb;
    border: solid 1px #fde68a;
    border-radius: 10px;
    padding: 12px;
    margin-top: 15px;
}
.notes-header { display: flex; justify-content: space-between; font-size: 11px; font-weight: 700; color: #b45309; border-bottom: solid 1px #fef3c7; padding-bottom: 6px; margin-bottom: 8px; }
.private-badge { background: #fef3c7; color: #b45309; padding: 1px 6px; border-radius: 4px; font-size: 9px; }
.notes-history-scroller { max-height: 120px; overflow-y: auto; display: flex; flex-direction: column; gap: 8px; margin-bottom: 10px; }
.note-item-bubble { background: #ffffff; border: solid 1px #fef3c7; border-radius: 6px; padding: 6px 8px; font-size: 11px; color: #475569; }
.note-item-meta { font-size: 9px; color: #94a3b8; text-align: right; margin-top: 2px; }

/* Modals designs */
.modal-support-styled, .modal-annotator-styled, .modal-recorder-styled {
    border-radius: 16px;
    overflow: hidden;
    border: none;
    box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25);
}
.modal-annotator-styled .modal-body { padding: 0 !important; }
.annotator-toolbar {
    background: #0f172a;
    padding: 8px 15px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    color: white;
}
.annotator-toolbar .btn-tool { background: none; border: none; color: #94a3b8; font-size: 12px; font-weight: 600; padding: 4px 10px; border-radius: 6px; }
.annotator-toolbar .btn-tool.active, .annotator-toolbar .btn-tool:hover { background: #1e293b; color: white; }
.tool-section { display: flex; align-items: center; gap: 8px; font-size: 11px; }

.annotator-upload-area {
    padding: 60px 20px;
    text-align: center;
    background: #f8fafc;
}
.upload-icon { font-size: 50px; color: #cbd5e1; margin-bottom: 15px; }
.canvas-canvas-viewport {
    background: #e2e8f0;
    padding: 20px;
    text-align: center;
    max-height: 480px;
    overflow: auto;
}
#annotatorCanvas {
    background: #ffffff;
    box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1);
    cursor: crosshair;
}

/* Screen recorder styling */
.recorder-icon-pulse {
    width: 70px;
    height: 70px;
    background-color: #fee2e2;
    color: #ef4444;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 30px;
    margin: 20px auto;
}
.recorder-icon-pulse.recording {
    background-color: #ef4444;
    color: white;
    animation: recordingBlink 1.2s infinite alternate;
}
@keyframes recordingBlink {
    0% { transform: scale(1); box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.4); }
    100% { transform: scale(1.05); box-shadow: 0 0 0 15px rgba(239, 68, 68, 0); }
}

/* Hide default scrollbars for mobile optimization */
@media (max-width: 1024px) {
    .support-grid-container {
        grid-template-columns: 240px 1fr 0px; /* Hide diagnostics sidebar */
    }
}
@media (max-width: 768px) {
    .support-grid-container {
        grid-template-columns: 1fr;
        height: auto;
    }
    .support-left-sidebar { display: none; } /* Hide list scroller on small touch screens */
}
</style>
@endsection

@section('javascript')
<script>
$(document).ready(function() {
    
    // ----------------------------------------------------
    // GLOBAL STATE VARIABLES
    // ----------------------------------------------------
    let currentRole = 'client'; // simulated active role: client, agent, developer, admin
    let activeTicketId = null; // database id of selected ticket
    let activeTicketData = null; // stores full active ticket record
    let lastFetchedTimestamp = '2000-01-01 00:00:00'; // updated after messages fetch
    let pollingIntervalTimer = null; // setInterval loop handler
    let isTyping = false; // local typing indicator simulation toggle

    // Audio mic voice recorder helpers
    let audioRecorder = null;
    let audioStream = null;
    let audioBlobs = [];
    let audioTimer = null;
    let audioSeconds = 0;

    // Screen video recorder helpers
    let screenStream = null;
    let screenRecorder = null;
    let screenBlobs = [];
    let screenTimer = null;
    let screenSeconds = 0;

    // Annotation canvas draw variables
    let drawCanvas = document.getElementById('annotatorCanvas');
    let drawCtx = drawCanvas.getContext('2d');
    let activeDrawTool = 'arrow'; // arrow, circle, highlight, text
    let activeDrawColor = '#ff0000';
    let canvasHistory = []; // for undo array states
    let canvasImgSource = null; // stores standard HTML Image element
    let drawStartPos = { x: 0, y: 0 };
    let isDrawing = false;

    // Message reply target message record
    let replyToMessageId = null;

    // Trigger Audio Sound notification helpers (using ERP public directory defaults)
    const playSuccessAlert = () => {
        try { document.getElementById('success-audio').play(); } catch(e){}
    };
    const playErrorAlert = () => {
        try { document.getElementById('error-audio').play(); } catch(e){}
    };
    const playWarningAlert = () => {
        try { document.getElementById('warning-audio').play(); } catch(e){}
    };

    // ----------------------------------------------------
    // INITIALIZATION & LOGIN ROLE CONTROLS
    // ----------------------------------------------------
    function initView() {
        applyRoleTheme(currentRole);
        loadTicketsList();
        startPolling();
    }

    // Interactive role switching simulation handler
    $('.role-btn').on('click', function() {
        $('.role-btn').removeClass('active');
        $(this).addClass('active');
        currentRole = $(this).data('role');
        
        applyRoleTheme(currentRole);
        loadTicketsList(); // Reload tickets list according to permissions
        playSuccessAlert();
    });

    // Dynamic role UI controller helper
    function applyRoleTheme(role) {
        if (role === 'client') {
            // Client View settings
            $('#btnDevDeskTab').hide();
            $('#dev-desk-tab').removeClass('active');
            $('.detail-tab-btn[data-target="diagnostics-tab"]').addClass('active');
            $('#diagnostics-tab').addClass('active');
            $('#btnOpenCreateModal').show();
        } else {
            // Developer/Agent/Admin View settings
            $('#btnDevDeskTab').show();
            $('#btnOpenCreateModal').show(); // can log on behalf or create test
        }
    }

    // ----------------------------------------------------
    // CHAT & TICKETS LOADING LOGIC
    // ----------------------------------------------------
    function loadTicketsList(filter = 'all', searchKeyword = '') {
        $.ajax({
            url: "{{ route('smart_support.polling') }}",
            type: "GET",
            data: {
                simulated_role: currentRole
            },
            success: function(res) {
                if (res.success) {
                    renderTicketsList(res.tickets, filter, searchKeyword);
                }
            }
        });
    }

    function renderTicketsList(tickets, filter, search) {
        let container = $('#ticketsListContainer');
        container.empty();

        // Apply filters
        let filtered = tickets.filter(t => {
            if (filter !== 'all' && t.status !== filter) return false;
            if (search) {
                let kw = search.toLowerCase();
                let matchId = t.ticket_id.toLowerCase().includes(kw);
                let matchTitle = t.title.toLowerCase().includes(kw);
                let matchClient = t.client_name ? t.client_name.toLowerCase().includes(kw) : false;
                let matchModule = t.module_name ? t.module_name.toLowerCase().includes(kw) : false;
                return matchId || matchTitle || matchClient || matchModule;
            }
            return true;
        });

        if (filtered.length === 0) {
            container.append(`<div class="text-center text-muted" style="padding:40px 15px;"><p>No sessions found.</p></div>`);
            return;
        }

        filtered.forEach(t => {
            let priorityBadge = `<span class="badge-priority-${t.priority}">${t.priority}</span>`;
            let unread = t.unread_count > 0 ? `<span class="unread-badge">${t.unread_count}</span>` : '';
            let activeClass = t.id == activeTicketId ? 'active' : '';

            let timeStr = moment(t.created_at).format('MMM DD, hh:mm A');

            let card = `
                <div class="ticket-item-card ${activeClass}" data-id="${t.id}">
                    <div class="ticket-card-header">
                        <span class="ticket-meta-id">${t.ticket_id}</span>
                        <span class="ticket-time">${timeStr}</span>
                    </div>
                    <h4 class="ticket-title-text" title="${t.title}">${t.title}</h4>
                    <div class="ticket-card-footer">
                        <span class="client-info-sub">${t.client_name} • ${t.company_name}</span>
                        <div style="display:flex;gap:5px;align-items:center;">
                            ${priorityBadge}
                            ${unread}
                        </div>
                    </div>
                </div>
            `;
            container.append(card);
        });
    }

    // Selecting a session from left sidebar
    $(document).on('click', '.ticket-item-card', function() {
        $('.ticket-item-card').removeClass('active');
        $(this).addClass('active');
        activeTicketId = $(this).data('id');
        
        loadTicketDetails(activeTicketId);
        loadChatMessages(activeTicketId);
        
        $('#chatInputWorkspace').show();
        playSuccessAlert();
    });

    // Fetch and display active ticket specifications
    function loadTicketDetails(id) {
        $.ajax({
            url: "{{ url('/smart-support/ticket') }}/" + id,
            type: "GET",
            success: function(res) {
                if (res.success) {
                    activeTicketData = res.ticket;
                    
                    // Render Active Header
                    renderChatHeader(res.ticket);
                    
                    // Render diagnostics
                    $('#metaTicketId').text(res.ticket.ticket_id);
                    $('#metaModule').html(`<span class="badge label-info">${res.ticket.module_name}</span>`);
                    $('#metaUrl').text(res.ticket.page_url ? res.ticket.page_url : '-').attr('title', res.ticket.page_url);
                    $('#metaBrowser').text(res.ticket.browser ?? 'Chrome Engine');
                    $('#metaOS').text(res.ticket.os ?? 'Windows');
                    $('#metaDevice').text(res.ticket.device ?? 'Desktop PC');
                    $('#metaVersion').text(res.ticket.erp_version ?? 'v3.2.1-Enterprise');

                    // Render console logs body
                    if (res.ticket.error_logs) {
                        $('#consoleLogsBody').text(res.ticket.error_logs);
                    } else {
                        $('#consoleLogsBody').text('-- Logs Clear --');
                    }

                    // Render private developer notes history
                    renderNotesHistory(res.internal_notes);

                    // Render audit log timeline track
                    renderTimelineTrack(res.timeline);

                    // Preload values for Dev inputs
                    $('#devStatusChanger').val(res.ticket.status);
                    $('#devAssignChanger').val(res.ticket.assigned_developer_id ?? '');

                    // Sync Tag Selection highlights
                    $('.tag-pill').removeClass('selected');
                    if (res.ticket.tags) {
                        let currentTags = res.ticket.tags.split(',').map(s => s.trim());
                        $('.tag-pill').each(function() {
                            let val = $(this).data('tag');
                            if (currentTags.includes(val)) {
                                $(this).addClass('selected');
                            }
                        });
                    }

                    // Preload client activity action replay list
                    loadActionReplayLogs(res.ticket.last_actions);
                }
            }
        });
    }

    function renderChatHeader(t) {
        let statusClass = `status-${t.status}`;
        let devName = t.assigned_developer_id ? `Assigned to: Developer ID ${t.assigned_developer_id}` : 'Unassigned Tech Support';
        
        let headerHtml = `
            <div class="chat-header-flex">
                <div>
                    <div>
                        <span class="active-ticket-id-tag">${t.ticket_id}</span>
                        <span class="badge ${statusClass} status-pill-badge">${t.status}</span>
                    </div>
                    <h3 class="active-ticket-title">${t.title}</h3>
                    <p class="active-ticket-desc" title="${t.description}">${t.description}</p>
                </div>
                <div class="text-right">
                    <span style="font-size:12px; font-weight:600; color:#4F46E5;"><i class="fa fas fa-user-clock"></i> ${t.client_name}</span>
                    <div style="font-size:10px; color:#64748b; margin-top:3px;">${devName}</div>
                </div>
            </div>
        `;
        $('#activeChatHeader').html(headerHtml);
    }

    function renderNotesHistory(notes) {
        let scroller = $('#notesHistoryScroller');
        scroller.empty();

        if (notes.length === 0) {
            scroller.append('<p class="text-muted small text-center" style="padding:10px 0;">No private notes yet.</p>');
            return;
        }

        notes.forEach(n => {
            let dateStr = moment(n.created_at).format('MMM DD, hh:mm A');
            scroller.append(`
                <div class="note-item-bubble">
                    <strong>${n.first_name} ${n.last_name}:</strong>
                    <span>${n.note}</span>
                    <div class="note-item-meta">${dateStr}</div>
                </div>
            `);
        });
    }

    function renderTimelineTrack(timeline) {
        let track = $('#verticalActivityTrack');
        track.empty();

        if (timeline.length === 0) {
            track.append('<p class="text-muted small">Timeline track empty.</p>');
            return;
        }

        timeline.forEach((item, index) => {
            let active = index === 0 ? 'active' : '';
            let dateStr = moment(item.created_at).format('MM/DD hh:mm A');
            
            track.append(`
                <div class="timeline-item-row ${active}">
                    <div class="timeline-item-title">${item.activity_type.toUpperCase()} • <span class="text-muted" style="font-size:9px;">${dateStr}</span></div>
                    <div class="timeline-item-desc">${item.description}</div>
                </div>
            `);
        });
    }

    function loadActionReplayLogs(actionsJson) {
        let scroller = $('#replayActionsScroller');
        scroller.empty();

        try {
            let actions = JSON.parse(actionsJson);
            if (!actions || actions.length === 0) {
                scroller.append('<p class="text-muted small">No step logs collected.</p>');
                return;
            }

            actions.forEach((step, idx) => {
                scroller.append(`
                    <div class="replay-step-row" id="replayStepRow_${idx}">
                        <span><strong>Step ${idx+1}:</strong> ${step.action} (${step.detail})</span>
                        <span class="replay-step-time">${moment(step.timestamp).format('hh:mm A')}</span>
                    </div>
                `);
            });
        } catch (e) {
            scroller.append('<p class="text-muted small">Error parsing action logs.</p>');
        }
    }

    // Session Replayer player simulation execution
    $('#btnPlayReplay').on('click', function() {
        if (!activeTicketData || !activeTicketData.last_actions) return;
        
        let actions = JSON.parse(activeTicketData.last_actions);
        let idx = 0;
        
        playWarningAlert();
        
        function playNextStep() {
            if (idx >= actions.length) {
                playSuccessAlert();
                toastr.success("Session Replayer simulation trail finished successfully!");
                $('.replay-step-row').removeClass('playing');
                return;
            }

            $('.replay-step-row').removeClass('playing');
            $(`#replayStepRow_${idx}`).addClass('playing');
            
            // Output details to console to simulate active traces
            let currentConsole = $('#consoleLogsBody').text();
            $('#consoleLogsBody').text(currentConsole + `\n[REPLAY RUNNER] Executing Action Trace Step ${idx+1}: ${actions[idx].action} on detail elements: ${actions[idx].detail}...`);
            $('#consoleLogsBody').scrollTop($('#consoleLogsBody')[0].scrollHeight);

            idx++;
            setTimeout(playNextStep, 2000);
        }

        $('#consoleLogsBody').text(`[REPLAY RUNNER] Starting simulated trace replay for support ticket ID: ${activeTicketData.ticket_id}...\n`);
        playNextStep();
    });

    // ----------------------------------------------------
    // LIVE CHAT MESSAGE DELIVERY & RENDER
    // ----------------------------------------------------
    function loadChatMessages(id) {
        $.ajax({
            url: "{{ url('/smart-support/ticket') }}/" + id + "/messages",
            type: "GET",
            success: function(res) {
                if (res.success) {
                    renderChatMessages(res.messages);
                    lastFetchedTimestamp = moment().format('YYYY-MM-DD HH:mm:ss');
                }
            }
        });
    }

    function renderChatMessages(messages) {
        let scroller = $('#chatMessagesScroller');
        scroller.empty();

        if (messages.length === 0) {
            scroller.append(`
                <div class="chat-empty-display">
                    <div class="empty-icon-bubble"><i class="fa fas fa-comments"></i></div>
                    <h3>Start the Conversation</h3>
                    <p>Enter your details and drop messages. The engineering team is ready to assist you!</p>
                </div>
            `);
            return;
        }

        messages.forEach(m => {
            let isOutgoing = m.sender_id === {{ auth()->user()->id }};
            let wrapperClass = isOutgoing ? 'outgoing' : 'incoming';
            
            // Check if System Bot message
            if (m.sender_id === 1) {
                wrapperClass = 'system-bot';
            }

            let senderName = m.sender_id === 1 ? '💻 AI Smart Agent Assistant' : `${m.first_name} ${m.last_name}`;
            
            // Time string
            let timeStr = moment(m.created_at).format('hh:mm A');
            
            // Double check unread status tick
            let checkTick = isOutgoing ? (m.is_read ? '<i class="fa fas fa-check-double text-success"></i>' : '<i class="fa fas fa-check"></i>') : '';

            // Handle Reply-To nested display
            let nestedReply = '';
            if (m.reply_to_id) {
                nestedReply = `<div class="nested-reply-quote"><i class="fa fas fa-quote-left"></i> Replying to previous context...</div>`;
            }

            // Message Body Parse Markdown
            let bodyText = m.message ? parseMarkdownText(m.message) : '';

            // Parse Attachment content
            let attachmentContent = '';
            if (m.file_path) {
                if (m.message_type === 'image') {
                    attachmentContent = `<div class="chat-attachment-render"><img src="${m.file_path}" class="chat-image-attachment" alt="screenshot"></div>`;
                } else if (m.message_type === 'voice') {
                    attachmentContent = `
                        <div class="custom-audio-player-bubble">
                            <button class="btn-audio-play-pause" data-src="${m.file_path}"><i class="fa fas fa-play"></i></button>
                            <div class="audio-visual-wave">
                                <span></span><span></span><span></span><span></span><span></span><span></span><span></span>
                            </div>
                            <span class="audio-duration-tag">Voice note • ${m.file_size}</span>
                        </div>
                    `;
                } else {
                    attachmentContent = `
                        <div class="chat-attachment-render">
                            <a href="${m.file_path}" target="_blank" class="chat-file-attachment-card">
                                <i class="fa fas fa-file-alt file-icon"></i>
                                <div class="file-info-details">
                                    <span class="file-name-text" title="${m.file_name}">${m.file_name}</span>
                                    <span class="file-size-sub">${m.file_size}</span>
                                </div>
                            </a>
                        </div>
                    `;
                }
            }

            let bubble = `
                <div class="message-bubble-wrapper ${wrapperClass}" data-msg-id="${m.id}">
                    <span class="message-meta-sender">${senderName}</span>
                    <div class="message-bubble">
                        ${nestedReply}
                        <div class="message-text-body">${bodyText}</div>
                        ${attachmentContent}
                        <div class="message-timestamp-status">
                            <span>${timeStr}</span>
                            <span>${checkTick}</span>
                        </div>
                    </div>
                </div>
            `;
            scroller.append(bubble);
        });

        // Scroll scroller container to bottom
        scroller.scrollTop(scroller[0].scrollHeight);
    }

    // Helper to format basic bold/italics
    function parseMarkdownText(text) {
        let parsed = text
            .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
            .replace(/\*(.*?)\*/g, '<em>$1</em>')
            .replace(/\n/g, '<br>');
        return parsed;
    }

    // Handle Inline custom audio plays
    $(document).on('click', '.btn-audio-play-pause', function() {
        let btn = $(this);
        let src = btn.data('src');
        let icon = btn.find('i');
        let wave = btn.next('.audio-visual-wave');

        // Create virtual audio element if none
        if (!window.activeAudioPlayer) {
            window.activeAudioPlayer = new Audio();
        }

        if (window.activeAudioPlayer.src.includes(src) && !window.activeAudioPlayer.paused) {
            // Pause
            window.activeAudioPlayer.pause();
            icon.removeClass('fa-pause').addClass('fa-play');
            wave.removeClass('playing');
        } else {
            // Play
            $('.btn-audio-play-pause i').removeClass('fa-pause').addClass('fa-play');
            $('.audio-visual-wave').removeClass('playing');

            window.activeAudioPlayer.src = src;
            window.activeAudioPlayer.play();
            icon.removeClass('fa-play').addClass('fa-pause');
            wave.addClass('playing');

            window.activeAudioPlayer.onended = function() {
                icon.removeClass('fa-pause').addClass('fa-play');
                wave.removeClass('playing');
            };
        }
    });

    // ----------------------------------------------------
    // SENDING MESSAGE ACTION HANDLERS
    // ----------------------------------------------------
    $('#btnSendMessage').on('click', function() {
        submitChatMessage();
    });

    $('#messageTextArea').on('keypress', function(e) {
        if (e.which === 13 && !e.shiftKey) {
            e.preventDefault();
            submitChatMessage();
        }
    });

    function submitChatMessage() {
        let text = $('#messageTextArea').val().trim();
        if (text === '' && !replyToMessageId) return;

        let formData = new FormData();
        formData.append('message', text);
        formData.append('sender_role', currentRole);
        if (replyToMessageId) {
            formData.append('reply_to_id', replyToMessageId);
        }

        $.ajax({
            url: "{{ url('/smart-support/ticket') }}/" + activeTicketId + "/message",
            type: "POST",
            data: formData,
            contentType: false,
            processData: false,
            success: function(res) {
                if (res.success) {
                    $('#messageTextArea').val('');
                    cancelReplyQuote();
                    loadChatMessages(activeTicketId);
                    playSuccessAlert();
                }
            }
        });
    }

    // Message quote replies
    $(document).on('dblclick', '.message-bubble', function() {
        let wrapper = $(this).closest('.message-bubble-wrapper');
        let sender = wrapper.find('.message-meta-sender').text();
        let body = $(this).find('.message-text-body').text();
        replyToMessageId = wrapper.data('msg-id');

        $('#replyPreviewText').text(`${sender}: "${body.slice(0, 30)}..."`);
        $('#replyTargetPreview').show();
        $('#messageTextArea').focus();
    });

    $('#btnCancelReply').on('click', function() {
        cancelReplyQuote();
    });

    function cancelReplyQuote() {
        replyToMessageId = null;
        $('#replyTargetPreview').hide();
    }

    // ----------------------------------------------------
    // TICKETS CREATION FORM LOGIC
    // ----------------------------------------------------
    $('#createTicketForm').on('submit', function(e) {
        e.preventDefault();
        
        let data = {
            title: $('#ticketTitle').val(),
            description: $('#ticketDescription').val(),
            priority: $('#ticketPriority').val(),
            module_name: $('#ticketModule').val(),
            tags: $('#ticketTags').val(),
            page_url: window.location.href
        };

        $('#btnSubmitTicket').prop('disabled', true).text('Logging in tracker...');

        $.ajax({
            url: "{{ route('smart_support.ticket.store') }}",
            type: "POST",
            data: data,
            success: function(res) {
                $('#btnSubmitTicket').prop('disabled', false).text('Submit Desk Ticket');
                if (res.success) {
                    $('#createTicketModal').modal('hide');
                    $('#createTicketForm')[0].reset();
                    toastr.success("Ticket successfully registered inside ERP Intelligent tracker!");
                    
                    activeTicketId = res.ticket_id;
                    loadTicketsList();
                    loadTicketDetails(activeTicketId);
                    loadChatMessages(activeTicketId);
                    $('#chatInputWorkspace').show();
                    playSuccessAlert();
                }
            },
            error: function(err) {
                $('#btnSubmitTicket').prop('disabled', false).text('Submit Desk Ticket');
                toastr.error("Submission failed. Review variables requirements.");
                playErrorAlert();
            }
        });
    });

    // ----------------------------------------------------
    // ATTACHMENT DRAG & DROP & CLIPS ACTIONS
    // ----------------------------------------------------
    $('#btnFileAttach').on('click', function() {
        $('#attachmentFileInput').click();
    });

    $('#attachmentFileInput').on('change', function() {
        let files = this.files;
        if (files.length === 0) return;

        let formData = new FormData();
        formData.append('file', files[0]);
        formData.append('sender_role', currentRole);

        toastr.info("Uploading selected attachment to Support desk...");

        $.ajax({
            url: "{{ url('/smart-support/ticket') }}/" + activeTicketId + "/message",
            type: "POST",
            data: formData,
            contentType: false,
            processData: false,
            success: function(res) {
                if (res.success) {
                    loadChatMessages(activeTicketId);
                    toastr.success("Attachment successfully linked to ticket.");
                    playSuccessAlert();
                }
            }
        });
    });

    // Drag Drop event binders
    let dragZone = document.getElementById('inputTextAreaZone');
    if (dragZone) {
        dragZone.addEventListener('dragover', function(e) {
            e.preventDefault();
            $(this).css('background', '#f1f5f9');
        });
        dragZone.addEventListener('dragleave', function(e) {
            e.preventDefault();
            $(this).css('background', 'none');
        });
        dragZone.addEventListener('drop', function(e) {
            e.preventDefault();
            $(this).css('background', 'none');

            let files = e.dataTransfer.files;
            if (files.length > 0) {
                let formData = new FormData();
                formData.append('file', files[0]);
                formData.append('sender_role', currentRole);

                toastr.info("Uploading dropped attachment to Support desk...");
                $.ajax({
                    url: "{{ url('/smart-support/ticket') }}/" + activeTicketId + "/message",
                    type: "POST",
                    data: formData,
                    contentType: false,
                    processData: false,
                    success: function(res) {
                        if (res.success) {
                            loadChatMessages(activeTicketId);
                            toastr.success("Dropped file linked!");
                            playSuccessAlert();
                        }
                    }
                });
            }
        });
    }

    // ----------------------------------------------------
    // INLINE MIC VOICE NOTE CAPTURE
    // ----------------------------------------------------
    $('#btnMicRecord').on('click', function() {
        if ($(this).hasClass('recording')) {
            // Already recording, stop and prompt save
            stopAudioRecording(true);
        } else {
            // Start recording
            startAudioRecording();
        }
    });

    $('#btnCancelRecord').on('click', function() {
        stopAudioRecording(false);
    });

    $('#btnSaveRecord').on('click', function() {
        stopAudioRecording(true);
    });

    function startAudioRecording() {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            toastr.error("Your browser doesn't support mic audio recording.");
            return;
        }

        navigator.mediaDevices.getUserMedia({ audio: true })
            .then(stream => {
                audioStream = stream;
                audioRecorder = new MediaRecorder(stream);
                audioBlobs = [];

                audioRecorder.ondataavailable = function(e) {
                    audioBlobs.push(e.data);
                };

                audioRecorder.start();
                
                $('#btnMicRecord').addClass('recording');
                $('#voiceRecordingOverlay').show();

                // Timer ticker
                audioSeconds = 0;
                $('#recordTimer').text("00:00");
                audioTimer = setInterval(() => {
                    audioSeconds++;
                    let mins = String(Math.floor(audioSeconds / 60)).padStart(2, '0');
                    let secs = String(audioSeconds % 60).padStart(2, '0');
                    $('#recordTimer').text(`${mins}:${secs}`);
                }, 1000);

                playWarningAlert();
            })
            .catch(err => {
                toastr.error("Mic access denied or unavailable.");
            });
    }

    function stopAudioRecording(shouldSave) {
        if (!audioRecorder) return;

        clearInterval(audioTimer);
        audioRecorder.stop();
        audioStream.getTracks().forEach(track => track.stop());

        $('#btnMicRecord').removeClass('recording');
        $('#voiceRecordingOverlay').hide();

        if (shouldSave) {
            audioRecorder.onstop = function() {
                let audioBlob = new Blob(audioBlobs, { type: 'audio/webm' });
                let file = new File([audioBlob], "voicenote_" + timeStamp() + ".webm", { type: 'audio/webm' });

                let formData = new FormData();
                formData.append('file', file);
                formData.append('sender_role', currentRole);
                formData.append('message_type', 'voice');

                toastr.info("Sending recorded voice note to developers...");

                $.ajax({
                    url: "{{ url('/smart-support/ticket') }}/" + activeTicketId + "/message",
                    type: "POST",
                    data: formData,
                    contentType: false,
                    processData: false,
                    success: function(res) {
                        if (res.success) {
                            loadChatMessages(activeTicketId);
                            toastr.success("Voice note sent successfully!");
                            playSuccessAlert();
                        }
                    }
                });
            };
        }

        audioRecorder = null;
    }

    function timeStamp() {
        return Math.floor(Date.now() / 1000);
    }

    // ----------------------------------------------------
    // INLINE DIRECT SCREEN VIDEO RECORD
    // ----------------------------------------------------
    $('#btnScreenRecorder').on('click', function() {
        $('#screenRecorderModal').modal('show');
    });

    $('#btnStartScreenRecord').on('click', function() {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getDisplayMedia) {
            toastr.error("Browser screen capture display sharing is unsupported.");
            return;
        }

        navigator.mediaDevices.getDisplayMedia({ video: true, audio: true })
            .then(stream => {
                screenStream = stream;
                screenRecorder = new MediaRecorder(stream);
                screenBlobs = [];

                screenRecorder.ondataavailable = function(e) {
                    screenBlobs.push(e.data);
                };

                screenRecorder.start();

                $('#recorderIconPulse').addClass('recording');
                $('#btnStartScreenRecord').hide();
                $('#btnStopScreenRecord').show();
                $('#recorderHeaderStatus').text("Screen Record running...");
                
                // Show duration timer
                screenSeconds = 0;
                $('#recorderDuration').text("00:00").show();
                screenTimer = setInterval(() => {
                    screenSeconds++;
                    let mins = String(Math.floor(screenSeconds / 60)).padStart(2, '0');
                    let secs = String(screenSeconds % 60).padStart(2, '0');
                    $('#recorderDuration').text(`${mins}:${secs}`);
                }, 1000);

                // Stop recording when user stops sharing via browser bar
                stream.getVideoTracks()[0].onended = function() {
                    stopScreenCaptureAndSave(true);
                };

                playWarningAlert();
            })
            .catch(err => {
                toastr.error("Screen recording selection was cancelled.");
            });
    });

    $('#btnStopScreenRecord').on('click', function() {
        stopScreenCaptureAndSave(true);
    });

    function stopScreenCaptureAndSave(save) {
        if (!screenRecorder) return;

        clearInterval(screenTimer);
        screenRecorder.stop();
        screenStream.getTracks().forEach(track => track.stop());

        $('#recorderIconPulse').removeClass('recording');
        $('#btnStopScreenRecord').hide();
        $('#btnStartScreenRecord').show();
        $('#recorderHeaderStatus').text("Capture completed");

        screenRecorder.onstop = function() {
            let videoBlob = new Blob(screenBlobs, { type: 'video/webm' });
            window.screenVideoFileUrl = URL.createObjectURL(videoBlob);
            
            // Set playback source
            $('#recordedVideoPreview').attr('src', window.screenVideoFileUrl);
            $('#recordedVideoPreviewWrapper').show();
            $('#btnUploadScreenRecord').show();

            // Store raw file globally
            window.recordedScreenVideoFile = new File([videoBlob], "screen_replay_" + timeStamp() + ".webm", { type: 'video/webm' });
        };
    }

    $('#btnUploadScreenRecord').on('click', function() {
        if (!window.recordedScreenVideoFile) return;

        let formData = new FormData();
        formData.append('file', window.recordedScreenVideoFile);
        formData.append('sender_role', currentRole);
        formData.append('message_type', 'recording');

        toastr.info("Uploading video note to support desk...");
        $('#screenRecorderModal').modal('hide');

        $.ajax({
            url: "{{ url('/smart-support/ticket') }}/" + activeTicketId + "/message",
            type: "POST",
            data: formData,
            contentType: false,
            processData: false,
            success: function(res) {
                if (res.success) {
                    loadChatMessages(activeTicketId);
                    toastr.success("Video Screen note linked!");
                    
                    // Clear references
                    window.recordedScreenVideoFile = null;
                    $('#recordedVideoPreviewWrapper').hide();
                    $('#btnUploadScreenRecord').hide();
                    playSuccessAlert();
                }
            }
        });
    });

    // ----------------------------------------------------
    // SCREENSHOT INTERACTIVE CANVAS DRAW ANNOTATOR
    // ----------------------------------------------------
    $('#btnOpenAnnotator').on('click', function() {
        $('#annotatorModal').modal('show');
    });

    $('#annotatorFileLoader').on('change', function(e) {
        let file = e.target.files[0];
        if (file) {
            let reader = new FileReader();
            reader.onload = function(event) {
                loadImgToCanvas(event.target.result);
            };
            reader.readAsDataURL(file);
        }
    });

    // Simulate standard ERP image capture
    $('#btnLoadSimulatedFrame').on('click', function() {
        let simulatedCanvasSrc = document.createElement('canvas');
        simulatedCanvasSrc.width = 800;
        simulatedCanvasSrc.height = 500;
        let sCtx = simulatedCanvasSrc.getContext('2d');
        
        // Render stylized browser panel background
        sCtx.fillStyle = '#f1f5f9';
        sCtx.fillRect(0,0, 800, 500);

        // Sidebar
        sCtx.fillStyle = '#1e293b';
        sCtx.fillRect(0,0, 180, 500);

        // Header bar
        sCtx.fillStyle = '#ffffff';
        sCtx.fillRect(180,0, 620, 60);

        // Render card content
        sCtx.fillStyle = '#ffffff';
        sCtx.fillRect(200, 80, 570, 390);

        sCtx.fillStyle = '#334155';
        sCtx.font = 'bold 20px "DM Sans"';
        sCtx.fillText("ERP System Panel (POS Sales Desk #1)", 220, 120);

        sCtx.fillStyle = '#ef4444';
        sCtx.fillRect(220, 150, 530, 260);

        sCtx.fillStyle = '#ffffff';
        sCtx.font = 'bold 16px "Inter"';
        sCtx.fillText("FATAL TRIGGER CODE: SQL_STUCK_LOCK_EXCEPTION", 250, 240);
        sCtx.fillText("TRANSACTION ID: #POS2026-9011 - PROCESS ABORTED", 250, 280);

        loadImgToCanvas(simulatedCanvasSrc.toDataURL());
    });

    function loadImgToCanvas(src) {
        canvasImgSource = new Image();
        canvasImgSource.onload = function() {
            // Set dimensions
            drawCanvas.width = canvasImgSource.width;
            drawCanvas.height = canvasImgSource.height;

            drawCtx.drawImage(canvasImgSource, 0, 0);
            
            // Show canvas viewport
            $('#annotatorUploadArea').hide();
            $('#canvasCanvasViewport').show();
            
            // Save initial state in undo
            saveCanvasState();
        };
        canvasImgSource.src = src;
    }

    // Set annotator color and tool
    $('.btn-tool').on('click', function() {
        $('.btn-tool').removeClass('active');
        $(this).addClass('active');
        activeDrawTool = $(this).data('tool');
    });

    $('#annotatorColor').on('change', function() {
        activeDrawColor = $(this).val();
    });

    function saveCanvasState() {
        canvasHistory.push(drawCanvas.toDataURL());
    }

    $('#btnAnnotatorUndo').on('click', function() {
        if (canvasHistory.length > 1) {
            canvasHistory.pop(); // remove current state
            let prevState = canvasHistory[canvasHistory.length - 1];
            
            let img = new Image();
            img.onload = function() {
                drawCtx.clearRect(0, 0, drawCanvas.width, drawCanvas.height);
                drawCtx.drawImage(img, 0, 0);
            };
            img.src = prevState;
            playWarningAlert();
        } else {
            toastr.info("Drawing board is empty.");
        }
    });

    $('#btnAnnotatorClear').on('click', function() {
        if (canvasImgSource) {
            drawCtx.clearRect(0,0, drawCanvas.width, drawCanvas.height);
            drawCtx.drawImage(canvasImgSource, 0, 0);
            canvasHistory = [];
            saveCanvasState();
            playWarningAlert();
        }
    });

    // Drawing Logic Canvas
    $('#annotatorCanvas').on('mousedown', function(e) {
        isDrawing = true;
        let rect = drawCanvas.getBoundingClientRect();
        drawStartPos.x = e.clientX - rect.left;
        drawStartPos.y = e.clientY - rect.top;
    });

    $('#annotatorCanvas').on('mouseup', function(e) {
        if (!isDrawing) return;
        isDrawing = false;

        let rect = drawCanvas.getBoundingClientRect();
        let endX = e.clientX - rect.left;
        let endY = e.clientY - rect.top;

        drawCtx.strokeStyle = activeDrawColor;
        drawCtx.lineWidth = 4;
        drawCtx.fillStyle = activeDrawColor;

        if (activeDrawTool === 'arrow') {
            drawArrow(drawStartPos.x, drawStartPos.y, endX, endY);
        } else if (activeDrawTool === 'circle') {
            let r = Math.sqrt(Math.pow(endX - drawStartPos.x, 2) + Math.pow(endY - drawStartPos.y, 2));
            drawCtx.beginPath();
            drawCtx.arc(drawStartPos.x, drawStartPos.y, r, 0, 2 * Math.PI);
            drawCtx.stroke();
        } else if (activeDrawTool === 'highlight') {
            // Translucent highlighter rect
            drawCtx.fillStyle = hexToRgba(activeDrawColor, 0.4);
            drawCtx.fillRect(drawStartPos.x, drawStartPos.y, endX - drawStartPos.x, endY - drawStartPos.y);
        } else if (activeDrawTool === 'text') {
            let textVal = prompt("Enter text annotation summary:");
            if (textVal) {
                drawCtx.font = 'bold 20px "Inter"';
                drawCtx.fillText(textVal, drawStartPos.x, drawStartPos.y);
            }
        }

        saveCanvasState();
    });

    function drawArrow(fromx, fromy, tox, toy) {
        let headlen = 15; // length of head in pixels
        let dx = tox - fromx;
        let dy = toy - fromy;
        let angle = Math.atan2(dy, dx);
        
        drawCtx.beginPath();
        drawCtx.moveTo(fromx, fromy);
        drawCtx.lineTo(tox, toy);
        drawCtx.stroke();
        
        drawCtx.beginPath();
        drawCtx.moveTo(tox, toy);
        drawCtx.lineTo(tox - headlen * Math.cos(angle - Math.PI / 6), toy - headlen * Math.sin(angle - Math.PI / 6));
        drawCtx.lineTo(tox - headlen * Math.cos(angle + Math.PI / 6), toy - headlen * Math.sin(angle + Math.PI / 6));
        drawCtx.closePath();
        drawCtx.fill();
    }

    function hexToRgba(hex, alpha) {
        let r = parseInt(hex.slice(1, 3), 16),
            g = parseInt(hex.slice(3, 5), 16),
            b = parseInt(hex.slice(5, 7), 16);
        return `rgba(${r}, ${g}, ${b}, ${alpha})`;
    }

    $('#btnCancelAnnotator').on('click', function() {
        $('#annotatorUploadArea').show();
        $('#canvasCanvasViewport').hide();
        canvasImgSource = null;
        canvasHistory = [];
    });

    $('#btnSaveAnnotation').on('click', function() {
        if (!canvasImgSource) return;

        let base64Img = drawCanvas.toDataURL();
        
        let formData = new FormData();
        formData.append('screenshot_base64', base64Img);
        formData.append('sender_role', currentRole);

        toastr.info("Sending annotated board screenshot to active ticket chat...");
        $('#annotatorModal').modal('hide');

        $.ajax({
            url: "{{ url('/smart-support/ticket') }}/" + activeTicketId + "/message",
            type: "POST",
            data: formData,
            contentType: false,
            processData: false,
            success: function(res) {
                if (res.success) {
                    loadChatMessages(activeTicketId);
                    toastr.success("Annotated board screenshot successfully attached.");
                    
                    // Reset Annotator board
                    $('#btnCancelAnnotator').click();
                    playSuccessAlert();
                }
            }
        });
    });

    // ----------------------------------------------------
    // RIGHT PANEL - DEVELOPER TOOLS DESK ACTIONS
    // ----------------------------------------------------
    $('#devStatusChanger').on('change', function() {
        let val = $(this).val();
        $.ajax({
            url: "{{ url('/smart-support/ticket') }}/" + activeTicketId + "/status",
            type: "POST",
            data: { status: val },
            success: function(res) {
                if (res.success) {
                    toastr.success(`Ticket Status successfully updated to: ${val}`);
                    loadTicketDetails(activeTicketId);
                    loadTicketsList();
                    playSuccessAlert();
                }
            }
        });
    });

    $('#devAssignChanger').on('change', function() {
        let val = $(this).val();
        if (val === '') return;
        
        $.ajax({
            url: "{{ url('/smart-support/ticket') }}/" + activeTicketId + "/assign",
            type: "POST",
            data: { developer_id: val },
            success: function(res) {
                if (res.success) {
                    toastr.success(`Ticket assigned to selected Developer teammate ID: ${val}`);
                    loadTicketDetails(activeTicketId);
                    playSuccessAlert();
                }
            }
        });
    });

    // Classification Tags
    $(document).on('click', '.tag-pill', function() {
        if (!activeTicketId) return;

        let pill = $(this);
        pill.toggleClass('selected');

        let selectedTags = [];
        $('.tag-pill.selected').each(function() {
            selectedTags.push($(this).data('tag'));
        });

        let tagsString = selectedTags.join(', ');

        $.ajax({
            url: "{{ url('/smart-support/ticket') }}/" + activeTicketId + "/tags",
            type: "POST",
            data: { tags: tagsString },
            success: function(res) {
                if (res.success) {
                    toastr.success("Ticket tags layout updated.");
                    loadTicketDetails(activeTicketId);
                    loadTicketsList();
                }
            }
        });
    });

    // Private Team Notes
    $('#btnSavePrivateNote').on('click', function() {
        let val = $('#privateNoteInput').val().trim();
        if (val === '') return;

        $.ajax({
            url: "{{ url('/smart-support/ticket') }}/" + activeTicketId + "/note",
            type: "POST",
            data: { note: val },
            success: function(res) {
                if (res.success) {
                    $('#privateNoteInput').val('');
                    toastr.success("Private developer note logged inside ticket desk.");
                    loadTicketDetails(activeTicketId);
                    playSuccessAlert();
                }
            }
        });
    });

    // Sidebar panel Tabs
    $('.detail-tab-btn').on('click', function() {
        $('.detail-tab-btn').removeClass('active');
        $(this).addClass('active');

        let target = $(this).data('target');
        $('.details-tab-panel').removeClass('active');
        $('#' + target).addClass('active');
    });

    // Copy terminal console logs
    $('#btnCopyLogs').on('click', function() {
        let logs = $('#consoleLogsBody').text();
        navigator.clipboard.writeText(logs).then(() => {
            toastr.success("Debug diagnostics log copied to clipboard.");
        });
    });

    // Sidebar search and tabs filter handlers
    $('#ticketSearchInput').on('keyup', function() {
        let filter = $('.filter-tab-btn.active').data('filter');
        let search = $(this).val();
        loadTicketsList(filter, search);
    });

    $('.filter-tab-btn').on('click', function() {
        $('.filter-tab-btn').removeClass('active');
        $(this).addClass('active');

        let filter = $(this).data('filter');
        let search = $('#ticketSearchInput').val();
        loadTicketsList(filter, search);
    });

    // ----------------------------------------------------
    // LONG POLLING REAL-TIME THREAD REPLIES & NOTIFICATIONS
    // ----------------------------------------------------
    function startPolling() {
        if (pollingIntervalTimer) clearInterval(pollingIntervalTimer);
        
        pollingIntervalTimer = setInterval(() => {
            const executePoll = () => {
                $.ajax({
                    url: "{{ route('smart_support.polling') }}",
                    type: "GET",
                    data: {
                        last_time: lastFetchedTimestamp,
                        active_ticket_id: activeTicketId,
                        simulated_role: currentRole
                    },
                    success: function(res) {
                        if (res.success) {
                            // 1. Sync tickets list (unread counts, status changes)
                            let activeFilter = $('.filter-tab-btn.active').data('filter');
                            let searchVal = $('#ticketSearchInput').val();
                            renderTicketsList(res.tickets, activeFilter, searchVal);

                            // 2. Render new messages to chat
                            if (res.new_messages && res.new_messages.length > 0) {
                                res.new_messages.forEach(m => {
                                    // Double check sound notification
                                    if (m.sender_id !== {{ auth()->user()->id }}) {
                                        playSuccessAlert();
                                        toastr.info(`New reply from ${m.first_name ?? 'Desk Agent'}: "${m.message ? m.message.slice(0, 30) : 'Linked file'}"`);
                                    }
                                });

                                loadChatMessages(activeTicketId);
                            }

                            // Sync server time
                            lastFetchedTimestamp = res.server_time;
                        }
                    }
                });
            };

            if (typeof Pace !== 'undefined' && typeof Pace.ignore === 'function') {
                Pace.ignore(executePoll);
            } else {
                executePoll();
            }
        }, 2500); // Polls every 2.5s for realistic instant feel
    }

    // Initialize View Workspace
    initView();
});
</script>
@endsection
