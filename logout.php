<?php
// Cierre de sesión seguro: vacía la sesión, borra la cookie y la destruye.
require_once __DIR__ . '/includes/sesion.php';

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();
header('Location: index.php');
exit;
