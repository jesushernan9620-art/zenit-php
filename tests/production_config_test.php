<?php
declare(strict_types=1);

putenv('APP_ENV=production');
foreach (['DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USER', 'DB_PASSWORD'] as $nombre) {
    putenv($nombre);
}

require_once dirname(__DIR__) . '/config/conexion.php';

try {
    configuracion_db();
    fwrite(STDERR, "FALLO: producción aceptó una conexión sin secretos.\n");
    exit(1);
} catch (RuntimeException $ex) {
    fwrite(STDOUT, "OK: producción exige todas las variables DB.\n");
}
