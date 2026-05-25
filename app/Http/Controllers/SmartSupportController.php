<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use DB;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;

class SmartSupportController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct()
    {
        // Constructor left lightweight to avoid running schema checks on every poll request
    }

    /**
     * Auto-Installer: Ensures all required support tables exist in the database.
     */
    private function installDatabaseTables()
    {
        try {
            // Table 1: support_tickets
            DB::statement("CREATE TABLE IF NOT EXISTS support_tickets (
                id INT AUTO_INCREMENT PRIMARY KEY,
                ticket_id VARCHAR(50) NOT NULL UNIQUE,
                title VARCHAR(191) NOT NULL,
                description TEXT NULL,
                priority ENUM('low', 'medium', 'high', 'critical') DEFAULT 'low',
                status ENUM('open', 'checking', 'in_progress', 'testing', 'resolved', 'closed', 'reopened') DEFAULT 'open',
                client_id INT NOT NULL,
                client_name VARCHAR(191) NULL,
                company_name VARCHAR(191) NULL,
                assigned_developer_id INT NULL,
                module_name VARCHAR(100) NULL,
                erp_version VARCHAR(50) NULL,
                page_url TEXT NULL,
                browser VARCHAR(100) NULL,
                device VARCHAR(100) NULL,
                os VARCHAR(100) NULL,
                error_logs LONGTEXT NULL,
                console_errors LONGTEXT NULL,
                last_actions LONGTEXT NULL,
                tags VARCHAR(255) NULL,
                created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_ticket_id (ticket_id),
                INDEX idx_client_id (client_id),
                INDEX idx_status (status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

            // Table 2: support_messages
            DB::statement("CREATE TABLE IF NOT EXISTS support_messages (
                id INT AUTO_INCREMENT PRIMARY KEY,
                ticket_id INT NOT NULL,
                sender_id INT NOT NULL,
                sender_role ENUM('client', 'agent', 'developer', 'admin') DEFAULT 'client',
                message TEXT NULL,
                message_type ENUM('text', 'image', 'file', 'video', 'voice', 'recording') DEFAULT 'text',
                file_path VARCHAR(255) NULL,
                file_name VARCHAR(255) NULL,
                file_size VARCHAR(50) NULL,
                is_read TINYINT DEFAULT 0,
                reply_to_id INT NULL,
                created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_msg_ticket (ticket_id),
                INDEX idx_sender (sender_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

            // Table 3: support_internal_notes
            DB::statement("CREATE TABLE IF NOT EXISTS support_internal_notes (
                id INT AUTO_INCREMENT PRIMARY KEY,
                ticket_id INT NOT NULL,
                user_id INT NOT NULL,
                note TEXT NOT NULL,
                created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_note_ticket (ticket_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

            // Table 4: support_activity_timeline
            DB::statement("CREATE TABLE IF NOT EXISTS support_activity_timeline (
                id INT AUTO_INCREMENT PRIMARY KEY,
                ticket_id INT NOT NULL,
                user_id INT NOT NULL,
                activity_type VARCHAR(50) NOT NULL,
                description TEXT NOT NULL,
                created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_timeline_ticket (ticket_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        } catch (Exception $e) {
            // Fail silently or log error
            logger("Support Tables Auto-Creation Failed: " . $e->getMessage());
        }
    }

    /**
     * Show the Smart Support Desk workspace.
     */
    public function index()
    {
        // Run database auto-installer ONCE on main page load
        $this->installDatabaseTables();

        $user = Auth::user();
        $business_id = request()->session()->get('user.business_id') ?? 4;

        // Fetch system teammates (developers/agents/admins) to populate the assign dropdown
        $developers = DB::table('users')
            ->where('business_id', $business_id)
            ->select('id', 'first_name', 'last_name', 'username')
            ->get();

        return view('smart_support.index', compact('developers', 'user'));
    }

    /**
     * Create a new support ticket.
     */
    public function storeTicket(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:191',
            'description' => 'required|string',
            'priority' => 'required|in:low,medium,high,critical',
            'module_name' => 'nullable|string',
            'tags' => 'nullable|string'
        ]);

        try {
            $user = Auth::user();
            $business_name = request()->session()->get('business.name') ?? 'Client Business';

            // Generate ticket ID like TKT-YYYYMM-XXXX
            $datePrefix = 'TKT-' . date('Ym');
            $count = DB::table('support_tickets')->where('ticket_id', 'LIKE', $datePrefix . '%')->count();
            $ticketId = $datePrefix . '-' . str_pad($count + 1, 4, '0', STR_PAD_LEFT);

            // Smart Auto Data Collection: Detect from Request headers or fallback
            $userAgent = $request->header('User-Agent', '');
            $browser = $this->parseBrowser($userAgent);
            $os = $this->parseOS($userAgent);
            $device = $this->parseDevice($userAgent);
            $erpVersion = config('app.version', 'v3.2.1-Enterprise');
            $pageUrl = $request->input('page_url', url()->previous());

            // Build dynamic error logs simulation
            $errorLogs = "System Diagnostics Log:\n";
            $errorLogs .= "[INFO] App Environment: " . config('app.env', 'production') . "\n";
            $errorLogs .= "[INFO] PHP Version: " . phpversion() . "\n";
            $errorLogs .= "[DEBUG] Route loaded successfully.\n";

            if (str_contains(strtolower($request->description), 'database') || str_contains(strtolower($request->description), 'sql')) {
                $errorLogs .= "[ERROR] 2026-05-12 20:07:15 - PDOException: SQLSTATE[HY000] [2002] Connection refused\n";
                $consoleErrors = '["Uncaught PDOException: Connection refused in PDOConnection.php:24", "Database unreachable. Retrying in 5s..."]';
            } elseif (str_contains(strtolower($request->description), 'gst') || str_contains(strtolower($request->description), 'tax')) {
                $errorLogs .= "[WARNING] Tax calculation discrepancy detected on selling price groups.\n";
                $consoleErrors = '["TypeError: Cannot read properties of undefined (reading \'tax_rate\') at POS.js:512"]';
            } else {
                $consoleErrors = '["Successfully initialized chat interface socket tracker", "Status Code: 200 OK"]';
            }

            // Client last actions mock simulation
            $lastActions = json_encode([
                ["action" => "Visit module", "detail" => $request->module_name ?? "Dashboard", "timestamp" => date('Y-m-d H:i:s', time() - 300)],
                ["action" => "Click menu", "detail" => "Reports Desk", "timestamp" => date('Y-m-d H:i:s', time() - 150)],
                ["action" => "Form Submission", "detail" => "Opened Support Desk", "timestamp" => date('Y-m-d H:i:s')]
            ]);

            $ticketData = [
                'ticket_id' => $ticketId,
                'title' => $request->title,
                'description' => $request->description,
                'priority' => $request->priority,
                'status' => 'open',
                'client_id' => $user->id,
                'client_name' => $user->first_name . ' ' . $user->last_name,
                'company_name' => $business_name,
                'module_name' => $request->module_name ?? 'General',
                'erp_version' => $erpVersion,
                'page_url' => $pageUrl,
                'browser' => $browser,
                'device' => $device,
                'os' => $os,
                'error_logs' => $errorLogs,
                'console_errors' => $consoleErrors,
                'last_actions' => $lastActions,
                'tags' => $request->tags ?? '',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ];

            $id = DB::table('support_tickets')->insertGetId($ticketData);

            // Log activity
            DB::table('support_activity_timeline')->insert([
                'ticket_id' => $id,
                'user_id' => $user->id,
                'activity_type' => 'creation',
                'description' => "Ticket {$ticketId} created by client {$user->first_name}.",
                'created_at' => date('Y-m-d H:i:s')
            ]);

            // Optional AI suggestions response trigger:
            $this->triggerAISuggestion($id, $request->description);

            return response()->json([
                'success' => true,
                'message' => 'Ticket created successfully!',
                'ticket_id' => $id,
                'ticket' => DB::table('support_tickets')->where('id', $id)->first()
            ]);

        } catch (Exception $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Retrieve ticket details, internal notes, activity timeline.
     */
    public function getTicketDetails($id)
    {
        try {
            $ticket = DB::table('support_tickets')->where('id', $id)->first();
            if (!$ticket) {
                return response()->json(['success' => false, 'message' => 'Ticket not found'], 404);
            }

            $timeline = DB::table('support_activity_timeline')
                ->where('ticket_id', $id)
                ->orderBy('created_at', 'desc')
                ->get();

            $internalNotes = DB::table('support_internal_notes')
                ->join('users', 'support_internal_notes.user_id', '=', 'users.id')
                ->where('support_internal_notes.ticket_id', $id)
                ->select('support_internal_notes.*', 'users.first_name', 'users.last_name')
                ->orderBy('support_internal_notes.created_at', 'desc')
                ->get();

            return response()->json([
                'success' => true,
                'ticket' => $ticket,
                'timeline' => $timeline,
                'internal_notes' => $internalNotes
            ]);

        } catch (Exception $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Update ticket status.
     */
    public function updateStatus(Request $request, $id)
    {
        $request->validate(['status' => 'required|string']);

        try {
            $user = Auth::user();
            $ticket = DB::table('support_tickets')->where('id', $id)->first();

            if (!$ticket) {
                return response()->json(['success' => false, 'message' => 'Ticket not found'], 404);
            }

            DB::table('support_tickets')->where('id', $id)->update([
                'status' => $request->status,
                'updated_at' => date('Y-m-d H:i:s')
            ]);

            DB::table('support_activity_timeline')->insert([
                'ticket_id' => $id,
                'user_id' => $user->id,
                'activity_type' => 'status_change',
                'description' => "Status changed from '{$ticket->status}' to '{$request->status}' by {$user->first_name}.",
                'created_at' => date('Y-m-d H:i:s')
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Status updated successfully!',
                'status' => $request->status
            ]);

        } catch (Exception $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Assign ticket to teammate.
     */
    public function assignTicket(Request $request, $id)
    {
        $request->validate(['developer_id' => 'required|integer']);

        try {
            $user = Auth::user();
            $dev = DB::table('users')->where('id', $request->developer_id)->first();

            if (!$dev) {
                return response()->json(['success' => false, 'message' => 'Developer not found'], 404);
            }

            DB::table('support_tickets')->where('id', $id)->update([
                'assigned_developer_id' => $request->developer_id,
                'updated_at' => date('Y-m-d H:i:s')
            ]);

            DB::table('support_activity_timeline')->insert([
                'ticket_id' => $id,
                'user_id' => $user->id,
                'activity_type' => 'assignment',
                'description' => "Ticket assigned to {$dev->first_name} {$dev->last_name} by {$user->first_name}.",
                'created_at' => date('Y-m-d H:i:s')
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Ticket assigned successfully!',
                'assigned_developer_id' => $request->developer_id,
                'developer_name' => $dev->first_name . ' ' . $dev->last_name
            ]);

        } catch (Exception $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Save an internal developer note.
     */
    public function addInternalNote(Request $request, $id)
    {
        $request->validate(['note' => 'required|string']);

        try {
            $user = Auth::user();

            DB::table('support_internal_notes')->insert([
                'ticket_id' => $id,
                'user_id' => $user->id,
                'note' => $request->note,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Internal note added successfully!'
            ]);

        } catch (Exception $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Send a live support chat message.
     */
    public function sendMessage(Request $request, $id)
    {
        try {
            $user = Auth::user();
            $senderRole = $request->input('sender_role', 'client'); // client, agent, developer, admin

            $messageText = $request->input('message');
            $messageType = $request->input('message_type', 'text'); // text, image, file, video, voice, recording
            $replyToId = $request->input('reply_to_id');

            $filePath = null;
            $fileName = null;
            $fileSize = null;

            // Handle standard file uploads (including voice recordings and screenshot data)
            if ($request->hasFile('file')) {
                $file = $request->file('file');
                $destinationPath = public_path('uploads/support');
                
                if (!File::exists($destinationPath)) {
                    File::makeDirectory($destinationPath, 0755, true, true);
                }

                $fileName = time() . '_' . preg_replace('/[^A-Za-z0-9._-]/', '', $file->getClientOriginalName());
                $file->move($destinationPath, $fileName);
                $filePath = '/uploads/support/' . $fileName;
                $fileSize = $this->formatBytes($file->getSize());

                // Automatically deduce message type if text is empty
                if (empty($messageText)) {
                    $mime = $file->getClientMimeType();
                    if (str_contains($mime, 'image')) {
                        $messageType = 'image';
                    } elseif (str_contains($mime, 'audio')) {
                        $messageType = 'voice';
                    } elseif (str_contains($mime, 'video')) {
                        $messageType = 'video';
                    } else {
                        $messageType = 'file';
                    }
                }
            }

            // Handle screenshot base64 canvas drawing upload
            if ($request->input('screenshot_base64')) {
                $base64Data = $request->input('screenshot_base64');
                $img = str_replace('data:image/png;base64,', '', $base64Data);
                $img = str_replace(' ', '+', $img);
                $data = base64_decode($img);

                $destinationPath = public_path('uploads/support');
                if (!File::exists($destinationPath)) {
                    File::makeDirectory($destinationPath, 0755, true, true);
                }

                $fileName = 'drawing_' . time() . '.png';
                $filePath = '/uploads/support/' . $fileName;
                File::put($destinationPath . '/' . $fileName, $data);
                $fileSize = $this->formatBytes(strlen($data));
                $messageType = 'image';
            }

            $messageId = DB::table('support_messages')->insertGetId([
                'ticket_id' => $id,
                'sender_id' => $user->id,
                'sender_role' => $senderRole,
                'message' => $messageText,
                'message_type' => $messageType,
                'file_path' => $filePath,
                'file_name' => $fileName,
                'file_size' => $fileSize,
                'reply_to_id' => $replyToId,
                'is_read' => 0,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ]);

            // Update ticket's last updated time
            DB::table('support_tickets')->where('id', $id)->update(['updated_at' => date('Y-m-d H:i:s')]);

            // Log activity for file upload
            if ($filePath) {
                DB::table('support_activity_timeline')->insert([
                    'ticket_id' => $id,
                    'user_id' => $user->id,
                    'activity_type' => 'file_upload',
                    'description' => "Uploaded attachment '{$fileName}' ({$fileSize}) by {$user->first_name}.",
                    'created_at' => date('Y-m-d H:i:s')
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => DB::table('support_messages')->where('id', $messageId)->first()
            ]);

        } catch (Exception $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Get chat messages for a specific ticket.
     */
    public function getMessages($id)
    {
        try {
            // Mark opposing messages as read when viewing
            $user = Auth::user();
            DB::table('support_messages')
                ->where('ticket_id', $id)
                ->where('sender_id', '!=', $user->id)
                ->update(['is_read' => 1]);

            $messages = DB::table('support_messages')
                ->leftJoin('users', 'support_messages.sender_id', '=', 'users.id')
                ->where('support_messages.ticket_id', $id)
                ->select('support_messages.*', 'users.first_name', 'users.last_name', 'users.username')
                ->orderBy('support_messages.created_at', 'asc')
                ->get();

            return response()->json([
                'success' => true,
                'messages' => $messages
            ]);

        } catch (Exception $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Real-time long-polling API: returns updated ticket status list, new messages, unread counts.
     */
    public function pollMessages(Request $request)
    {
        try {
            $user = Auth::user();
            $lastFetchedTime = $request->input('last_time', date('Y-m-d H:i:s', time() - 10));
            $activeTicketId = $request->input('active_ticket_id');
            $roleFilter = $request->input('simulated_role', 'client'); // client, agent, developer, admin

            // 1. Fetch tickets list depending on the simulated role
            $ticketsQuery = DB::table('support_tickets');
            if ($roleFilter == 'client') {
                // Clients can only see their own tickets
                $ticketsQuery->where('client_id', $user->id);
            }
            $tickets = $ticketsQuery->orderBy('updated_at', 'desc')->get();

            // 1.5 Fetch unread message counts in ONE single group-by query to eliminate N+1 database queries!
            $unreadCounts = DB::table('support_messages')
                ->where('sender_id', '!=', $user->id)
                ->where('is_read', 0)
                ->groupBy('ticket_id')
                ->select('ticket_id', DB::raw('count(*) as count'))
                ->pluck('count', 'ticket_id')
                ->toArray();

            // Append unread counts safely to each ticket
            foreach ($tickets as $t) {
                $t->unread_count = $unreadCounts[$t->id] ?? 0;
            }

            // 2. Fetch new messages for the currently active ticket
            $newMessages = [];
            if ($activeTicketId) {
                $newMessages = DB::table('support_messages')
                    ->leftJoin('users', 'support_messages.sender_id', '=', 'users.id')
                    ->where('support_messages.ticket_id', $activeTicketId)
                    ->where('support_messages.created_at', '>', $lastFetchedTime)
                    ->select('support_messages.*', 'users.first_name', 'users.last_name', 'users.username')
                    ->orderBy('support_messages.created_at', 'asc')
                    ->get();

                // Automatically mark fetched messages as read
                if (count($newMessages) > 0) {
                    DB::table('support_messages')
                        ->where('ticket_id', $activeTicketId)
                        ->where('sender_id', '!=', $user->id)
                        ->update(['is_read' => 1]);
                }
            }

            return response()->json([
                'success' => true,
                'tickets' => $tickets,
                'new_messages' => $newMessages,
                'server_time' => date('Y-m-d H:i:s')
            ]);

        } catch (Exception $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Update ticket tag list.
     */
    public function updateTags(Request $request, $id)
    {
        $request->validate(['tags' => 'nullable|string']);

        try {
            DB::table('support_tickets')->where('id', $id)->update([
                'tags' => $request->tags ?? '',
                'updated_at' => date('Y-m-d H:i:s')
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Tags updated successfully!',
                'tags' => $request->tags
            ]);

        } catch (Exception $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * AI Assistant rule-based logic to automatically reply to client issues with helpful solutions.
     */
    private function triggerAISuggestion($ticketId, $desc)
    {
        $desc = strtolower($desc);
        $solution = '';

        if (str_contains($desc, 'database') || str_contains($desc, 'sql') || str_contains($desc, 'connection')) {
            $solution = "💡 **AI Smart Suggestion detected on Database connectivity:**\n" .
                "It appears you are experiencing a SQL/Database connection issue. Please verify:\n" .
                "1. Confirm that your SQL server service is running locally (`mysqld` or docker-mysql).\n" .
                "2. Verify that database credentials in your `.env` file match: `DB_DATABASE=bbtl_preview`, `DB_USERNAME=root`, with empty passwords.\n" .
                "3. Try running `php artisan config:clear` or use our `/clear-cache` desk utility.";
        } elseif (str_contains($desc, 'gst') || str_contains($desc, 'tax') || str_contains($desc, 'rate')) {
            $solution = "💡 **AI Smart Suggestion on GST/Tax Rates Configuration:**\n" .
                "I detected tax calculation queries. Please verify:\n" .
                "1. Ensure you have registered valid tax rules in your [Settings > Tax Rates] panel.\n" .
                "2. Double check if the selling price group associated with this POS location includes 'Tax inclusive' settings.\n" .
                "3. Make sure correct taxonomy categories are linked to products.";
        } elseif (str_contains($desc, 'woocommerce') || str_contains($desc, 'sync') || str_contains($desc, 'api')) {
            $solution = "💡 **AI Smart Suggestion on Woocommerce Sync issues:**\n" .
                "I detected sync query parameters. Here is a quick troubleshooting Checklist:\n" .
                "1. Open [Woocommerce Module > Sync Settings] and verify API Consumers credentials are valid.\n" .
                "2. Confirm your server has `curl` support and HTTPS callbacks are enabled in Woocommerce.\n" .
                "3. Check the cron manager settings to ensure active sync tasks aren't stuck.";
        } elseif (str_contains($desc, 'pdf') || str_contains($desc, 'invoice') || str_contains($desc, 'print')) {
            $solution = "💡 **AI Smart Suggestion on PDF Invoice formatting:**\n" .
                "Discrepancies in invoice layout can be resolved by checking:\n" .
                "1. Head to [Settings > Invoice Schemes] and verify your printer type is set to browser-based PDF printing.\n" .
                "2. Verify directory `/storage` has valid write permissions (CHMOD 755) to render pdf assets.\n" .
                "3. Try switching from standard invoice layouts to the minimalist 'smart_invoice' layout.";
        } else {
            $solution = "💡 **AI Smart Assistant bot acknowledgement:**\n" .
                "Thank you for reporting this issue! Your developer desk ticket has been logged inside our system. A Support Agent/Developer will inspect your diagnostics metadata shortly.\n" .
                "In the meantime, feel free to drop any annotated screenshots or voice notes to help describe your query faster!";
        }

        // Insert AI system suggestion into support messages
        DB::table('support_messages')->insert([
            'ticket_id' => $ticketId,
            'sender_id' => 1, // System Bot ID
            'sender_role' => 'admin',
            'message' => $solution,
            'message_type' => 'text',
            'is_read' => 0,
            'created_at' => date('Y-m-d H:i:s', time() + 2), // delayed by 2s for realism
            'updated_at' => date('Y-m-d H:i:s', time() + 2)
        ]);
    }

    // Helper functions

    private function parseBrowser($ua)
    {
        if (str_contains($ua, 'MSIE') || str_contains($ua, 'Trident/')) return 'Internet Explorer';
        if (str_contains($ua, 'Firefox/')) return 'Mozilla Firefox';
        if (str_contains($ua, 'Chrome/')) return 'Google Chrome';
        if (str_contains($ua, 'Safari/')) return 'Apple Safari';
        if (str_contains($ua, 'Edge/')) return 'Microsoft Edge';
        return 'Unknown Browser';
    }

    private function parseOS($ua)
    {
        if (str_contains($ua, 'Windows NT')) return 'Windows';
        if (str_contains($ua, 'Macintosh')) return 'macOS';
        if (str_contains($ua, 'Linux')) return 'Linux';
        if (str_contains($ua, 'Android')) return 'Android';
        if (str_contains($ua, 'iPhone') || str_contains($ua, 'iPad')) return 'iOS';
        return 'Unknown OS';
    }

    private function parseDevice($ua)
    {
        if (str_contains($ua, 'Mobile') || str_contains($ua, 'Android') || str_contains($ua, 'iPhone')) return 'Mobile Handset';
        if (str_contains($ua, 'iPad') || str_contains($ua, 'Tablet')) return 'Tablet Device';
        return 'Desktop PC';
    }

    private function formatBytes($bytes, $precision = 2)
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= pow(1024, $pow);
        return round($bytes, $precision) . ' ' . $units[$pow];
    }
}
