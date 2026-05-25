<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\AICallLog;
use App\AICallMessage;

$log = AICallLog::where('call_id', '019e4a53-edf9-7000-a04e-684d10c80f6c')->first();
if ($log) {
    echo "Call Log ID: " . $log->id . "\n";
    echo "Status: " . $log->status . "\n";
    echo "Messages Count: " . AICallMessage::where('call_log_id', $log->id)->count() . "\n";
    foreach (AICallMessage::where('call_log_id', $log->id)->get() as $msg) {
        echo "- [" . $msg->role . "]: " . substr($msg->message, 0, 50) . "...\n";
    }
} else {
    echo "Call log not found.\n";
}
