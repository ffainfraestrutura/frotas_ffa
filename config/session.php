<?php
require_once __DIR__ . '/bootstrap.php';

/** Inicialização única e centralizada de sessão. */
function app_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => (string) app_env('SESSION_COOKIE_PATH', '/'),
        'secure' => (string) app_env('SESSION_SECURE', '0') === '1',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

app_session_start();