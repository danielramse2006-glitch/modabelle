<?php

require_once __DIR__ . '/db.php';

$setupToken = 'MB-SETUP-2026-7a9f4d2c';

if (($_GET['token'] ?? '') !== $setupToken) {
  jsonResponse(['error' => 'Token invalido.'], 403);
}

$email = trim(strtolower($_GET['email'] ?? ''));
$password = (string) ($_GET['password'] ?? '');
$name = trim($_GET['name'] ?? 'Admin ModaBelle');
$phone = trim($_GET['phone'] ?? '');

if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
  jsonResponse(['error' => 'Email invalido.'], 400);
}

if (strlen($password) < 8) {
  jsonResponse(['error' => 'La contrasena debe tener al menos 8 caracteres.'], 400);
}

$hash = password_hash($password, PASSWORD_DEFAULT);

try {
  $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
  $stmt->execute([$email]);
  $existing = $stmt->fetch();

  if ($existing) {
    $stmt = $pdo->prepare('UPDATE users SET name = ?, phone = ?, password_hash = ?, role = ? WHERE email = ?');
    $stmt->execute([$name, $phone, $hash, 'admin', $email]);
  } else {
    $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, phone, role) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$name, $email, $hash, $phone, 'admin']);
  }
} catch (Exception $e) {
  jsonResponse(['error' => 'No se pudo crear admin. Ejecuta la migracion primero.', 'detail' => $e->getMessage()], 500);
}

jsonResponse([
  'ok' => true,
  'message' => 'Admin listo. Borra api/_create-admin.php del servidor despues de usarlo.',
  'email' => $email,
]);
