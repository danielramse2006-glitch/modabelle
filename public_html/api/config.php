<?php
/**
 * ModaBelle MX - Configuración Central
 * 
 * IMPORTANTE: Cambia estos valores con tus credenciales reales
 * antes de subir a NEUBOX/cPanel.
 */

return [
  // === Base de Datos MySQL ===
  'db_host'     => 'localhost',
  'db_name'     => 'moda1_modabelle',
  'db_user'     => 'moda1_soporte',
  'db_pass'     => 'Modabelle2026@',

  // === URL del sitio ===
  'app_url'     => 'https://modabelle.mx',

  // === Correo SMTP ===
  'smtp_host'      => 'mail.modabelle.mx',
  'smtp_port'      => 465,
  'smtp_user'      => 'no-reply@modabelle.mx',
  'smtp_pass'      => 'CAMBIA_ESTA_PASSWORD_CORREO',
  'smtp_from'      => 'no-reply@modabelle.mx',
  'smtp_from_name' => 'ModaBelle MX',

  // === Verificación ===
  'code_expiry_minutes' => 10,
  'max_verify_attempts' => 5,
  'max_resends_per_hour' => 5,
  'resend_cooldown_seconds' => 60,

  // === Sesiones ===
  'session_name' => 'modabelle_session',

  // === Stripe ===
  // Usa claves test primero. Cambia a live solo cuando todo este probado.
  'stripe_secret_key' => 'sk_test_CAMBIA_ESTA_CLAVE',
  'stripe_webhook_secret' => 'whsec_CAMBIA_ESTE_SECRETO',
  'stripe_success_path' => '/pago-exitoso',
  'stripe_cancel_path' => '/carrito',
];
