<?php

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/products.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
  jsonResponse(['error' => 'Metodo no permitido.'], 405);
}

jsonResponse([
  'ok' => true,
  'products' => getPublicProducts($pdo),
]);
