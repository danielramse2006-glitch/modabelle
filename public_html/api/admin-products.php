<?php

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/products.php';

function slugify(string $text): string {
  $text = strtolower(trim($text));
  $text = preg_replace('/[^a-z0-9]+/i', '-', $text);
  $text = trim($text, '-');
  return $text ?: 'producto-' . time();
}

function normalizeImages($images, string $image): string {
  if (is_string($images)) {
    $images = preg_split('/\r\n|\r|\n|,/', $images);
  }
  if (!is_array($images)) {
    $images = [];
  }
  $clean = array_values(array_filter(array_map('trim', $images)));
  if (!$clean && $image) {
    $clean = [$image];
  }
  return json_encode($clean, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
}

requireAdmin($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
  try {
    $stmt = $pdo->query('SELECT * FROM products ORDER BY sort_order ASC, title ASC');
    $products = array_map('productRowToApi', $stmt->fetchAll());
    jsonResponse(['ok' => true, 'products' => $products]);
  } catch (Exception $e) {
    jsonResponse(['error' => 'No se pudo leer el catalogo admin. Importa database.sql primero.'], 500);
  }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  jsonResponse(['error' => 'Metodo no permitido.'], 405);
}

$body = getJsonBody();
$action = $body['action'] ?? 'save';

if ($action === 'delete') {
  $id = trim($body['id'] ?? '');
  if (!$id) {
    jsonResponse(['error' => 'Producto invalido.'], 400);
  }
  $stmt = $pdo->prepare('UPDATE products SET is_active = 0 WHERE id = ?');
  $stmt->execute([$id]);
  jsonResponse(['ok' => true]);
}

$title = trim($body['title'] ?? '');
$id = trim($body['id'] ?? '') ?: slugify($title);
$price = (float) ($body['price'] ?? 0);
$rawOriginalPrice = $body['originalPrice'] ?? '';
$originalPrice = $rawOriginalPrice === '' || $rawOriginalPrice === null ? null : (float) $rawOriginalPrice;
$description = trim($body['description'] ?? '');
$image = trim($body['image'] ?? '');
$imagesJson = normalizeImages($body['images'] ?? [], $image);
$tag = trim($body['tag'] ?? '');
$category = trim($body['category'] ?? '');
$rating = max(0, min(5, (float) ($body['rating'] ?? 5)));
$reviewsCount = max(0, (int) ($body['reviewsCount'] ?? 0));
$stock = max(0, (int) ($body['stock'] ?? 0));
$brand = trim($body['brand'] ?? '');
$sku = trim($body['sku'] ?? '');
$rawShipping = $body['shippingCents'] ?? $body['shipping'] ?? '';
$shippingCents = $rawShipping === '' || $rawShipping === null ? null : (int) round(((float) $rawShipping) * 100);
$active = !empty($body['active']) ? 1 : 0;
$sortOrder = (int) ($body['sortOrder'] ?? 100);

if (!$title || $price <= 0 || !$description || !$image) {
  jsonResponse(['error' => 'Titulo, precio, descripcion e imagen principal son obligatorios.'], 400);
}

$stmt = $pdo->prepare('
  INSERT INTO products
    (id, title, price_cents, original_price_cents, description, image, images, tag, category, rating, reviews_count, stock, brand, sku, shipping_cents, is_active, sort_order)
  VALUES
    (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
  ON DUPLICATE KEY UPDATE
    title = VALUES(title),
    price_cents = VALUES(price_cents),
    original_price_cents = VALUES(original_price_cents),
    description = VALUES(description),
    image = VALUES(image),
    images = VALUES(images),
    tag = VALUES(tag),
    category = VALUES(category),
    rating = VALUES(rating),
    reviews_count = VALUES(reviews_count),
    stock = VALUES(stock),
    brand = VALUES(brand),
    sku = VALUES(sku),
    shipping_cents = VALUES(shipping_cents),
    is_active = VALUES(is_active),
    sort_order = VALUES(sort_order)
');

$stmt->execute([
  $id,
  $title,
  (int) round($price * 100),
  $originalPrice !== null ? (int) round($originalPrice * 100) : null,
  $description,
  $image,
  $imagesJson,
  $tag ?: null,
  $category ?: null,
  $rating,
  $reviewsCount,
  $stock,
  $brand ?: null,
  $sku ?: null,
  $shippingCents,
  $active,
  $sortOrder,
]);

jsonResponse(['ok' => true, 'id' => $id]);
