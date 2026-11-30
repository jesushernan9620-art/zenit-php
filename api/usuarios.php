<?php
/**
 * API de administración de usuarios (solo rol admin).
 *   GET  -> lista de usuarios
 *   POST accion=cambiar_rol | eliminar
 */
require_once __DIR__ . '/../includes/sesion.php';
ini_set('display_errors', '0');

$admin = api_requerir_admin();

try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $st = db()->query('SELECT u.id, u.nombre, u.correo, u.rol, u.creado,
                                  (SELECT COUNT(*) FROM frases f WHERE f.usuario_id = u.id) AS total_frases
                           FROM usuarios u ORDER BY u.id');
        json_respuesta(['ok' => true, 'yo' => (int) $admin['id'], 'usuarios' => $st->fetchAll()]);
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_error('Método no permitido.', 405);
    }
    validar_csrf();
    $accion = $_POST['accion'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    if ($id === (int) $admin['id']) {
        json_error('No puedes modificar tu propia cuenta desde aquí.', 422);
    }
    $st = db()->prepare('SELECT id FROM usuarios WHERE id = :id');
    $st->execute([':id' => $id]);
    if (!$st->fetch()) {
        json_error('El usuario ya no existe.', 404);
    }

    if ($accion === 'cambiar_rol') {
        $rol = (string) ($_POST['rol'] ?? '');
        if (!in_array($rol, ['admin', 'usuario'], true)) {
            json_error('Rol no válido.', 422);
        }
        $st = db()->prepare('UPDATE usuarios SET rol = :rol WHERE id = :id');
        $st->execute([':rol' => $rol, ':id' => $id]);
        json_respuesta(['ok' => true, 'mensaje' => 'Rol actualizado.']);
    }

    if ($accion === 'eliminar') {
        // Se borran también sus frases y los archivos que subió.
        $pdo = db();
        $pdo->beginTransaction();
        $st = $pdo->prepare('SELECT archivo FROM frases WHERE usuario_id = :id AND archivo IS NOT NULL');
        $st->execute([':id' => $id]);
        $archivos = array_column($st->fetchAll(), 'archivo');
        $pdo->prepare('DELETE FROM frases WHERE usuario_id = :id')->execute([':id' => $id]);
        $pdo->prepare('DELETE FROM usuarios WHERE id = :id')->execute([':id' => $id]);
        $pdo->commit();
        foreach ($archivos as $ruta) {
            if (preg_match('#^uploads/[a-f0-9]{24}\.(jpg|png|webp|pdf)$#', $ruta)) {
                @unlink(__DIR__ . '/../' . $ruta);
            }
        }
        json_respuesta(['ok' => true, 'mensaje' => 'Usuario eliminado.']);
    }

    json_error('Acción no válida.');
} catch (Throwable $ex) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('ZENIT usuarios: ' . $ex->getMessage());
    json_error('Ocurrió un error en el servidor. Inténtalo más tarde.', 500);
}
