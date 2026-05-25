<?php
define('LARAVEL_START', microtime(true));
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$b = App\Business::first();
if ($b) {
    $b->loyalty_settings = ["tiers" => ["Silver" => 500, "Gold" => 2000]];
    $b->save();
    echo "Updated successfully\n";
} else {
    echo "Business not found\n";
}
