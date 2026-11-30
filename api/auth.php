<?php
/**
 * API de autenticación (AJAX): inicio de sesión y registro.
 * Siempre responde JSON. Usa sentencias preparadas y password_hash/password_verify.
 */
require_once __DIR__ . '/../includes/sesion.php';
ini_set('display_errors', '0');

const MAX_INTENTOS_LOGIN = 5;
const VENTANA_LOGIN = 900;
const BLOQUEO_LOGIN = 900;
const HASH_FALSO = '$2y$12$puaRkmASVMeYGiNU367RwuSb2r9ys7gQ1gYes/p4BqLfiV.KcbY7.';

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
    $_SESSION['id_regenerado'] = time();
    unset($_SESSION['csrf']);
}

function ip_cliente(): string
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'desconocida');
    if (variable_entorno('TRUST_PROXY', '0') === '1') {
        $reenviada = explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''))[0] ?? '';
        $reenviada = trim($reenviada);
        if (filter_var($reenviada, FILTER_VALIDATE_IP)) {
            $ip = $reenviada;
        }
    }
    return substr($ip, 0, 45);
}

function clave_intento(string $correo): string
{
    return hash('sha256', ip_cliente() . "\0" . $correo);
}

function segundos_bloqueo(string $clave): int
{
    $st = db()->prepare('SELECT bloqueado_hasta FROM intentos_login WHERE clave = :clave');
    $st->execute([':clave' => $clave]);
    return max(0, (int) $st->fetchColumn() - time());
}

function registrar_fallo_login(string $clave, bool $reintentar = true): void
{
    $pdo = db();
    $ahora = time();
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT intentos, ventana_inicio, bloqueado_hasta FROM intentos_login WHERE clave = :clave FOR UPDATE');
        $st->execute([':clave' => $clave]);
        $fila = $st->fetch();
        if (!$fila) {
            $pdo->prepare('INSERT INTO intentos_login (clave, intentos, ventana_inicio, bloqueado_hasta) VALUES (:clave, 1, :ahora, 0)')
                ->execute([':clave' => $clave, ':ahora' => $ahora]);
        } else {
            $inicio = (int) $fila['ventana_inicio'];
            $intentos = ($ahora - $inicio) > VENTANA_LOGIN ? 1 : (int) $fila['intentos'] + 1;
            if (($ahora - $inicio) > VENTANA_LOGIN) {
                $inicio = $ahora;
            }
            $bloqueado = max((int) $fila['bloqueado_hasta'], 0);
            if ($intentos >= MAX_INTENTOS_LOGIN) {
                $bloqueado = $ahora + BLOQUEO_LOGIN;
                $intentos = 0;
                $inicio = $ahora;
            }
            $pdo->prepare('UPDATE intentos_login SET intentos = :intentos, ventana_inicio = :inicio, bloqueado_hasta = :bloqueado WHERE clave = :clave')
                ->execute([':intentos' => $intentos, ':inicio' => $inicio, ':bloqueado' => $bloqueado, ':clave' => $clave]);
        }
        $pdo->commit();
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($reintentar && $ex instanceof PDOException && $ex->getCode() === '23000') {
            registrar_fallo_login($clave, false);
            return;
        }
        throw $ex;
    }
}

function limpiar_fallos_login(string $clave): void
{
    $st = db()->prepare('DELETE FROM intentos_login WHERE clave = :clave');
    $st->execute([':clave' => $clave]);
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
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || $clave === '' || strlen($clave) > 128) {
            json_error('Escribe un correo y una contraseña válidos.');
        }
        $claveIntento = clave_intento($correo);
        $restante = segundos_bloqueo($claveIntento);
        if ($restante > 0) {
            header('Retry-After: ' . $restante);
            json_error('Demasiados intentos. Inténtalo de nuevo más tarde.', 429);
        }
        $st = db()->prepare('SELECT id, nombre, correo, clave, rol FROM usuarios WHERE correo = :correo LIMIT 1');
        $st->execute([':correo' => $correo]);
        $u = $st->fetch();
        $hash = $u ? (string) $u['clave'] : HASH_FALSO;
        $valida = password_verify($clave, $hash);
        $cuentaDemo = in_array($correo, ['admin@zenit.com', 'usuario@zenit.com'], true);
        if (!$u || !$valida || (es_produccion() && $cuentaDemo)) {
            registrar_fallo_login($claveIntento);
            json_error('Correo o contraseña incorrectos.', 401);
        }
        limpiar_fallos_login($claveIntento);
        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            $nuevoHash = password_hash($clave, PASSWORD_DEFAULT);
            db()->prepare('UPDATE usuarios SET clave = :clave WHERE id = :id')
                ->execute([':clave' => $nuevoHash, ':id' => $u['id']]);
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
        if (strlen($clave) < 8 || strlen($clave) > 128 || !preg_match('/[A-Za-z]/', $clave) || !preg_match('/\d/', $clave)) {
            $errores['clave'] = 'La contraseña debe tener al menos 8 caracteres, con letras y números.';
        }
        if ($clave !== $confirma) {
            $errores['confirmar'] = 'Las contraseñas no coinciden.';
        }
        if ($errores) {
            json_respuesta(['ok' => false, 'mensaje' => 'Revisa los campos marcados.', 'errores' => $errores], 422);
        }
        // El rol nunca viene del formulario: todo registro público es "usuario".
        try {
            $st = db()->prepare('INSERT INTO usuarios (nombre, correo, clave, rol) VALUES (:nombre, :correo, :clave, \'usuario\')');
            $st->execute([
                ':nombre' => $nombre,
                ':correo' => $correo,
                ':clave'  => password_hash($clave, PASSWORD_DEFAULT),
            ]);
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') {
                json_respuesta([
                    'ok' => false,
                    'mensaje' => 'No fue posible crear la cuenta con esos datos.',
                    'errores' => ['correo' => 'Revisa el correo o inicia sesión si ya tienes una cuenta.'],
                ], 422);
            }
            throw $ex;
        }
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
