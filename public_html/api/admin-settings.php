<?php

require_once __DIR__ . '/db.php';

requireAdmin($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
  $settings = [];
  try {
    $stmt = $pdo->query('SELECT setting_key, setting_value FROM site_settings ORDER BY setting_key ASC');
    foreach ($stmt->fetchAll() as $row) {
      $settings[$row['setting_key']] = $row['setting_value'];
    }
  } catch (Exception $e) {
    jsonResponse(['error' => 'Ejecuta la migracion primero.'], 500);
  }
  jsonResponse(['ok' => true, 'settings' => $settings]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  jsonResponse(['error' => 'Metodo no permitido.'], 405);
}

$body = getJsonBody();
$allowed = [
  'whatsapp_number',
  'instagram_url',
  'tiktok_url',
  'announcement_text',
  'hero_title',
  'hero_subtitle',
  'shipping_default_cents',
];

$stmt = $pdo->prepare('
  INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?)
  ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
');

foreach ($allowed as $key) {
  if (array_key_exists($key, $body)) {
    $stmt->execute([$key, trim((string) $body[$key])]);
  }
}

jsonResponse(['ok' => true]);
