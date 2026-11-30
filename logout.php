<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/sesion.php';

// GET nunca cambia estado; evita que otra página cierre la sesión de la persona.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validar_csrf();
    destruir_sesion(false);
}
header('Location: index.php');
exit;
