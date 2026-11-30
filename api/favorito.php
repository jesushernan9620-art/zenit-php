<?php
/** Marca o quita una frase de favoritos del usuario con sesión (AJAX). */
require_once __DIR__ . '/../includes/sesion.php';
ini_set('display_errors', '0');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Método no permitido.', 405);
}
$usuario = api_requerir_login();
validar_csrf();

try {
    $id = (int) ($_POST['id'] ?? 0);
    $st = db()->prepare("SELECT id FROM frases WHERE id = :id AND (estado = 'aprobada' OR usuario_id = :uid)");
    $st->execute([':id' => $id, ':uid' => $usuario['id']]);
    if (!$st->fetch()) {
        json_error('No encontramos esa frase.', 404);
    }
    $st = db()->prepare('SELECT 1 FROM favoritos WHERE usuario_id = :uid AND frase_id = :id');
    $st->execute([':uid' => $usuario['id'], ':id' => $id]);
    if ($st->fetch()) {
        $st = db()->prepare('DELETE FROM favoritos WHERE usuario_id = :uid AND frase_id = :id');
        $st->execute([':uid' => $usuario['id'], ':id' => $id]);
        json_respuesta(['ok' => true, 'activo' => false]);
    }
    $st = db()->prepare('INSERT INTO favoritos (usuario_id, frase_id) VALUES (:uid, :id)');
    $st->execute([':uid' => $usuario['id'], ':id' => $id]);
    json_respuesta(['ok' => true, 'activo' => true]);
} catch (Throwable $ex) {
    error_log('ZENIT favorito: ' . $ex->getMessage());
    json_error('No se pudo actualizar tus favoritas.', 500);
}
