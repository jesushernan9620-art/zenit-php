<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/config/conexion.php';

$nombre = trim((string) getenv('ADMIN_NAME'));
$correo = strtolower(trim((string) getenv('ADMIN_EMAIL')));
$clave = (string) getenv('ADMIN_PASSWORD');

if (mb_strlen($nombre) < 2 || mb_strlen($nombre) > 60
    || !filter_var($correo, FILTER_VALIDATE_EMAIL)
    || strlen($clave) < 12
    || !preg_match('/[a-z]/', $clave)
    || !preg_match('/[A-Z]/', $clave)
    || !preg_match('/\d/', $clave)) {
    fwrite(STDERR, "Define ADMIN_NAME, ADMIN_EMAIL y una ADMIN_PASSWORD de 12+ caracteres con mayúscula, minúscula y número.\n");
    exit(1);
}
if (in_array($correo, ['admin@zenit.com', 'usuario@zenit.com'], true)) {
    fwrite(STDERR, "Las direcciones de demostración están bloqueadas en producción. Usa otra dirección.\n");
    exit(1);
}

$st = db()->prepare('INSERT INTO usuarios (nombre, correo, clave, rol) VALUES (:nombre, :correo, :clave, \'admin\')');
try {
    $st->execute([
        ':nombre' => $nombre,
        ':correo' => $correo,
        ':clave' => password_hash($clave, PASSWORD_DEFAULT),
    ]);
    fwrite(STDOUT, "Administrador creado.\n");
} catch (PDOException $ex) {
    if ($ex->getCode() === '23000') {
        fwrite(STDERR, "Ya existe una cuenta con ese correo; no se modificó.\n");
        exit(2);
    }
    throw $ex;
}
