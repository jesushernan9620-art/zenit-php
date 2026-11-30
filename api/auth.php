<?php
/**
 * API de autenticación (AJAX): inicio de sesión y registro.
 * Siempre responde JSON. Usa sentencias preparadas y password_hash/password_verify.
 */
require_once __DIR__ . '/../includes/sesion.php';
ini_set('display_errors', '0');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Método no permitido.', 405);
}
validar_csrf();

/** Guarda al usuario en la sesión y renueva el identificador (evita fijación de sesión). */
function iniciar_sesion_usuario(array $u): void
{
    session_regenerate_id(true);
    $_SESSION['usuario'] = [
        'id'     => (int) $u['id'],
        'nombre' => $u['nombre'],
        'correo' => $u['correo'],
        'rol'    => $u['rol'],
    ];
    $_SESSION['ultima_actividad'] = time();
    $_SESSION['intentos'] = 0;
    unset($_SESSION['csrf']);
}

function destino_seguro(): string
{
    $next = (string) ($_POST['next'] ?? '');
    return preg_match('/^[a-z]+\.php$/', $next) ? $next : 'panel.php';
}

try {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'login') {
        $correo = strtolower(trim((string) ($_POST['correo'] ?? '')));
        $clave  = (string) ($_POST['clave'] ?? '');
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || $clave === '') {
            json_error('Escribe un correo y una contraseña válidos.');
        }
        $bloqueo = $_SESSION['bloqueo_hasta'] ?? 0;
        if ($bloqueo > time()) {
            json_error('Demasiados intentos. Espera ' . ($bloqueo - time()) . ' segundos.', 429);
        }
        $st = db()->prepare('SELECT id, nombre, correo, clave, rol FROM usuarios WHERE correo = :correo LIMIT 1');
        $st->execute([':correo' => $correo]);
        $u = $st->fetch();
        if (!$u || !password_verify($clave, $u['clave'])) {
            $_SESSION['intentos'] = ($_SESSION['intentos'] ?? 0) + 1;
            if ($_SESSION['intentos'] >= 5) {
                $_SESSION['bloqueo_hasta'] = time() + 60;
                $_SESSION['intentos'] = 0;
            }
            json_error('Correo o contraseña incorrectos.', 401);
        }
        iniciar_sesion_usuario($u);
        json_respuesta(['ok' => true, 'destino' => destino_seguro()]);
    }

    if ($accion === 'registro') {
        $nombre   = trim((string) ($_POST['nombre'] ?? ''));
        $correo   = strtolower(trim((string) ($_POST['correo'] ?? '')));
        $clave    = (string) ($_POST['clave'] ?? '');
        $confirma = (string) ($_POST['confirmar'] ?? '');
        $errores  = [];
        if (mb_strlen($nombre) < 2 || mb_strlen($nombre) > 60) {
            $errores['nombre'] = 'Escribe un nombre de entre 2 y 60 caracteres.';
        }
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || mb_strlen($correo) > 120) {
            $errores['correo'] = 'Escribe un correo válido.';
        }
        if (strlen($clave) < 8 || !preg_match('/[A-Za-z]/', $clave) || !preg_match('/\d/', $clave)) {
            $errores['clave'] = 'La contraseña debe tener al menos 8 caracteres, con letras y números.';
        }
        if ($clave !== $confirma) {
            $errores['confirmar'] = 'Las contraseñas no coinciden.';
        }
        if ($errores) {
            json_respuesta(['ok' => false, 'mensaje' => 'Revisa los campos marcados.', 'errores' => $errores], 422);
        }
        $st = db()->prepare('SELECT id FROM usuarios WHERE correo = :correo LIMIT 1');
        $st->execute([':correo' => $correo]);
        if ($st->fetch()) {
            json_respuesta(['ok' => false, 'mensaje' => 'Ese correo ya está registrado.', 'errores' => ['correo' => 'Ese correo ya está registrado.']], 409);
        }
        // El rol nunca viene del formulario: todo registro público es "usuario".
        $st = db()->prepare('INSERT INTO usuarios (nombre, correo, clave, rol) VALUES (:nombre, :correo, :clave, \'usuario\')');
        $st->execute([
            ':nombre' => $nombre,
            ':correo' => $correo,
            ':clave'  => password_hash($clave, PASSWORD_DEFAULT),
        ]);
        iniciar_sesion_usuario([
            'id' => db()->lastInsertId(), 'nombre' => $nombre, 'correo' => $correo, 'rol' => 'usuario',
        ]);
        json_respuesta(['ok' => true, 'destino' => 'panel.php']);
    }

    json_error('Acción no válida.');
} catch (Throwable $ex) {
    error_log('ZENIT auth: ' . $ex->getMessage());
    json_error('Ocurrió un error en el servidor. Inténtalo más tarde.', 500);
}
