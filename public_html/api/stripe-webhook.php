<?php

$config = require __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

function webhookResponse(string $message, int $code = 200): void {
  http_response_code($code);
  echo $message;
  exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  webhookResponse('Metodo no permitido', 405);
}

$payload = file_get_contents('php://input');
$signature = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';
$secret = $config['stripe_webhook_secret'] ?? '';

if (!$secret || str_contains($secret, 'CAMBIA_ESTE')) {
  webhookResponse('Webhook no configurado', 500);
}

$timestamp = null;
$signatures = [];

foreach (explode(',', $signature) as $part) {
  [$key, $value] = array_pad(explode('=', trim($part), 2), 2, null);
  if ($key === 't') $timestamp = $value;
  if ($key === 'v1') $signatures[] = $value;
}

if (!$timestamp || !$signatures) {
  webhookResponse('Firma invalida', 400);
}

if (abs(time() - (int) $timestamp) > 300) {
  webhookResponse('Firma expirada', 400);
}

$expected = hash_hmac('sha256', $timestamp . '.' . $payload, $secret);
$valid = false;

foreach ($signatures as $candidate) {
  if (hash_equals($expected, $candidate)) {
    $valid = true;
    break;
  }
}

if (!$valid) {
  webhookResponse('Firma invalida', 400);
}

$event = json_decode($payload, true);

if (!is_array($event) || empty($event['type'])) {
  webhookResponse('Payload invalido', 400);
}

if ($event['type'] === 'checkout.session.completed') {
  $session = $event['data']['object'] ?? [];
  $sessionId = $session['id'] ?? '';

  if (!$sessionId) {
    webhookResponse('Sesion faltante', 400);
  }

  $stmt = $pdo->prepare('
    UPDATE orders
    SET status = ?, paid_at = NOW(), stripe_payment_intent_id = ?, customer_email = COALESCE(customer_email, ?), customer_name = COALESCE(customer_name, ?)
    WHERE stripe_session_id = ?
  ');
  $stmt->execute([
    'paid',
    $session['payment_intent'] ?? null,
    $session['customer_details']['email'] ?? null,
    $session['customer_details']['name'] ?? null,
    $sessionId,
  ]);
}

webhookResponse('ok');
