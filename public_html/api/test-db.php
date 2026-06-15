<?php
$config = require __DIR__ . '/config.php';
try {
  $pdo = new PDO(
    "mysql:host={$config['db_host']};dbname={$config['db_name']};charset=utf8mb4",
    $config['db_user'],
    $config['db_pass']
  );
  echo "Conexion OK - DB: {$config['db_name']}, User: {$config['db_user']}";
} catch (Exception $e) {
  echo "Error: " . $e->getMessage();
}
