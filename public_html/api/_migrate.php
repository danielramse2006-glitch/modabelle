<?php

require_once __DIR__ . '/db.php';

$setupToken = 'MB-SETUP-2026-7a9f4d2c';

if (($_GET['token'] ?? '') !== $setupToken) {
  jsonResponse(['error' => 'Token invalido.'], 403);
}

function tableExists(PDO $pdo, string $table): bool {
  $stmt = $pdo->prepare('SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
  $stmt->execute([$table]);
  return (int) $stmt->fetchColumn() > 0;
}

function columnExists(PDO $pdo, string $table, string $column): bool {
  $stmt = $pdo->prepare('SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
  $stmt->execute([$table, $column]);
  return (int) $stmt->fetchColumn() > 0;
}

function addColumnIfMissing(PDO $pdo, string $table, string $column, string $definition): void {
  if (!columnExists($pdo, $table, $column)) {
    $pdo->exec("ALTER TABLE {$table} ADD COLUMN {$column} {$definition}");
  }
}

$done = [];

try {
  if (!tableExists($pdo, 'users')) {
    $pdo->exec("
      CREATE TABLE users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(120) NOT NULL,
        email VARCHAR(190) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        phone VARCHAR(30) NULL,
        role ENUM('customer','admin') NOT NULL DEFAULT 'customer',
        stripe_customer_id VARCHAR(120) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    $done[] = 'users creada';
  } else {
    addColumnIfMissing($pdo, 'users', 'role', "ENUM('customer','admin') NOT NULL DEFAULT 'customer' AFTER phone");
    $done[] = 'users.role revisada';
  }

  if (!tableExists($pdo, 'products')) {
    $pdo->exec("
      CREATE TABLE products (
        id VARCHAR(120) PRIMARY KEY,
        title VARCHAR(190) NOT NULL,
        price_cents INT NOT NULL,
        original_price_cents INT NULL,
        description TEXT NOT NULL,
        image VARCHAR(255) NOT NULL,
        images JSON NULL,
        tag VARCHAR(80) NULL,
        category VARCHAR(80) NULL,
        rating DECIMAL(2,1) NOT NULL DEFAULT 5.0,
        reviews_count INT NOT NULL DEFAULT 0,
        stock INT NOT NULL DEFAULT 0,
        brand VARCHAR(120) NULL,
        sku VARCHAR(80) NULL,
        shipping_cents INT NULL,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        sort_order INT NOT NULL DEFAULT 100,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    $done[] = 'products creada';
  } else {
    addColumnIfMissing($pdo, 'products', 'stock', 'INT NOT NULL DEFAULT 0 AFTER reviews_count');
    addColumnIfMissing($pdo, 'products', 'brand', 'VARCHAR(120) NULL AFTER stock');
    addColumnIfMissing($pdo, 'products', 'sku', 'VARCHAR(80) NULL AFTER brand');
    addColumnIfMissing($pdo, 'products', 'shipping_cents', 'INT NULL AFTER sku');
    $done[] = 'products columnas revisadas';
  }

  if (!tableExists($pdo, 'site_settings')) {
    $pdo->exec("
      CREATE TABLE site_settings (
        setting_key VARCHAR(80) PRIMARY KEY,
        setting_value TEXT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    $done[] = 'site_settings creada';
  }

  $stmt = $pdo->prepare('
    INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?)
    ON DUPLICATE KEY UPDATE setting_key = setting_key
  ');
  foreach ([
    ['whatsapp_number', '522216528962'],
    ['instagram_url', ''],
    ['tiktok_url', ''],
    ['announcement_text', 'Envio express en lotes de belleza y skincare coreano.'],
    ['hero_title', 'Descubre precios de maquillaje bajos'],
    ['hero_subtitle', 'Productos originales con envio express. Lotes a mayoreo y skincare coreano.'],
    ['shipping_default_cents', '15000'],
  ] as $setting) {
    $stmt->execute($setting);
  }
  $done[] = 'site_settings seed revisado';

  $pdo->exec('UPDATE products SET stock = 25 WHERE stock = 0 AND is_active = 1');
  $done[] = 'stock inicial revisado';
} catch (Exception $e) {
  jsonResponse(['error' => 'Migracion fallida.', 'detail' => $e->getMessage(), 'done' => $done], 500);
}

jsonResponse(['ok' => true, 'done' => $done]);
