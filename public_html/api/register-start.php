<?php
/**
 * ModaBelle MX - Inicio de Registro
 * 
 * POST /api/register-start.php
 * Body: { "name": "...", "email": "...", "password": "...", "phone": "..." }
 * 
 * Genera un código de 6 dígitos, lo guarda hasheado en pending_users
 * y lo envía por correo al usuario.
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/mailer.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  jsonResponse(['error' => 'Método no permitido.'], 405);
}

$body = getJsonBody();
$name     = trim($body['name'] ?? '');
$email    = trim(strtolower($body['email'] ?? ''));
$password = $body['password'] ?? '';
$phone    = trim($body['phone'] ?? '');

// Validaciones
if (!$name || strlen($name) < 2) {
  jsonResponse(['error' => 'El nombre es obligatorio (mínimo 2 caracteres).'], 400);
}

if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
  jsonResponse(['error' => 'Correo electrónico no válido.'], 400);
}

if (!$password || strlen($password) < 6) {
  jsonResponse(['error' => 'La contraseña debe tener al menos 6 caracteres.'], 400);
}

// Verificar que el email no exista ya en usuarios confirmados
$stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
$stmt->execute([$email]);
if ($stmt->fetch()) {
  jsonResponse(['error' => 'Ya existe una cuenta con este correo electrónico.'], 409);
}

// Generar código de 6 dígitos
$code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
$codeHash = password_hash($code, PASSWORD_DEFAULT);
$passwordHash = password_hash($password, PASSWORD_DEFAULT);
$expiresAt = date('Y-m-d H:i:s', strtotime("+{$config['code_expiry_minutes']} minutes"));

// Insertar o actualizar en pending_users (si ya estaba pendiente, actualizar)
$stmt = $pdo->prepare('SELECT id FROM pending_users WHERE email = ?');
$stmt->execute([$email]);
$existing = $stmt->fetch();

if ($existing) {
  $stmt = $pdo->prepare('
    UPDATE pending_users 
    SET name = ?, password_hash = ?, phone = ?, verification_code_hash = ?, 
        attempts = 0, resend_count = 0, expires_at = ?, created_at = NOW()
    WHERE email = ?
  ');
  $stmt->execute([$name, $passwordHash, $phone, $codeHash, $expiresAt, $email]);
} else {
  $stmt = $pdo->prepare('
    INSERT INTO pending_users (name, email, password_hash, phone, verification_code_hash, expires_at)
    VALUES (?, ?, ?, ?, ?, ?)
  ');
  $stmt->execute([$name, $email, $passwordHash, $phone, $codeHash, $expiresAt]);
}

// Enviar correo con el código
$sent = sendVerificationCode($email, $name, $code);

if (!$sent) {
  jsonResponse(['error' => 'No se pudo enviar el correo de verificación. Intenta de nuevo.'], 500);
}

jsonResponse([
  'ok'      => true,
  'message' => 'Código de verificación enviado a tu correo.',
  'email'   => $email,
]);
