<?php

require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
  jsonResponse(['error' => 'Metodo no permitido.'], 405);
}

if (empty($_SESSION['user_id'])) {
  jsonResponse(['user' => null], 200);
}

$stmt = $pdo->prepare('SELECT id, name, email, phone, role FROM users WHERE id = ?');
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if (!$user) {
  session_destroy();
  jsonResponse(['user' => null], 200);
}

jsonResponse([
  'user' => [
    'id' => (int) $user['id'],
    'name' => $user['name'],
    'email' => $user['email'],
    'phone' => $user['phone'],
    'role' => $user['role'] ?? 'customer',
  ],
]);
