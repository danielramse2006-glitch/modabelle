<?php

require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
  jsonResponse(['error' => 'Metodo no permitido.'], 405);
}

$settings = [
  'whatsapp_number' => '522216528962',
  'instagram_url' => '',
  'tiktok_url' => '',
  'announcement_text' => 'Envio express en lotes de belleza y skincare coreano.',
  'hero_title' => 'Descubre precios de maquillaje bajos',
  'hero_subtitle' => 'Productos originales con envio express. Lotes a mayoreo y skincare coreano.',
  'shipping_default_cents' => '15000',
];

try {
  $stmt = $pdo->query('SELECT setting_key, setting_value FROM site_settings');
  foreach ($stmt->fetchAll() as $row) {
    $settings[$row['setting_key']] = $row['setting_value'];
  }
} catch (Exception $e) {
  // Defaults keep storefront alive before migration.
}

jsonResponse(['ok' => true, 'settings' => $settings]);
