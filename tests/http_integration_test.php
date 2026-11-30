<?php
declare(strict_types=1);

$base = rtrim((string) (getenv('TEST_BASE_URL') ?: 'http://127.0.0.1:18080'), '/');
$pruebas = 0;
$fallos = [];
$temporales = [];

function comprobar_http(bool $condicion, string $mensaje): void
{
    global $pruebas, $fallos;
    $pruebas++;
    if (!$condicion) {
        $fallos[] = $mensaje;
    }
}

function nueva_sesion_http(): string
{
    global $temporales;
    $ruta = tempnam(sys_get_temp_dir(), 'zenit-cookie-');
    if ($ruta === false) {
        throw new RuntimeException('No se pudo crear cookie jar temporal.');
    }
    $temporales[] = $ruta;
    return $ruta;
}

/** @return array{status:int,body:string,headers:string,json:?array} */
function peticion(string $cookie, string $metodo, string $ruta, array $campos = []): array
{
    global $base;
    $ch = curl_init($base . $ruta);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_COOKIEJAR => $cookie,
        CURLOPT_COOKIEFILE => $cookie,
        CURLOPT_TIMEOUT => 10,
    ]);
    if ($metodo === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $campos);
    }
    $respuesta = curl_exec($ch);
    if ($respuesta === false) {
        throw new RuntimeException('Error HTTP: ' . curl_error($ch));
    }
    $tamanoCabeceras = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $headers = substr($respuesta, 0, $tamanoCabeceras);
    $body = substr($respuesta, $tamanoCabeceras);
    curl_close($ch);
    $inicioJson = strpos($body, '{');
    $json = json_decode($inicioJson === false ? $body : substr($body, $inicioJson), true);
    return ['status' => $status, 'body' => $body, 'headers' => $headers, 'json' => is_array($json) ? $json : null];
}

function csrf(string $cookie): string
{
    return (string) (estado_sesion($cookie)['csrf'] ?? '');
}

function estado_sesion(string $cookie): array
{
    $r = peticion($cookie, 'GET', '/js/frases.php');
    if ($r['status'] !== 200 || !preg_match('/window\.ZENIT_SESION = (.+);/', $r['body'], $m)) {
        throw new RuntimeException('No se pudo obtener la sesión JavaScript.');
    }
    return json_decode($m[1], true, 512, JSON_THROW_ON_ERROR);
}

function id_sesion_desde_cookie(string $cookie): string
{
    foreach (file($cookie, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $linea) {
        $partes = explode("\t", $linea);
        if (count($partes) >= 7 && $partes[5] === 'ZENITSESSID') {
            return $partes[6];
        }
    }
    return '';
}

try {
    $visitante = nueva_sesion_http();
    $tokenVisitante = csrf($visitante);
    comprobar_http(strlen($tokenVisitante) === 64, 'Entrega token CSRF al visitante.');

    $r = peticion($visitante, 'GET', '/panel.php');
    comprobar_http($r['status'] === 302 && str_contains($r['headers'], 'login.php'), 'Panel redirige al visitante.');

    $r = peticion($visitante, 'POST', '/api/auth.php', ['accion' => 'login', 'correo' => 'admin@zenit.com', 'clave' => 'Admin123!']);
    comprobar_http($r['status'] === 419, 'Login rechaza POST sin CSRF.');

    $r = peticion($visitante, 'POST', '/api/auth.php', [
        'accion' => 'login', 'csrf' => $tokenVisitante,
        'correo' => 'admin@zenit.com', 'clave' => 'Admin123!',
    ]);
    comprobar_http($r['status'] === 200 && ($r['json']['ok'] ?? false), 'Administrador inicia sesión.');
    $tokenAdmin = csrf($visitante);

    $r = peticion($visitante, 'GET', '/api/usuarios.php');
    comprobar_http($r['status'] === 200 && ($r['json']['ok'] ?? false), 'Administrador accede a usuarios.');
    $adminId = (int) ($r['json']['yo'] ?? 0);
    $r = peticion($visitante, 'GET', '/logout.php');
    comprobar_http($r['status'] === 302, 'GET de logout no cambia estado.');
    $r = peticion($visitante, 'GET', '/api/usuarios.php');
    comprobar_http($r['status'] === 200, 'La sesión sigue activa después de GET /logout.php.');

    $textoAdmin = 'Frase de integración segura ' . bin2hex(random_bytes(4));
    $r = peticion($visitante, 'POST', '/api/frases.php', [
        'accion' => 'crear', 'csrf' => $tokenAdmin, 'categoria_id' => '1',
        'tema' => 'Prueba', 'texto' => $textoAdmin, 'autor' => 'Pruebas',
        'reflexion' => '<p onclick="alert(1)">Texto <strong>seguro</strong><script>alert(1)</script></p>',
    ]);
    comprobar_http($r['status'] === 200 && ($r['json']['ok'] ?? false), 'Administrador crea frase aprobada.');

    $r = peticion($visitante, 'GET', '/api/frases.php');
    $fraseAdmin = null;
    foreach (($r['json']['frases'] ?? []) as $frase) {
        if (($frase['texto'] ?? '') === $textoAdmin) {
            $fraseAdmin = $frase;
        }
    }
    comprobar_http(is_array($fraseAdmin) && ($fraseAdmin['estado'] ?? '') === 'aprobada', 'La frase del admin se publica aprobada.');
    comprobar_http(is_array($fraseAdmin) && !preg_match('/script|onclick/i', (string) $fraseAdmin['reflexion']), 'El HTML almacenado se entrega sanitizado.');
    $fraseAdminId = (int) ($fraseAdmin['id'] ?? 0);

    $usuario = nueva_sesion_http();
    $tokenRegistro = csrf($usuario);
    $correoUsuario = 'integracion-' . bin2hex(random_bytes(5)) . '@example.test';
    $r = peticion($usuario, 'POST', '/api/auth.php', [
        'accion' => 'registro', 'csrf' => $tokenRegistro, 'nombre' => 'Integración',
        'correo' => $correoUsuario, 'clave' => 'Integracion123!', 'confirmar' => 'Integracion123!',
    ]);
    comprobar_http($r['status'] === 200 && ($r['json']['ok'] ?? false), 'Registro crea usuario con rol básico.');
    $tokenUsuario = csrf($usuario);

    $r = peticion($usuario, 'GET', '/api/usuarios.php');
    comprobar_http($r['status'] === 403, 'Usuario no accede directamente al API administrativo.');
    $r = peticion($usuario, 'POST', '/api/usuarios.php', ['accion' => 'cambiar_rol', 'id' => $adminId, 'rol' => 'usuario', 'csrf' => $tokenUsuario]);
    comprobar_http($r['status'] === 403, 'Usuario no escala privilegios por parámetros AJAX.');
    $r = peticion($usuario, 'POST', '/api/frases.php', ['accion' => 'aprobar', 'id' => $fraseAdminId, 'csrf' => $tokenUsuario]);
    comprobar_http($r['status'] === 403, 'Usuario no aprueba contenido.');
    $r = peticion($usuario, 'POST', '/api/frases.php', [
        'accion' => 'actualizar', 'id' => $fraseAdminId, 'csrf' => $tokenUsuario,
        'categoria_id' => '1', 'tema' => 'Ataque', 'texto' => 'Intento de modificar otra frase', 'autor' => 'Ataque',
    ]);
    comprobar_http($r['status'] === 403, 'Usuario no modifica frases ajenas.');

    $r = peticion($usuario, 'POST', '/api/favorito.php', ['id' => $fraseAdminId, 'csrf' => $tokenUsuario]);
    comprobar_http($r['status'] === 200 && ($r['json']['activo'] ?? false), 'Favoritos funciona para una frase aprobada.');

    $png = tempnam(sys_get_temp_dir(), 'zenit-png-');
    file_put_contents($png, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='));
    $temporales[] = $png;
    $textoUsuario = 'Frase pendiente con archivo ' . bin2hex(random_bytes(4));
    $r = peticion($usuario, 'POST', '/api/frases.php', [
        'accion' => 'crear', 'csrf' => $tokenUsuario, 'categoria_id' => '2', 'tema' => 'Prueba',
        'texto' => $textoUsuario, 'autor' => 'Integración',
        'archivo' => new CURLFile($png, 'image/png', 'imagen.png'),
    ]);
    comprobar_http(
        $r['status'] === 200 && ($r['json']['ok'] ?? false),
        'Usuario sube imagen válida (HTTP ' . $r['status'] . ': ' . substr($r['body'], 0, 180) . ').'
    );

    $r = peticion($usuario, 'GET', '/api/frases.php');
    $fraseUsuario = null;
    foreach (($r['json']['frases'] ?? []) as $frase) {
        if (($frase['texto'] ?? '') === $textoUsuario) {
            $fraseUsuario = $frase;
        }
    }
    comprobar_http(is_array($fraseUsuario) && ($fraseUsuario['estado'] ?? '') === 'pendiente', 'La frase del usuario queda pendiente.');
    comprobar_http(is_array($fraseUsuario) && preg_match('#^uploads/[a-f0-9]{32}\.png$#', (string) $fraseUsuario['archivo']) === 1, 'Upload recibe nombre aleatorio seguro.');
    $fraseUsuarioId = (int) ($fraseUsuario['id'] ?? 0);
    $rutaSubida = (string) ($fraseUsuario['archivo'] ?? '');

    $r = peticion($usuario, 'POST', '/api/frases.php', [
        'accion' => 'actualizar', 'id' => $fraseUsuarioId, 'csrf' => $tokenUsuario,
        'categoria_id' => '3', 'tema' => 'Actualizada', 'texto' => 'Frase propia actualizada y pendiente',
        'autor' => 'Integración', 'reflexion' => '<p>Edición segura</p>',
    ]);
    comprobar_http($r['status'] === 200 && ($r['json']['ok'] ?? false), 'Usuario actualiza su propia frase.');
    $r = peticion($usuario, 'POST', '/api/frases.php', [
        'accion' => 'actualizar', 'id' => $fraseUsuarioId, 'csrf' => 'token-invalido',
        'categoria_id' => '3', 'tema' => 'CSRF', 'texto' => 'Este cambio no debe guardarse nunca', 'autor' => 'Ataque',
    ]);
    comprobar_http($r['status'] === 419, 'CRUD rechaza token CSRF inválido.');

    $phpMalicioso = tempnam(sys_get_temp_dir(), 'zenit-php-');
    file_put_contents($phpMalicioso, '<?php echo "pwn";');
    $temporales[] = $phpMalicioso;
    $r = peticion($usuario, 'POST', '/api/frases.php', [
        'accion' => 'crear', 'csrf' => $tokenUsuario, 'categoria_id' => '1', 'tema' => 'Prueba',
        'texto' => 'Archivo ejecutable debe rechazarse', 'autor' => 'Integración',
        'archivo' => new CURLFile($phpMalicioso, 'application/x-php', 'ataque.php'),
    ]);
    comprobar_http($r['status'] === 422, 'Rechaza archivo ejecutable aunque se envíe por multipart.');

    $pdfActivo = tempnam(sys_get_temp_dir(), 'zenit-pdf-');
    file_put_contents($pdfActivo, "%PDF-1.4\n1 0 obj\n<< /OpenAction 2 0 R /JavaScript (alert) >>\nendobj\n%%EOF\n");
    $temporales[] = $pdfActivo;
    $r = peticion($usuario, 'POST', '/api/frases.php', [
        'accion' => 'crear', 'csrf' => $tokenUsuario, 'categoria_id' => '1', 'tema' => 'Prueba',
        'texto' => 'PDF activo debe ser rechazado', 'autor' => 'Integración',
        'archivo' => new CURLFile($pdfActivo, 'application/pdf', 'activo.pdf'),
    ]);
    comprobar_http($r['status'] === 422, 'Rechaza PDF con acciones activas.');

    $grande = tempnam(sys_get_temp_dir(), 'zenit-big-');
    file_put_contents($grande, str_repeat('A', 2097153));
    $temporales[] = $grande;
    $r = peticion($usuario, 'POST', '/api/frases.php', [
        'accion' => 'crear', 'csrf' => $tokenUsuario, 'categoria_id' => '1', 'tema' => 'Prueba',
        'texto' => 'Archivo grande debe ser rechazado', 'autor' => 'Integración',
        'archivo' => new CURLFile($grande, 'image/png', 'grande.png'),
    ]);
    comprobar_http($r['status'] === 422, 'Rechaza archivos mayores de 2 MB.');

    $r = peticion($visitante, 'GET', '/api/usuarios.php');
    $usuarioId = 0;
    foreach (($r['json']['usuarios'] ?? []) as $fila) {
        if (($fila['correo'] ?? '') === $correoUsuario) {
            $usuarioId = (int) $fila['id'];
        }
    }
    comprobar_http($usuarioId > 0, 'Administrador puede localizar la cuenta de prueba.');

    $r = peticion($visitante, 'POST', '/api/usuarios.php', [
        'accion' => 'cambiar_rol', 'id' => $usuarioId, 'rol' => 'admin', 'csrf' => $tokenAdmin,
    ]);
    comprobar_http($r['status'] === 200, 'Administrador cambia el rol.');
    $r = peticion($usuario, 'GET', '/api/usuarios.php');
    comprobar_http($r['status'] === 200, 'La sesión adopta el rol actualizado desde MySQL.');

    $r = peticion($visitante, 'POST', '/api/usuarios.php', [
        'accion' => 'cambiar_rol', 'id' => $usuarioId, 'rol' => 'usuario', 'csrf' => $tokenAdmin,
    ]);
    comprobar_http($r['status'] === 200, 'Administrador revoca el rol.');
    $r = peticion($usuario, 'GET', '/api/usuarios.php');
    comprobar_http($r['status'] === 403, 'La sesión pierde privilegios inmediatamente.');

    $r = peticion($visitante, 'POST', '/api/frases.php', ['accion' => 'aprobar', 'id' => $fraseUsuarioId, 'csrf' => $tokenAdmin]);
    comprobar_http($r['status'] === 200, 'Solo el administrador aprueba la frase pendiente.');

    $r = peticion($usuario, 'POST', '/api/frases.php', ['accion' => 'eliminar', 'id' => $fraseUsuarioId, 'csrf' => $tokenUsuario]);
    comprobar_http($r['status'] === 200, 'Usuario elimina su propia frase.');
    $rutaFisica = dirname(__DIR__) . '/.test-runtime/uploads/' . basename($rutaSubida);
    comprobar_http(!is_file($rutaFisica), 'Eliminar frase también elimina el archivo seguro.');

    // El bloqueo se conserva aunque cada intento use una sesión/cookie distinta.
    $correoAtaque = 'inexistente-' . bin2hex(random_bytes(4)) . '@example.test';
    for ($i = 0; $i < 5; $i++) {
        $jar = nueva_sesion_http();
        $r = peticion($jar, 'POST', '/api/auth.php', [
            'accion' => 'login', 'csrf' => csrf($jar), 'correo' => $correoAtaque, 'clave' => 'Incorrecta123!',
        ]);
        comprobar_http($r['status'] === 401, 'Intento incorrecto ' . ($i + 1) . ' devuelve mensaje genérico.');
    }
    $jar = nueva_sesion_http();
    $r = peticion($jar, 'POST', '/api/auth.php', [
        'accion' => 'login', 'csrf' => csrf($jar), 'correo' => $correoAtaque, 'clave' => 'Incorrecta123!',
    ]);
    comprobar_http($r['status'] === 429 && str_contains($r['headers'], 'Retry-After:'), 'Bloqueo persistente sobrevive a una sesión nueva.');

    $dsnPrueba = (string) getenv('TEST_DB_DSN');
    if ($dsnPrueba !== '') {
        $idSesion = id_sesion_desde_cookie($usuario);
        $pdoPrueba = new PDO($dsnPrueba, (string) getenv('TEST_DB_USER'), (string) getenv('TEST_DB_PASSWORD'), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        $st = $pdoPrueba->prepare('SELECT datos FROM sesiones WHERE id = :id');
        $st->execute([':id' => $idSesion]);
        $datosSesion = $st->fetchColumn();
        comprobar_http(is_string($datosSesion), 'La sesión se persiste en MySQL.');
        if (is_string($datosSesion)) {
            $expirada = preg_replace('/ultima_actividad\|i:\d+;/', 'ultima_actividad|i:' . (time() - 3600) . ';', $datosSesion);
            $pdoPrueba->prepare('UPDATE sesiones SET datos = :datos WHERE id = :id')
                ->execute([':datos' => $expirada, ':id' => $idSesion]);
            $estadoExpirado = estado_sesion($usuario);
            comprobar_http(!($estadoExpirado['logueado'] ?? true), 'La sesión expira después del periodo de inactividad.');
        }
    }

    // Limpieza de datos creados por la prueba en la base aislada.
    $r = peticion($visitante, 'POST', '/api/frases.php', ['accion' => 'eliminar', 'id' => $fraseAdminId, 'csrf' => $tokenAdmin]);
    comprobar_http($r['status'] === 200, 'Limpia frase administrativa de prueba.');
    $r = peticion($visitante, 'POST', '/api/usuarios.php', ['accion' => 'eliminar', 'id' => $usuarioId, 'csrf' => $tokenAdmin]);
    comprobar_http($r['status'] === 200, 'Limpia usuario de prueba.');
    $r = peticion($visitante, 'POST', '/logout.php', ['csrf' => $tokenAdmin]);
    comprobar_http($r['status'] === 302, 'Logout válido cierra por POST.');
    $r = peticion($visitante, 'GET', '/api/usuarios.php');
    comprobar_http($r['status'] === 401, 'La sesión ya no autoriza después del logout.');
} finally {
    foreach ($temporales as $temporal) {
        if (is_string($temporal) && is_file($temporal)) {
            @unlink($temporal);
        }
    }
}

if ($fallos) {
    fwrite(STDERR, "FALLARON " . count($fallos) . " de {$pruebas} pruebas HTTP:\n- " . implode("\n- ", $fallos) . "\n");
    exit(1);
}
fwrite(STDOUT, "OK: {$pruebas} pruebas HTTP de integración.\n");
