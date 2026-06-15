<?php

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/mailer.php';

$user = requireAdmin($pdo);

$sent = sendMail(
  $user['email'],
  'Prueba de correo ModaBelle',
  '<p>El correo SMTP de ModaBelle esta funcionando correctamente.</p>',
  'El correo SMTP de ModaBelle esta funcionando correctamente.'
);

if (!$sent) {
  jsonResponse(['error' => 'No se pudo enviar. Revisa smtp_user/smtp_pass en api/config.php.'], 500);
}

jsonResponse(['ok' => true, 'message' => 'Correo de prueba enviado.', 'to' => $user['email']]);
