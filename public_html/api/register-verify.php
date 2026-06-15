<?php
/**
 * ModaBelle MX - Verificación de Código
 * 
 * POST /api/register-verify.php
 * Body: { "email": "...", "code": "123456" }
 * 
 * Valida el código, crea el usuario y lo autentica automáticamente.
 */

require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  jsonResponse(['error' => 'Método no permitido.'], 405);
}

$body = getJsonBody();
$email = trim(strtolower($body['email'] ?? ''));
$code  = trim($body['code'] ?? '');

if (!$email || !$code) {
  jsonResponse(['error' => 'Correo y código son obligatorios.'], 400);
}

if (strlen($code) !== 6) {
  jsonResponse(['error' => 'El código debe ser de 6 dígitos.'], 400);
}

// Buscar registro pendiente
$stmt = $pdo->prepare('SELECT * FROM pending_users WHERE email = ?');
$stmt->execute([$email]);
$pending = $stmt->fetch();

if (!$pending) {
  jsonResponse(['error' => 'No hay un registro pendiente con este correo.'], 404);
}

// Verificar expiración
if (strtotime($pending['expires_at']) < time()) {
  jsonResponse(['error' => 'El código ha expirado. Solicita uno nuevo.'], 410);
}

// Verificar límite de intentos
if ($pending['attempts'] >= $config['max_verify_attempts']) {
  jsonResponse(['error' => 'Demasiados intentos fallidos. Solicita un código nuevo.'], 429);
}

// Validar código
if (!password_verify($code, $pending['verification_code_hash'])) {
  // Incrementar intentos
  $stmt = $pdo->prepare('UPDATE pending_users SET attempts = attempts + 1 WHERE id = ?');
  $stmt->execute([$pending['id']]);
  
  $remaining = $config['max_verify_attempts'] - $pending['attempts'] - 1;
  jsonResponse([
    'error' => "Código incorrecto. Te quedan {$remaining} intentos.",
  ], 400);
}

// Código correcto: crear usuario
try {
  $pdo->beginTransaction();

  $stmt = $pdo->prepare('
    INSERT INTO users (name, email, password_hash, phone) 
    VALUES (?, ?, ?, ?)
  ');
  $stmt->execute([
    $pending['name'],
    $pending['email'],
    $pending['password_hash'],
    $pending['phone'],
  ]);
  $userId = $pdo->lastInsertId();

  // Eliminar registro pendiente
  $stmt = $pdo->prepare('DELETE FROM pending_users WHERE id = ?');
  $stmt->execute([$pending['id']]);

  $pdo->commit();
} catch (Exception $e) {
  $pdo->rollBack();
  jsonResponse(['error' => 'Error al crear la cuenta. Intenta de nuevo.'], 500);
}

// Iniciar sesión automática
$_SESSION['user_id'] = (int) $userId;
$_SESSION['user_name'] = $pending['name'];
$_SESSION['user_email'] = $pending['email'];
$_SESSION['user_role'] = 'customer';

jsonResponse([
  'ok'   => true,
  'message' => '¡Cuenta creada exitosamente!',
  'user' => [
    'id'    => (int) $userId,
    'name'  => $pending['name'],
    'email' => $pending['email'],
    'phone' => $pending['phone'],
    'role'  => 'customer',
  ],
]);
