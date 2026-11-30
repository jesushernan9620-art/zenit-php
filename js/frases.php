<?php
/**
 * Entrega al navegador el catálogo de frases desde MySQL (antes era js/frases.js)
 * junto con los datos de la sesión, para que app.js siga funcionando igual.
 * Visitantes: frases aprobadas. Usuarios: además sus propias frases pendientes.
 */
require_once __DIR__ . '/../includes/sesion.php';

header('Content-Type: application/javascript; charset=utf-8');
header('Cache-Control: no-store');

$usuario = usuario_actual();
$uid = $usuario['id'] ?? 0;
$frases = [];
$favoritos = [];
$errorCarga = '';

try {
    $sql = "SELECT f.id, c.clave AS categoria, f.tema, f.texto, f.autor, f.reflexion,
                   f.archivo, f.archivo_tipo, f.estado, f.usuario_id
            FROM frases f
            INNER JOIN categorias c ON c.id = f.categoria_id
            WHERE f.estado = 'aprobada' OR f.usuario_id = :uid
            ORDER BY f.id";
    $st = db()->prepare($sql);
    $st->execute([':uid' => $uid]);
    foreach ($st->fetchAll() as $f) {
        $archivoSeguro = ruta_fisica_upload(is_string($f['archivo']) ? $f['archivo'] : null) !== null
            ? $f['archivo']
            : '';
        $frases[] = [
            'id'          => (string) $f['id'],
            'categoria'   => $f['categoria'],
            'tema'        => $f['tema'],
            'texto'       => $f['texto'],
            'autor'       => $f['autor'],
            'reflexion'   => limpiar_html((string) ($f['reflexion'] ?? '')),
            'archivo'     => $archivoSeguro,
            'archivoTipo' => $archivoSeguro !== '' ? ($f['archivo_tipo'] ?? '') : '',
            'pendiente'   => $f['estado'] === 'pendiente',
        ];
    }
    if ($uid > 0) {
        $st = db()->prepare('SELECT frase_id FROM favoritos WHERE usuario_id = :uid');
        $st->execute([':uid' => $uid]);
        $favoritos = array_map('strval', array_column($st->fetchAll(), 'frase_id'));
    }
} catch (Throwable $ex) {
    error_log('ZENIT frases.php: ' . $ex->getMessage());
    $errorCarga = 'No se pudo conectar con la base de datos.';
}

$sesion = [
    'logueado'  => $usuario !== null,
    'nombre'    => $usuario['nombre'] ?? '',
    'rol'       => $usuario['rol'] ?? '',
    'csrf'      => token_csrf(),
    'favoritos' => $favoritos,
];
$opciones = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
?>
// Catálogo de frases generado desde MySQL.
window.ZENIT_FRASES = <?= json_encode($frases, $opciones) ?>;
window.ZENIT_SESION = <?= json_encode($sesion, $opciones) ?>;
window.ZENIT_ERROR = <?= json_encode($errorCarga, $opciones) ?>;
