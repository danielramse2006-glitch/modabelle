<?php

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/products.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  jsonResponse(['error' => 'Metodo no permitido.'], 405);
}

if (empty($config['stripe_secret_key']) || str_contains($config['stripe_secret_key'], 'CAMBIA_ESTA')) {
  jsonResponse(['error' => 'Stripe no esta configurado todavia.'], 500);
}

$body = getJsonBody();
$items = $body['items'] ?? [];

if (!is_array($items) || count($items) === 0) {
  jsonResponse(['error' => 'El carrito esta vacio.'], 400);
}

$lineItems = [];
$orderItems = [];
$totalCents = 0;

foreach ($items as $item) {
  $productId = (string) ($item['id'] ?? '');
  $quantity = (int) ($item['quantity'] ?? 0);

  $product = getCheckoutProduct($pdo, $productId);

  if (!$product || $quantity < 1 || $quantity > 20) {
    jsonResponse(['error' => 'Producto o cantidad no valida.'], 400);
  }

  $totalCents += $product['price'] * $quantity;

  $lineItems[] = [
    'price_data' => [
      'currency' => 'mxn',
      'product_data' => [
        'name' => $product['title'],
      ],
      'unit_amount' => $product['price'],
    ],
    'quantity' => $quantity,
  ];

  $orderItems[] = [
    'product_id' => $productId,
    'title' => $product['title'],
    'quantity' => $quantity,
    'unit_price' => $product['price'] / 100,
  ];
}

$successUrl = rtrim($config['app_url'], '/') . $config['stripe_success_path'] . '?session_id={CHECKOUT_SESSION_ID}';
$cancelUrl = rtrim($config['app_url'], '/') . $config['stripe_cancel_path'];

$payload = [
  'mode' => 'payment',
  'success_url' => $successUrl,
  'cancel_url' => $cancelUrl,
  'line_items' => $lineItems,
  'payment_method_types' => ['card'],
  'metadata' => [
    'source' => 'modabelle.mx',
  ],
];

if (!empty($_SESSION['user_id'])) {
  $payload['client_reference_id'] = (string) $_SESSION['user_id'];
  $stmt = $pdo->prepare('SELECT email, name FROM users WHERE id = ?');
  $stmt->execute([$_SESSION['user_id']]);
  $user = $stmt->fetch();
  if ($user) {
    $payload['customer_email'] = $user['email'];
  }
}

$ch = curl_init('https://api.stripe.com/v1/checkout/sessions');
curl_setopt_array($ch, [
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_POST => true,
  CURLOPT_HTTPHEADER => [
    'Authorization: Bearer ' . $config['stripe_secret_key'],
    'Content-Type: application/x-www-form-urlencoded',
  ],
  CURLOPT_POSTFIELDS => http_build_query($payload),
  CURLOPT_TIMEOUT => 30,
]);

$response = curl_exec($ch);
$curlError = curl_error($ch);
$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($response === false) {
  jsonResponse(['error' => 'No se pudo conectar con Stripe: ' . $curlError], 502);
}

$session = json_decode($response, true);

if ($status < 200 || $status >= 300 || empty($session['id']) || empty($session['url'])) {
  jsonResponse(['error' => 'Stripe rechazo la sesion de pago.', 'details' => $session['error']['message'] ?? null], 502);
}

try {
  $pdo->beginTransaction();

  $stmt = $pdo->prepare('
    INSERT INTO orders (user_id, stripe_session_id, status, total, currency, customer_email, customer_name, payment_method)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
  ');
  $stmt->execute([
    $_SESSION['user_id'] ?? null,
    $session['id'],
    'pending',
    $totalCents / 100,
    'mxn',
    $session['customer_details']['email'] ?? $payload['customer_email'] ?? null,
    $session['customer_details']['name'] ?? null,
    'stripe',
  ]);

  $orderId = (int) $pdo->lastInsertId();
  $stmt = $pdo->prepare('
    INSERT INTO order_items (order_id, product_id, title, quantity, unit_price)
    VALUES (?, ?, ?, ?, ?)
  ');

  foreach ($orderItems as $orderItem) {
    $stmt->execute([
      $orderId,
      $orderItem['product_id'],
      $orderItem['title'],
      $orderItem['quantity'],
      $orderItem['unit_price'],
    ]);
  }

  $pdo->commit();
} catch (Exception $e) {
  $pdo->rollBack();
  jsonResponse(['error' => 'No se pudo guardar el pedido.'], 500);
}

jsonResponse([
  'ok' => true,
  'url' => $session['url'],
  'session_id' => $session['id'],
]);
