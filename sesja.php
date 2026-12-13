<?php
// Wspólny start sesji: ciasteczko niedostępne dla JS (httponly) i nie wysyłane z obcych stron (samesite)
if (session_status() === PHP_SESSION_NONE) {
  session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => !empty($_SERVER['HTTPS']),
    'httponly' => true,
    'samesite' => 'Lax',
  ]);
  session_start();
}
