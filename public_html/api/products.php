<?php

/**
 * ModaBelle MX - Catalogo canonico del servidor.
 * Los precios de Stripe se calculan aqui, no desde el frontend.
 */

$DEFAULT_PRODUCTS = [
  'lote-10-premium' => [
    'title' => '10 Piezas Premium con Envio Incluido',
    'price' => 140000,
    'original_price' => 185000,
    'description' => 'Lote premium de 10 piezas de maquillaje de alta demanda. Productos originales, nuevos y listos para revender.',
    'image' => '/products/10piezas/LT13.jpeg',
    'images' => ['/products/10piezas/LT13.jpeg', '/products/10piezas/LT31.jpeg'],
    'tag' => 'Oferta',
    'category' => '10piezas',
    'rating' => 4.9,
    'reviews_count' => 124,
    'stock' => 25,
    'brand' => 'ModaBelle',
    'sku' => 'LOT-10-PREM',
    'shipping_cents' => null,
  ],
  'lote-25-piezas' => [
    'title' => 'Lote 25 Piezas Surtidas Mas de $2000',
    'price' => 215000,
    'original_price' => 280000,
    'description' => 'Paquete de cosmeticos variados originales para surtir tu negocio con tonos comerciales y marcas virales.',
    'image' => '/products/25piezas/I25.jpg',
    'images' => ['/products/25piezas/I25.jpg', '/products/25piezas/I26.jpg', '/products/25piezas/I30.jpg', '/products/25piezas/J17.jpg', '/products/25piezas/J18.jpg', '/products/25piezas/J20.jpg'],
    'tag' => 'Mas vendido',
    'category' => '25piezas',
    'rating' => 4.9,
    'reviews_count' => 89,
    'stock' => 25,
    'brand' => 'ModaBelle',
    'sku' => 'LOT-25',
    'shipping_cents' => null,
  ],
  'lote-cosmetiqueras-10' => [
    'title' => 'Cosmetiqueras 10 Piezas con Envio Incluido',
    'price' => 130000,
    'original_price' => 175000,
    'description' => 'Paquete surtido de cosmetiqueras de moda. Ideales para kits de regalo, venta individual o negocio de mayoreo.',
    'image' => '/products/cosmetiqueras/ROSA.jpeg',
    'images' => ['/products/cosmetiqueras/ROSA.jpeg', '/products/cosmetiqueras/NEGRA.jpeg', '/products/cosmetiqueras/NEGRA CON MOÑO.jpeg', '/products/cosmetiqueras/PELUCHE ROSA.jpeg', '/products/cosmetiqueras/PIEL.jpeg'],
    'tag' => 'Nuevo',
    'category' => 'cosmetiqueras',
    'rating' => 4.8,
    'reviews_count' => 56,
    'stock' => 25,
    'brand' => 'ModaBelle',
    'sku' => 'COS-10',
    'shipping_cents' => null,
  ],
  'skincare-coreano-mayoreo' => [
    'title' => 'Lote Skincare Coreano Mayoreo',
    'price' => 195000,
    'original_price' => 260000,
    'description' => 'Seleccion de K-Beauty con productos virales de Anua, Beauty of Joseon, Skin1004, Tocobo y Medicube.',
    'image' => '/products/skincare/ANUA - NIACINAMIDE 10_ + TXA 4_ SERUM.jpeg',
    'images' => ['/products/skincare/ANUA - NIACINAMIDE 10_ + TXA 4_ SERUM.jpeg', '/products/skincare/ANUA - AZELAIC ACID 10 + HYALURON SERUM.jpeg', '/products/skincare/BEAUTY OF JOSEON - GLOW SERUM PROPOLIS + NIACINAMIDE.jpeg', '/products/skincare/SKIN1004 - MADAGASCAR CENTELLA AMPOULE.jpeg', '/products/skincare/MIXSOON-BEAN ESSENCE.jpg'],
    'tag' => 'Skincare',
    'category' => 'skincare',
    'rating' => 5,
    'reviews_count' => 142,
    'stock' => 25,
    'brand' => 'K-Beauty',
    'sku' => 'SKIN-MAY',
    'shipping_cents' => null,
  ],
];

$PRODUCTS = $DEFAULT_PRODUCTS;

function productRowToApi(array $row): array {
  $images = json_decode($row['images'] ?? '[]', true);
  if (!is_array($images) || count($images) === 0) {
    $images = [$row['image']];
  }

  return [
    'id' => $row['id'],
    'title' => $row['title'],
    'price' => ((int) $row['price_cents']) / 100,
    'originalPrice' => $row['original_price_cents'] !== null ? ((int) $row['original_price_cents']) / 100 : null,
    'description' => $row['description'],
    'image' => $row['image'],
    'images' => $images,
    'tag' => $row['tag'],
    'category' => $row['category'],
    'rating' => (float) $row['rating'],
    'reviewsCount' => (int) $row['reviews_count'],
    'stock' => (int) ($row['stock'] ?? 0),
    'brand' => $row['brand'] ?? null,
    'sku' => $row['sku'] ?? null,
    'shippingCents' => isset($row['shipping_cents']) && $row['shipping_cents'] !== null ? (int) $row['shipping_cents'] : null,
    'inStock' => (int) ($row['stock'] ?? 0) > 0,
    'active' => (bool) $row['is_active'],
    'sortOrder' => (int) $row['sort_order'],
  ];
}

function defaultProductToApi(string $id, array $product): array {
  return [
    'id' => $id,
    'title' => $product['title'],
    'price' => $product['price'] / 100,
    'originalPrice' => isset($product['original_price']) ? $product['original_price'] / 100 : null,
    'description' => $product['description'] ?? '',
    'image' => $product['image'] ?? '',
    'images' => $product['images'] ?? [],
    'tag' => $product['tag'] ?? null,
    'category' => $product['category'] ?? null,
    'rating' => $product['rating'] ?? 5,
    'reviewsCount' => $product['reviews_count'] ?? 0,
    'stock' => $product['stock'] ?? 0,
    'brand' => $product['brand'] ?? null,
    'sku' => $product['sku'] ?? null,
    'shippingCents' => $product['shipping_cents'] ?? null,
    'inStock' => ($product['stock'] ?? 0) > 0,
    'active' => true,
    'sortOrder' => 100,
  ];
}

function getPublicProducts(PDO $pdo): array {
  global $DEFAULT_PRODUCTS;

  try {
    $stmt = $pdo->query('SELECT * FROM products WHERE is_active = 1 ORDER BY sort_order ASC, title ASC');
    $rows = $stmt->fetchAll();
    if ($rows) {
      return array_map('productRowToApi', $rows);
    }
  } catch (Exception $e) {
    // Keep storefront working until the products table is imported.
  }

  $items = [];
  foreach ($DEFAULT_PRODUCTS as $id => $product) {
    $items[] = defaultProductToApi($id, $product);
  }
  return $items;
}

function getCheckoutProduct(PDO $pdo, string $id): ?array {
  global $DEFAULT_PRODUCTS;

  try {
    $stmt = $pdo->prepare('SELECT id, title, price_cents FROM products WHERE id = ? AND is_active = 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if ($row) {
      return [
        'id' => $row['id'],
        'title' => $row['title'],
        'price' => (int) $row['price_cents'],
      ];
    }
  } catch (Exception $e) {
    // Fallback below.
  }

  if (!isset($DEFAULT_PRODUCTS[$id])) {
    return null;
  }
  return [
    'id' => $id,
    'title' => $DEFAULT_PRODUCTS[$id]['title'],
    'price' => $DEFAULT_PRODUCTS[$id]['price'],
  ];
}
