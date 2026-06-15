<?php
/**
 * ModaBelle MX - Helper de envio de correos via SMTP autenticado.
 *
 * No depende de mail() ni de librerias externas. Usa stream_socket_client
 * para hablar con el SMTP configurado en api/config.php.
 */

if (!isset($config) || !is_array($config)) {
  $config = require __DIR__ . '/config.php';
}

function smtpRead($socket): string {
  $data = '';
  while (($line = fgets($socket, 515)) !== false) {
    $data .= $line;
    if (strlen($line) >= 4 && $line[3] === ' ') {
      break;
    }
  }
  return $data;
}

function smtpCommand($socket, string $command, array $okCodes): string {
  fwrite($socket, $command . "\r\n");
  $response = smtpRead($socket);
  $code = (int) substr($response, 0, 3);
  if (!in_array($code, $okCodes, true)) {
    throw new Exception("SMTP rechazo '{$command}': {$response}");
  }
  return $response;
}

function mailHeaderEncode(string $value): string {
  return '=?UTF-8?B?' . base64_encode($value) . '?=';
}

function sendMail(string $to, string $subject, string $bodyHtml, string $bodyText = ''): bool {
  global $config;

  $host = $config['smtp_host'];
  $port = (int) $config['smtp_port'];
  $user = $config['smtp_user'];
  $pass = $config['smtp_pass'];
  $from = $config['smtp_from'];
  $fromName = $config['smtp_from_name'];
  $timeout = 20;
  $remote = ($port === 465 ? 'ssl://' : 'tcp://') . $host . ':' . $port;

  try {
    $socket = stream_socket_client($remote, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT);
    if (!$socket) {
      throw new Exception("No se pudo conectar a SMTP: {$errstr}");
    }
    stream_set_timeout($socket, $timeout);

    $greeting = smtpRead($socket);
    if ((int) substr($greeting, 0, 3) !== 220) {
      throw new Exception("SMTP greeting invalido: {$greeting}");
    }

    smtpCommand($socket, 'EHLO modabelle.mx', [250]);

    if ($port !== 465) {
      smtpCommand($socket, 'STARTTLS', [220]);
      if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
        throw new Exception('No se pudo activar TLS.');
      }
      smtpCommand($socket, 'EHLO modabelle.mx', [250]);
    }

    smtpCommand($socket, 'AUTH LOGIN', [334]);
    smtpCommand($socket, base64_encode($user), [334]);
    smtpCommand($socket, base64_encode($pass), [235]);
    smtpCommand($socket, 'MAIL FROM:<' . $from . '>', [250]);
    smtpCommand($socket, 'RCPT TO:<' . $to . '>', [250, 251]);
    smtpCommand($socket, 'DATA', [354]);

    $boundary = '=_ModaBelle_' . bin2hex(random_bytes(12));
    $plain = $bodyText !== '' ? $bodyText : trim(strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $bodyHtml)));

    $headers = [
      'From: ' . mailHeaderEncode($fromName) . ' <' . $from . '>',
      'Reply-To: ' . mailHeaderEncode($fromName) . ' <' . $from . '>',
      'To: <' . $to . '>',
      'Subject: ' . mailHeaderEncode($subject),
      'MIME-Version: 1.0',
      'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
    ];

    $message = implode("\r\n", $headers) . "\r\n\r\n";
    $message .= "--{$boundary}\r\n";
    $message .= "Content-Type: text/plain; charset=UTF-8\r\n";
    $message .= "Content-Transfer-Encoding: base64\r\n\r\n";
    $message .= chunk_split(base64_encode($plain)) . "\r\n";
    $message .= "--{$boundary}\r\n";
    $message .= "Content-Type: text/html; charset=UTF-8\r\n";
    $message .= "Content-Transfer-Encoding: base64\r\n\r\n";
    $message .= chunk_split(base64_encode($bodyHtml)) . "\r\n";
    $message .= "--{$boundary}--\r\n";

    fwrite($socket, $message . "\r\n.\r\n");
    $response = smtpRead($socket);
    if ((int) substr($response, 0, 3) !== 250) {
      throw new Exception("SMTP no acepto DATA: {$response}");
    }

    smtpCommand($socket, 'QUIT', [221]);
    fclose($socket);
    return true;
  } catch (Throwable $e) {
    error_log('[ModaBelle SMTP] ' . $e->getMessage());
    if (isset($socket) && is_resource($socket)) {
      fclose($socket);
    }
    return false;
  }
}

function sendVerificationCode(string $to, string $name, string $code): bool {
  $subject = 'Tu codigo de verificacion ModaBelle';
  $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
  $year = date('Y');

  $body = "
  <!DOCTYPE html>
  <html>
  <head><meta charset='UTF-8'></head>
  <body style='font-family:Arial,sans-serif;background:#fff7fa;margin:0;padding:0;'>
    <div style='max-width:520px;margin:0 auto;padding:36px 20px;'>
      <div style='text-align:center;font-size:28px;font-weight:700;letter-spacing:.08em;margin-bottom:24px;'>ModaBelle MX</div>
      <div style='background:#fff;border:1px solid #f0dce3;border-radius:14px;padding:28px;text-align:center;'>
        <p style='font-size:18px;margin:0 0 8px;'>Hola {$safeName}</p>
        <p style='color:#666;line-height:1.6;margin:0 0 22px;'>Usa este codigo para verificar tu cuenta:</p>
        <div style='font-size:36px;font-weight:700;letter-spacing:.25em;background:#f8edf2;border-radius:12px;padding:18px 12px;'>{$code}</div>
        <p style='color:#888;font-size:13px;line-height:1.6;margin:22px 0 0;'>Este codigo vence en 10 minutos. Si no lo solicitaste, ignora este correo.</p>
      </div>
      <p style='text-align:center;color:#999;font-size:12px;margin-top:24px;'>&copy; {$year} ModaBelle MX</p>
    </div>
  </body>
  </html>";

  $alt = "Hola {$name},\n\nTu codigo de verificacion ModaBelle es: {$code}\nVence en 10 minutos.";

  return sendMail($to, $subject, $body, $alt);
}
