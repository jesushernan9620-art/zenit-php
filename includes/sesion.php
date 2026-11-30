<?php
declare(strict_types=1);

/** Sesiones, autorización, CSRF y utilidades compartidas. */
require_once __DIR__ . '/../config/conexion.php';

function entero_entorno(string $nombre, int $predeterminado, int $minimo, int $maximo): int
{
    $valor = variable_entorno($nombre);
    if ($valor === null) {
        return $predeterminado;
    }
    $entero = filter_var($valor, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => $minimo, 'max_range' => $maximo],
    ]);
    return $entero === false ? $predeterminado : $entero;
}

function solicitud_https(): bool
{
    if (es_produccion()) {
        return true;
    }
    return !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';
}

function destruir_sesion(bool $reiniciar = false): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $p['path'],
            'domain' => $p['domain'],
            'secure' => $p['secure'],
            'httponly' => $p['httponly'],
            'samesite' => $p['samesite'] ?? 'Lax',
        ]);
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
    if ($reiniciar) {
        session_start();
        session_regenerate_id(true);
    }
}

$tiempoInactividad = entero_entorno('SESSION_IDLE_TIMEOUT', 1800, 300, 86400);
$driverSesion = strtolower(variable_entorno('SESSION_DRIVER', es_produccion() ? 'database' : 'files') ?? 'files');
if (!in_array($driverSesion, ['files', 'database'], true)) {
    throw new RuntimeException('SESSION_DRIVER debe ser files o database.');
}

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.gc_maxlifetime', (string) $tiempoInactividad);
    session_name('ZENITSESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => solicitud_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    if ($driverSesion === 'database') {
        require_once __DIR__ . '/PdoSessionHandler.php';
        session_set_save_handler(new PdoSessionHandler(db(), $tiempoInactividad), true);
    }
    session_start();
}

if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
}

// Expira por inactividad y renueva periódicamente el identificador.
if (isset($_SESSION['usuario'])) {
    $ultima = (int) ($_SESSION['ultima_actividad'] ?? 0);
    if ($ultima === 0 || (time() - $ultima) > $tiempoInactividad) {
        destruir_sesion(true);
    } else {
        $_SESSION['ultima_actividad'] = time();
        if ((time() - (int) ($_SESSION['id_regenerado'] ?? 0)) > 900) {
            session_regenerate_id(true);
            $_SESSION['id_regenerado'] = time();
        }
    }
}

// El rol y la existencia de la cuenta se validan contra MySQL en cada petición.
if (isset($_SESSION['usuario']['id'])) {
    try {
        $stUsuario = db()->prepare('SELECT id, nombre, correo, rol FROM usuarios WHERE id = :id LIMIT 1');
        $stUsuario->execute([':id' => (int) $_SESSION['usuario']['id']]);
        $usuarioVigente = $stUsuario->fetch();
        if (!$usuarioVigente) {
            destruir_sesion(true);
        } else {
            $_SESSION['usuario'] = [
                'id' => (int) $usuarioVigente['id'],
                'nombre' => $usuarioVigente['nombre'],
                'correo' => $usuarioVigente['correo'],
                'rol' => $usuarioVigente['rol'],
            ];
        }
    } catch (Throwable $ex) {
        error_log('ZENIT sesión: ' . $ex->getMessage());
        destruir_sesion(true); // Ante la duda, falla sin privilegios.
    }
}

/** Escapa texto para imprimirlo de forma segura en HTML. */
function e($texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function usuario_actual(): ?array
{
    return $_SESSION['usuario'] ?? null;
}

function esta_logueado(): bool
{
    return usuario_actual() !== null;
}

function es_admin(): bool
{
    $u = usuario_actual();
    return $u !== null && $u['rol'] === 'admin';
}

/** Protege una página: si no hay sesión, manda al login. */
function requerir_login(): void
{
    if (!esta_logueado()) {
        $destino = basename($_SERVER['SCRIPT_NAME']);
        header('Location: login.php?next=' . urlencode($destino));
        exit;
    }
}

/** Protege una página solo para administradores. */
function requerir_admin(): void
{
    requerir_login();
    if (!es_admin()) {
        header('Location: panel.php?denegado=1');
        exit;
    }
}

function token_csrf(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/** Responde en JSON y termina (para las llamadas AJAX). */
function json_respuesta(array $datos, int $codigo = 200): void
{
    http_response_code($codigo);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

function json_error(string $mensaje, int $codigo = 400): void
{
    json_respuesta(['ok' => false, 'mensaje' => $mensaje], $codigo);
}

/** Cada petición que modifica datos debe traer el token CSRF de la sesión. */
function validar_csrf(): void
{
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf'] ?? '');
    if (!is_string($token) || !hash_equals($_SESSION['csrf'] ?? '', $token)) {
        json_error('Tu sesión caducó. Recarga la página e inténtalo de nuevo.', 419);
    }
}

/** Para las APIs: exige sesión iniciada y devuelve el usuario. */
function api_requerir_login(): array
{
    $u = usuario_actual();
    if ($u === null) {
        json_error('Necesitas iniciar sesión.', 401);
    }
    return $u;
}

function api_requerir_admin(): array
{
    $u = api_requerir_login();
    if ($u['rol'] !== 'admin') {
        json_error('No tienes permiso para esta acción.', 403);
    }
    return $u;
}

function directorio_uploads(): string
{
    $configurado = variable_entorno('UPLOADS_DIR');
    if ($configurado === null) {
        return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads';
    }
    $esAbsoluto = str_starts_with($configurado, '/')
        || preg_match('/^[A-Za-z]:[\\\\\/]/', $configurado) === 1;
    if (!$esAbsoluto) {
        throw new RuntimeException('UPLOADS_DIR debe ser una ruta absoluta.');
    }
    $normalizado = rtrim($configurado, '/\\');
    if ($normalizado === '' || preg_match('/^[A-Za-z]:$/', $normalizado)) {
        throw new RuntimeException('UPLOADS_DIR no puede ser la raíz del sistema de archivos.');
    }
    return $normalizado;
}

function ruta_fisica_upload(?string $rutaPublica): ?string
{
    if ($rutaPublica === null
        || preg_match('#^uploads/([a-f0-9]{24}|[a-f0-9]{32})\.(jpg|png|webp|pdf)$#D', $rutaPublica, $m) !== 1) {
        return null;
    }
    return directorio_uploads() . DIRECTORY_SEPARATOR . $m[1] . '.' . $m[2];
}

function borrar_upload(?string $rutaPublica): void
{
    $ruta = ruta_fisica_upload($rutaPublica);
    if ($ruta !== null && is_file($ruta) && !unlink($ruta)) {
        error_log('ZENIT uploads: no se pudo eliminar ' . basename($ruta));
    }
}

/**
 * Limpia el HTML del editor de texto enriquecido (lista blanca de etiquetas).
 * Quita scripts, atributos y enlaces que no sean http(s).
 */
function limpiar_html(string $html): string
{
    $html = trim($html);
    if ($html === '' || strlen($html) > 20000) {
        return '';
    }
    $permitidas = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'ol', 'ul', 'li', 'blockquote', 'a'];
    $html = mb_encode_numericentity($html, [0x80, 0x10FFFF, 0, 0x1FFFFF], 'UTF-8');
    $doc = new DOMDocument('1.0', 'UTF-8');
    libxml_use_internal_errors(true);
    $doc->loadHTML('<div id="zenit-raiz">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
    libxml_clear_errors();
    $raiz = (new DOMXPath($doc))->query('//div[@id="zenit-raiz"]')->item(0);
    if ($raiz === null) {
        return '';
    }
    limpiar_nodo($raiz, $permitidas);
    $salida = '';
    foreach ($raiz->childNodes as $nodo) {
        $salida .= $doc->saveHTML($nodo);
    }
    return trim($salida);
}

function limpiar_nodo(DOMNode $padre, array $permitidas): void
{
    $bloqueadas = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'svg', 'math', 'link', 'meta', 'base', 'template'];
    foreach (iterator_to_array($padre->childNodes) as $hijo) {
        if ($hijo->nodeType === XML_TEXT_NODE) {
            continue;
        }
        if ($hijo->nodeType !== XML_ELEMENT_NODE) {
            $padre->removeChild($hijo);
            continue;
        }
        $etiqueta = strtolower($hijo->nodeName);
        if (in_array($etiqueta, $bloqueadas, true)) {
            $padre->removeChild($hijo);
            continue;
        }
        limpiar_nodo($hijo, $permitidas);
        $href = $etiqueta === 'a'
            ? html_entity_decode(trim($hijo->getAttribute('href')), ENT_QUOTES | ENT_HTML5, 'UTF-8')
            : '';
        $desenvolver = !in_array($etiqueta, $permitidas, true)
            || ($etiqueta === 'a' && !url_http_segura($href));
        if ($desenvolver) {
            while ($hijo->firstChild) {
                $padre->insertBefore($hijo->firstChild, $hijo);
            }
            $padre->removeChild($hijo);
            continue;
        }
        foreach (iterator_to_array($hijo->attributes) as $atributo) {
            $hijo->removeAttribute($atributo->nodeName);
        }
        if ($etiqueta === 'a') {
            $hijo->setAttribute('href', $href);
            $hijo->setAttribute('target', '_blank');
            $hijo->setAttribute('rel', 'noopener noreferrer');
        }
    }
}

function url_http_segura(string $url): bool
{
    if ($url === '' || preg_match('/[\x00-\x20\x7f]/u', $url)) {
        return false;
    }
    $partes = parse_url($url);
    return is_array($partes)
        && isset($partes['scheme'], $partes['host'])
        && in_array(strtolower((string) $partes['scheme']), ['http', 'https'], true)
        && $partes['host'] !== '';
}
