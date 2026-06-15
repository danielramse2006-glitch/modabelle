<?php
/**
 * ModaBelle MX - Reenviar Código de Verificación
 * 
 * POST /api/resend-code.php
 * Body: { "email": "..." }
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/mailer.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  jsonResponse(['error' => 'Método no permitido.'], 405);
}

$body = getJsonBody();
$email = trim(strtolower($body['email'] ?? ''));

if (!$email) {
  jsonResponse(['error' => 'Correo electrónico requerido.'], 400);
}

// Buscar registro pendiente
$stmt = $pdo->prepare('SELECT * FROM pending_users WHERE email = ?');
$stmt->execute([$email]);
$pending = $stmt->fetch();

if (!$pending) {
  jsonResponse(['error' => 'No hay un registro pendiente con este correo.'], 404);
}

// Verificar cooldown (mínimo 60 segundos entre reenvíos)
if ($pending['last_resend_at']) {
  $lastResend = strtotime($pending['last_resend_at']);
  $elapsed = time() - $lastResend;
  if ($elapsed < $config['resend_cooldown_seconds']) {
    $wait = $config['resend_cooldown_seconds'] - $elapsed;
    jsonResponse(['error' => "Espera {$wait} segundos para reenviar."], 429);
  }
}

// Verificar límite de reenvíos por hora
if ($pending['resend_count'] >= $config['max_resends_per_hour']) {
  jsonResponse(['error' => 'Demasiados reenvíos. Intenta más tarde.'], 429);
}

// Generar nuevo código
$code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
$codeHash = password_hash($code, PASSWORD_DEFAULT);
$expiresAt = date('Y-m-d H:i:s', strtotime("+{$config['code_expiry_minutes']} minutes"));

// Actualizar registro pendiente
$stmt = $pdo->prepare('
  UPDATE pending_users 
  SET verification_code_hash = ?, attempts = 0, resend_count = resend_count + 1, 
      last_resend_at = NOW(), expires_at = ?
  WHERE id = ?
');
$stmt->execute([$codeHash, $expiresAt, $pending['id']]);

// Enviar correo
$sent = sendVerificationCode($email, $pending['name'], $code);

if (!$sent) {
  jsonResponse(['error' => 'No se pudo enviar el correo. Intenta de nuevo.'], 500);
}

jsonResponse([
  'ok'      => true,
  'message' => 'Nuevo código enviado a tu correo.',
]);
