<?php
/**
 * Sesiones, roles, CSRF y utilidades compartidas.
 * Se incluye al inicio de todas las páginas y APIs.
 */
require_once __DIR__ . '/../config/conexion.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Cierra la sesión automáticamente tras 30 minutos sin actividad.
const TIEMPO_INACTIVIDAD = 1800;
if (isset($_SESSION['usuario'])) {
    if (isset($_SESSION['ultima_actividad']) && (time() - $_SESSION['ultima_actividad']) > TIEMPO_INACTIVIDAD) {
        $_SESSION = [];
        session_destroy();
        session_start();
    } else {
        $_SESSION['ultima_actividad'] = time();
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

/**
 * Limpia el HTML del editor de texto enriquecido (lista blanca de etiquetas).
 * Quita scripts, atributos y enlaces que no sean http(s).
 */
function limpiar_html(string $html): string
{
    $html = trim($html);
    if ($html === '') {
        return '';
    }
    $permitidas = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'ol', 'ul', 'li', 'blockquote', 'a'];
    $html = mb_encode_numericentity($html, [0x80, 0x10FFFF, 0, 0x1FFFFF], 'UTF-8');
    $doc = new DOMDocument('1.0', 'UTF-8');
    libxml_use_internal_errors(true);
    $doc->loadHTML('<div id="raiz">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    $raiz = (new DOMXPath($doc))->query('//div[@id="raiz"]')->item(0);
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
    $bloqueadas = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'svg', 'math', 'link', 'meta'];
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
        $href = $etiqueta === 'a' ? $hijo->getAttribute('href') : '';
        $desenvolver = !in_array($etiqueta, $permitidas, true)
            || ($etiqueta === 'a' && !preg_match('#^https?://#i', $href));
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
