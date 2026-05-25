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
     echo "Successfully connected to DB!\n";

     // Create payment_links table
     $sql1 = "CREATE TABLE IF NOT EXISTS payment_links (
         id INT AUTO_INCREMENT PRIMARY KEY,
         token VARCHAR(100) NOT NULL UNIQUE,
         customer_id INT NOT NULL,
         total_amount DECIMAL(22, 4) DEFAULT 0.0000,
         status VARCHAR(50) DEFAULT 'Pending',
         expires_at DATETIME NOT NULL,
         created_by INT NULL,
         note TEXT NULL,
         created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
         updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
         INDEX idx_token (token),
         INDEX idx_customer (customer_id)
     ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

     $pdo->exec($sql1);
     echo "Table 'payment_links' created successfully!\n";

     // Create payment_link_items table
     $sql2 = "CREATE TABLE IF NOT EXISTS payment_link_items (
         id INT AUTO_INCREMENT PRIMARY KEY,
         payment_link_id INT NOT NULL,
         transaction_id INT NOT NULL,
         amount DECIMAL(22, 4) DEFAULT 0.0000,
         created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
         updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
         INDEX idx_pay_link (payment_link_id),
         INDEX idx_transaction (transaction_id)
     ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

     $pdo->exec($sql2);
     echo "Table 'payment_link_items' created successfully!\n";

} catch (\PDOException $e) {
     throw new \PDOException($e->getMessage(), (int)$e->getCode());
}
