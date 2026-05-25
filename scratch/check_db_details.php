<?php
$host = 'localhost';
$port = '3306';
$db   = 'bbtl_preview';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;port=$port;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
    echo "CONNECTED TO DATABASE!\n\n";

    echo "--- USERS & THEIR ROLES ---\n";
    $users = $pdo->query("SELECT id, username, first_name, last_name, email, business_id FROM users")->fetchAll();
    foreach ($users as $u) {
        // Get roles via spatie model_has_roles
        $stmt = $pdo->prepare("
            SELECT r.name 
            FROM roles r 
            JOIN model_has_roles mhr ON r.id = mhr.role_id 
            WHERE mhr.model_id = :user_id AND mhr.model_type = 'App\\\\User'
        ");
        $stmt->execute(['user_id' => $u['id']]);
        $roles = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        $roleList = implode(', ', $roles);
        echo "ID: {$u['id']} | Name: {$u['first_name']} {$u['last_name']} ({$u['username']}) | Email: {$u['email']} | Business: {$u['business_id']} | Roles: [{$roleList}]\n";
    }

} catch (\PDOException $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
