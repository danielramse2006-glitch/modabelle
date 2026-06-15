-- ============================================
-- ModaBelle MX - Esquema de Base de Datos
-- Hosting: NEUBOX (cPanel + MySQL)
-- ============================================

-- Tabla de usuarios confirmados
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  phone VARCHAR(30) NULL,
  role ENUM('customer','admin') NOT NULL DEFAULT 'customer',
  stripe_customer_id VARCHAR(120) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Ejecutar si la tabla users ya existia antes de esta version:
-- ALTER TABLE users ADD COLUMN role ENUM('customer','admin') NOT NULL DEFAULT 'customer' AFTER phone;

-- Tabla de productos editable desde el panel admin
CREATE TABLE IF NOT EXISTS products (
  id VARCHAR(120) PRIMARY KEY,
  title VARCHAR(190) NOT NULL,
  price_cents INT NOT NULL,
  original_price_cents INT NULL,
  description TEXT NOT NULL,
  image VARCHAR(255) NOT NULL,
  images JSON NULL,
  tag VARCHAR(80) NULL,
  category VARCHAR(80) NULL,
  rating DECIMAL(2,1) NOT NULL DEFAULT 5.0,
  reviews_count INT NOT NULL DEFAULT 0,
  stock INT NOT NULL DEFAULT 0,
  brand VARCHAR(120) NULL,
  sku VARCHAR(80) NULL,
  shipping_cents INT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 100,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO products (id, title, price_cents, original_price_cents, description, image, images, tag, category, rating, reviews_count, is_active, sort_order)
VALUES
('lote-10-premium', '10 Piezas Premium con Envio Incluido', 140000, 185000, 'Lote premium de 10 piezas de maquillaje de alta demanda. Productos originales, nuevos y listos para revender.', '/products/10piezas/LT13.jpeg', JSON_ARRAY('/products/10piezas/LT13.jpeg','/products/10piezas/LT31.jpeg'), 'Oferta', '10piezas', 4.9, 124, 1, 10),
('lote-25-piezas', 'Lote 25 Piezas Surtidas Mas de $2000', 215000, 280000, 'Paquete de cosmeticos variados originales para surtir tu negocio con tonos comerciales y marcas virales.', '/products/25piezas/I25.jpg', JSON_ARRAY('/products/25piezas/I25.jpg','/products/25piezas/I26.jpg','/products/25piezas/I30.jpg','/products/25piezas/J17.jpg','/products/25piezas/J18.jpg','/products/25piezas/J20.jpg'), 'Mas vendido', '25piezas', 4.9, 89, 1, 20),
('lote-cosmetiqueras-10', 'Cosmetiqueras 10 Piezas con Envio Incluido', 130000, 175000, 'Paquete surtido de cosmetiqueras de moda. Ideales para kits de regalo, venta individual o negocio de mayoreo.', '/products/cosmetiqueras/ROSA.jpeg', JSON_ARRAY('/products/cosmetiqueras/ROSA.jpeg','/products/cosmetiqueras/NEGRA.jpeg','/products/cosmetiqueras/NEGRA CON MOÑO.jpeg','/products/cosmetiqueras/PELUCHE ROSA.jpeg','/products/cosmetiqueras/PIEL.jpeg'), 'Nuevo', 'cosmetiqueras', 4.8, 56, 1, 30),
('skincare-coreano-mayoreo', 'Lote Skincare Coreano Mayoreo', 195000, 260000, 'Seleccion de K-Beauty con productos virales de Anua, Beauty of Joseon, Skin1004, Tocobo y Medicube.', '/products/skincare/ANUA - NIACINAMIDE 10_ + TXA 4_ SERUM.jpeg', JSON_ARRAY('/products/skincare/ANUA - NIACINAMIDE 10_ + TXA 4_ SERUM.jpeg','/products/skincare/ANUA - AZELAIC ACID 10 + HYALURON SERUM.jpeg','/products/skincare/BEAUTY OF JOSEON - GLOW SERUM PROPOLIS + NIACINAMIDE.jpeg','/products/skincare/SKIN1004 - MADAGASCAR CENTELLA AMPOULE.jpeg','/products/skincare/MIXSOON-BEAN ESSENCE.jpg'), 'Skincare', 'skincare', 5.0, 142, 1, 40)
ON DUPLICATE KEY UPDATE id = id;

UPDATE products SET stock = 25 WHERE stock = 0 AND is_active = 1;

CREATE TABLE IF NOT EXISTS site_settings (
  setting_key VARCHAR(80) PRIMARY KEY,
  setting_value TEXT NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO site_settings (setting_key, setting_value) VALUES
  ('whatsapp_number', '522216528962'),
  ('instagram_url', ''),
  ('tiktok_url', ''),
  ('announcement_text', 'Envio express en lotes de belleza y skincare coreano.'),
  ('hero_title', 'Descubre precios de maquillaje bajos'),
  ('hero_subtitle', 'Productos originales con envio express. Lotes a mayoreo y skincare coreano.'),
  ('shipping_default_cents', '15000')
ON DUPLICATE KEY UPDATE setting_key = setting_key;

-- Tabla de registros pendientes de verificación
CREATE TABLE IF NOT EXISTS pending_users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  phone VARCHAR(30) NULL,
  verification_code_hash VARCHAR(255) NOT NULL,
  attempts INT NOT NULL DEFAULT 0,
  resend_count INT NOT NULL DEFAULT 0,
  last_resend_at DATETIME NULL,
  expires_at DATETIME NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de direcciones de envío
CREATE TABLE IF NOT EXISTS addresses (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  name VARCHAR(120) NOT NULL,
  phone VARCHAR(30) NULL,
  street VARCHAR(190) NOT NULL,
  city VARCHAR(100) NOT NULL,
  state VARCHAR(100) NOT NULL,
  postal_code VARCHAR(20) NOT NULL,
  country VARCHAR(80) NOT NULL DEFAULT 'Mexico',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de pedidos
CREATE TABLE IF NOT EXISTS orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  stripe_session_id VARCHAR(190) NOT NULL UNIQUE,
  stripe_payment_intent_id VARCHAR(190) NULL,
  status VARCHAR(40) NOT NULL DEFAULT 'pending',
  total DECIMAL(10,2) NOT NULL,
  currency VARCHAR(10) NOT NULL DEFAULT 'mxn',
  customer_email VARCHAR(190) NULL,
  customer_name VARCHAR(120) NULL,
  payment_method VARCHAR(40) NULL DEFAULT 'stripe',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  paid_at DATETIME NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de detalle de productos por pedido
CREATE TABLE IF NOT EXISTS order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  product_id VARCHAR(120) NOT NULL,
  title VARCHAR(190) NOT NULL,
  quantity INT NOT NULL,
  unit_price DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
