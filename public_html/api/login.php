<?php
/**
 * ModaBelle MX - Inicio de Sesión
 * 
 * POST /api/login.php
 * Body: { "email": "...", "password": "..." }
 */

require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  jsonResponse(['error' => 'Método no permitido.'], 405);
}

$body = getJsonBody();
$email    = trim(strtolower($body['email'] ?? ''));
$password = $body['password'] ?? '';

if (!$email || !$password) {
  jsonResponse(['error' => 'Correo y contraseña son obligatorios.'], 400);
}

// Buscar usuario
$stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password_hash'])) {
  jsonResponse(['error' => 'Correo o contraseña incorrectos.'], 401);
}

// Iniciar sesión
$_SESSION['user_id']    = (int) $user['id'];
$_SESSION['user_name']  = $user['name'];
$_SESSION['user_email'] = $user['email'];
$_SESSION['user_role']  = $user['role'] ?? 'customer';

jsonResponse([
  'ok'   => true,
  'user' => [
    'id'    => (int) $user['id'],
    'name'  => $user['name'],
    'email' => $user['email'],
    'phone' => $user['phone'],
    'role'  => $user['role'] ?? 'customer',
  ],
]);
