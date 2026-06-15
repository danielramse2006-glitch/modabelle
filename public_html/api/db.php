<?php
/**
 * ModaBelle MX - Conexión a Base de Datos
 */

$config = require __DIR__ . '/config.php';

// Cabeceras CORS para permitir peticiones del frontend
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: ' . $config['app_url']);
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Responder a preflight OPTIONS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
  http_response_code(200);
  exit;
}

// Configurar sesión segura
session_name($config['session_name']);
session_set_cookie_params([
  'lifetime' => 0,
  'path'     => '/',
  'domain'   => '',
  'secure'   => true,
  'httponly'  => true,
  'samesite' => 'Lax',
]);
session_start();

// Conectar a MySQL con PDO
try {
  $pdo = new PDO(
    "mysql:host={$config['db_host']};dbname={$config['db_name']};charset=utf8mb4",
    $config['db_user'],
    $config['db_pass'],
    [
      PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
      PDO::ATTR_EMULATE_PREPARES   => false,
    ]
  );
} catch (PDOException $e) {
  http_response_code(500);
  echo json_encode(['error' => 'Error de conexión a la base de datos.']);
  exit;
}

/**
 * Helper: Leer body JSON de la petición POST
 */
function getJsonBody(): array {
  $raw = file_get_contents('php://input');
  $data = json_decode($raw, true);
  return is_array($data) ? $data : [];
}

/**
 * Helper: Responder con JSON y código HTTP
 */
function jsonResponse(array $data, int $code = 200): void {
  http_response_code($code);
  echo json_encode($data, JSON_UNESCAPED_UNICODE);
  exit;
}

/**
 * Helper: Exigir sesion admin para endpoints privados.
 */
function requireAdmin(PDO $pdo): array {
  if (empty($_SESSION['user_id'])) {
    jsonResponse(['error' => 'Necesitas iniciar sesion.'], 401);
  }

  try {
    $stmt = $pdo->prepare('SELECT id, name, email, phone, role FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
  } catch (Exception $e) {
    jsonResponse(['error' => 'La tabla de usuarios necesita migracion.'], 500);
  }

  if (!$user || ($user['role'] ?? 'customer') !== 'admin') {
    jsonResponse(['error' => 'No tienes permisos de administrador.'], 403);
  }

  return $user;
}
