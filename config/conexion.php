<?php
declare(strict_types=1);

/**
 * Configuración y conexión PDO.
 *
 * En desarrollo conserva los valores habituales de XAMPP. En producción no
 * existe ningún valor implícito para las credenciales: todas las variables de
 * base de datos deben estar definidas por el proveedor del hosting.
 */

function variable_entorno(string $nombre, ?string $predeterminado = null): ?string
{
    $valor = getenv($nombre);
    if ($valor === false || trim($valor) === '') {
        return $predeterminado;
    }
    return trim($valor);
}

function entorno_aplicacion(): string
{
    $entorno = strtolower(variable_entorno('APP_ENV', 'development') ?? 'development');
    if (!in_array($entorno, ['development', 'testing', 'production'], true)) {
        throw new RuntimeException('APP_ENV debe ser development, testing o production.');
    }
    return $entorno;
}

function es_produccion(): bool
{
    return entorno_aplicacion() === 'production';
}

/** @return array{host:string,port:int,name:string,user:string,password:string} */
function configuracion_db(): array
{
    static $configuracion = null;
    if ($configuracion !== null) {
        return $configuracion;
    }

    $locales = es_produccion() ? [] : [
        'DB_HOST' => '127.0.0.1',
        'DB_PORT' => '3307',
        'DB_NAME' => 'zenit',
        'DB_USER' => 'root',
        'DB_PASSWORD' => '',
    ];

    $obligatorias = ['DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USER', 'DB_PASSWORD'];
    $valores = [];
    foreach ($obligatorias as $nombre) {
        $valor = getenv($nombre);
        if ($valor === false) {
            if (array_key_exists($nombre, $locales)) {
                $valor = $locales[$nombre];
            } else {
                throw new RuntimeException("Falta la variable de entorno {$nombre}.");
            }
        }
        $valores[$nombre] = (string) $valor;
    }

    $puerto = filter_var($valores['DB_PORT'], FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 65535],
    ]);
    if ($puerto === false) {
        throw new RuntimeException('DB_PORT debe ser un puerto TCP válido.');
    }
    if ($valores['DB_HOST'] === '' || $valores['DB_NAME'] === '' || $valores['DB_USER'] === '') {
        throw new RuntimeException('DB_HOST, DB_NAME y DB_USER no pueden estar vacíos.');
    }
    if (es_produccion() && $valores['DB_PASSWORD'] === '') {
        throw new RuntimeException('DB_PASSWORD no puede estar vacía en producción.');
    }

    $configuracion = [
        'host' => $valores['DB_HOST'],
        'port' => $puerto,
        'name' => $valores['DB_NAME'],
        'user' => $valores['DB_USER'],
        'password' => $valores['DB_PASSWORD'],
    ];
    return $configuracion;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $c = configuracion_db();
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        $c['host'],
        $c['port'],
        $c['name']
    );
    $opciones = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_STRINGIFY_FETCHES => false,
    ];

    $sslCa = variable_entorno('DB_SSL_CA');
    if ($sslCa !== null) {
        if (!defined('PDO::MYSQL_ATTR_SSL_CA')) {
            throw new RuntimeException('La extensión PDO MySQL no admite la configuración SSL solicitada.');
        }
        $opciones[PDO::MYSQL_ATTR_SSL_CA] = $sslCa;
        if (defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
            $opciones[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
        }
    }

    $pdo = new PDO($dsn, $c['user'], $c['password'], $opciones);
    return $pdo;
}
