<?php
/**
 * API del CRUD de frases (AJAX, JSON).
 *   GET  ?accion=panel          -> lista (Read): las propias, o todas si eres admin
 *   POST accion=crear           -> Create (con imagen/PDF y texto enriquecido)
 *   POST accion=actualizar      -> Update
 *   POST accion=eliminar        -> Delete
 *   POST accion=aprobar         -> solo admin
 * Todo con PDO + sentencias preparadas, try/catch y validaciones.
 */
require_once __DIR__ . '/../includes/sesion.php';
ini_set('display_errors', '0');

const MAX_ARCHIVO = 2097152; // 2 MB
const TIPOS_PERMITIDOS = [
    'image/jpeg'      => ['jpg', 'imagen'],
    'image/png'       => ['png', 'imagen'],
    'image/webp'      => ['webp', 'imagen'],
    'application/pdf' => ['pdf', 'pdf'],
];

/** Valida los campos del formulario y devuelve los datos limpios. */
function leer_frase(): array
{
    $texto     = trim((string) ($_POST['texto'] ?? ''));
    $tema      = trim((string) ($_POST['tema'] ?? ''));
    $autor     = trim((string) ($_POST['autor'] ?? ''));
    $reflexionOriginal = (string) ($_POST['reflexion'] ?? '');
    $reflexion = limpiar_html($reflexionOriginal);
    $errores   = [];

    $st = db()->prepare('SELECT id FROM categorias WHERE id = :id OR clave = :clave LIMIT 1');
    $st->execute([':id' => (int) ($_POST['categoria_id'] ?? 0), ':clave' => (string) ($_POST['categoria'] ?? '')]);
    $categoria = $st->fetch();
    if (!$categoria) {
        $errores['categoria'] = 'Elige una de las categorías disponibles.';
    }
    if (mb_strlen($texto) < 10 || mb_strlen($texto) > 240) {
        $errores['texto'] = 'Escribe una frase de entre 10 y 240 caracteres.';
    }
    if (mb_strlen($autor) < 2 || mb_strlen($autor) > 30) {
        $errores['autor'] = 'Escribe un nombre de entre 2 y 30 caracteres.';
    }
    if (mb_strlen($tema) > 80) {
        $errores['tema'] = 'El tema no puede pasar de 80 caracteres.';
    }
    if (strlen($reflexionOriginal) > 20000 || mb_strlen($reflexion) > 6000) {
        $errores['reflexion'] = 'La reflexión es demasiado larga.';
    }
    if ($errores) {
        json_respuesta(['ok' => false, 'mensaje' => 'Revisa los campos marcados.', 'errores' => $errores], 422);
    }
    return [
        'categoria_id' => (int) $categoria['id'],
        'tema'         => $tema !== '' ? $tema : 'Propuesta personal',
        'texto'        => $texto,
        'autor'        => $autor,
        'reflexion'    => $reflexion !== '' ? $reflexion : null,
    ];
}

/** Valida y guarda la imagen/PDF subido. Devuelve [ruta, tipo] o null si no hubo archivo. */
function procesar_archivo(): ?array
{
    if (empty($_FILES['archivo']) || !is_array($_FILES['archivo']) || ($_FILES['archivo']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $f = $_FILES['archivo'];
    $tamano = (int) ($f['size'] ?? 0);
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE || $tamano > MAX_ARCHIVO) {
        json_error('El archivo es demasiado grande (máximo 2 MB).', 422);
    }
    if ($f['error'] !== UPLOAD_ERR_OK || $tamano < 1 || !is_uploaded_file((string) $f['tmp_name'])) {
        json_error('No se pudo subir el archivo. Inténtalo de nuevo.', 422);
    }
    // Se revisa el contenido real del archivo, no solo la extensión.
    $temporal = (string) $f['tmp_name'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($temporal);
    if (!is_string($mime) || !array_key_exists($mime, TIPOS_PERMITIDOS)) {
        json_error('Formato no permitido. Sube una imagen JPG, PNG, WEBP o un PDF.', 422);
    }
    if ($mime === 'application/pdf') {
        $contenido = file_get_contents($temporal);
        if ($contenido === false
            || !str_starts_with($contenido, '%PDF-')
            || !str_contains(substr($contenido, -2048), '%%EOF')
            || preg_match('#/(JavaScript|JS|Launch|EmbeddedFile|OpenAction|AA)\b#i', $contenido)) {
            json_error('El PDF no es válido o contiene funciones activas no permitidas.', 422);
        }
    } else {
        $tiposImagen = [
            'image/jpeg' => IMAGETYPE_JPEG,
            'image/png' => IMAGETYPE_PNG,
            'image/webp' => IMAGETYPE_WEBP,
        ];
        if (@exif_imagetype($temporal) !== $tiposImagen[$mime] || @getimagesize($temporal) === false) {
            json_error('La imagen no es válida.', 422);
        }
    }
    [$ext, $tipo] = TIPOS_PERMITIDOS[$mime];
    $carpeta = directorio_uploads();
    if (!is_dir($carpeta) && !mkdir($carpeta, 0750, true) && !is_dir($carpeta)) {
        json_error('El almacenamiento de archivos no está disponible.', 500);
    }
    if (!is_writable($carpeta)) {
        json_error('El almacenamiento de archivos no está disponible.', 500);
    }
    $nombre = bin2hex(random_bytes(16)) . '.' . $ext;
    $destino = $carpeta . DIRECTORY_SEPARATOR . $nombre;
    if (!move_uploaded_file($temporal, $destino)) {
        json_error('No se pudo guardar el archivo en el servidor.', 500);
    }
    @chmod($destino, 0640);
    return ['ruta' => 'uploads/' . $nombre, 'tipo' => $tipo];
}

function borrar_archivo(?string $ruta): void
{
    borrar_upload($ruta);
}

function obtener_frase(int $id): array
{
    $st = db()->prepare('SELECT * FROM frases WHERE id = :id');
    $st->execute([':id' => $id]);
    $frase = $st->fetch();
    if (!$frase) {
        json_error('La frase ya no existe.', 404);
    }
    return $frase;
}

/** Solo el administrador o el dueño de la frase pueden modificarla. */
function exigir_permiso(array $frase, array $usuario): void
{
    if ($usuario['rol'] !== 'admin' && (int) $frase['usuario_id'] !== (int) $usuario['id']) {
        json_error('No tienes permiso sobre esta frase.', 403);
    }
}

$usuario = api_requerir_login();

try {
    // READ
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $sql = "SELECT f.id, f.categoria_id, c.nombre AS categoria, f.tema, f.texto, f.autor, f.reflexion,
                       f.archivo, f.archivo_tipo, f.estado, f.usuario_id, u.nombre AS propietario
                FROM frases f
                INNER JOIN categorias c ON c.id = f.categoria_id
                LEFT JOIN usuarios u ON u.id = f.usuario_id";
        if ($usuario['rol'] === 'admin') {
            $st = db()->query($sql . " ORDER BY (f.estado = 'pendiente') DESC, f.id DESC");
        } else {
            $st = db()->prepare($sql . ' WHERE f.usuario_id = :uid ORDER BY f.id DESC');
            $st->execute([':uid' => $usuario['id']]);
        }
        $frases = $st->fetchAll();
        foreach ($frases as &$frase) {
            $frase['reflexion'] = limpiar_html((string) ($frase['reflexion'] ?? ''));
            if (ruta_fisica_upload(is_string($frase['archivo']) ? $frase['archivo'] : null) === null) {
                $frase['archivo'] = null;
                $frase['archivo_tipo'] = null;
            }
        }
        unset($frase);
        json_respuesta(['ok' => true, 'admin' => $usuario['rol'] === 'admin', 'frases' => $frases]);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_error('Método no permitido.', 405);
    }
    validar_csrf();
    $accion = $_POST['accion'] ?? '';

    // CREATE
    if ($accion === 'crear') {
        $d = leer_frase();
        $archivo = procesar_archivo();
        $estado = $usuario['rol'] === 'admin' ? 'aprobada' : 'pendiente';
        try {
            $st = db()->prepare('INSERT INTO frases (categoria_id, usuario_id, tema, texto, autor, reflexion, archivo, archivo_tipo, estado)
                                 VALUES (:cat, :uid, :tema, :texto, :autor, :reflexion, :archivo, :tipo, :estado)');
            $st->execute([
                ':cat' => $d['categoria_id'], ':uid' => $usuario['id'], ':tema' => $d['tema'],
                ':texto' => $d['texto'], ':autor' => $d['autor'], ':reflexion' => $d['reflexion'],
                ':archivo' => $archivo['ruta'] ?? null, ':tipo' => $archivo['tipo'] ?? null, ':estado' => $estado,
            ]);
        } catch (Throwable $ex) {
            borrar_archivo($archivo['ruta'] ?? null);
            throw $ex;
        }
        json_respuesta([
            'ok' => true,
            'mensaje' => $estado === 'aprobada' ? 'Frase publicada en ZENIT.' : 'Tu frase fue enviada y un administrador la revisará pronto.',
        ]);
    }

    // UPDATE
    if ($accion === 'actualizar') {
        $actual = obtener_frase((int) ($_POST['id'] ?? 0));
        exigir_permiso($actual, $usuario);
        $d = leer_frase();
        $nuevo = procesar_archivo();
        $ruta = $actual['archivo'];
        $tipo = $actual['archivo_tipo'];
        $cambiaArchivo = false;
        if ($nuevo !== null) {
            $ruta = $nuevo['ruta'];
            $tipo = $nuevo['tipo'];
            $cambiaArchivo = true;
        } elseif (!empty($_POST['quitar_archivo'])) {
            $ruta = null;
            $tipo = null;
            $cambiaArchivo = true;
        }
        // Si un usuario edita su frase, vuelve a revisión; el admin conserva el estado.
        $estado = $usuario['rol'] === 'admin' ? $actual['estado'] : 'pendiente';
        try {
            $st = db()->prepare('UPDATE frases SET categoria_id = :cat, tema = :tema, texto = :texto, autor = :autor,
                                 reflexion = :reflexion, archivo = :archivo, archivo_tipo = :tipo, estado = :estado
                                 WHERE id = :id');
            $st->execute([
                ':cat' => $d['categoria_id'], ':tema' => $d['tema'], ':texto' => $d['texto'], ':autor' => $d['autor'],
                ':reflexion' => $d['reflexion'], ':archivo' => $ruta, ':tipo' => $tipo, ':estado' => $estado,
                ':id' => $actual['id'],
            ]);
        } catch (Throwable $ex) {
            if ($nuevo !== null) {
                borrar_archivo($nuevo['ruta']);
            }
            throw $ex;
        }
        if ($cambiaArchivo) {
            borrar_archivo($actual['archivo']);
        }
        json_respuesta(['ok' => true, 'mensaje' => $usuario['rol'] === 'admin' ? 'Frase actualizada.' : 'Frase actualizada; volverá a revisión antes de publicarse.']);
    }

    // DELETE
    if ($accion === 'eliminar') {
        $actual = obtener_frase((int) ($_POST['id'] ?? 0));
        exigir_permiso($actual, $usuario);
        $st = db()->prepare('DELETE FROM frases WHERE id = :id');
        $st->execute([':id' => $actual['id']]);
        borrar_archivo($actual['archivo']);
        json_respuesta(['ok' => true, 'mensaje' => 'Frase eliminada.']);
    }

    // Moderación (solo administrador)
    if ($accion === 'aprobar') {
        api_requerir_admin();
        $actual = obtener_frase((int) ($_POST['id'] ?? 0));
        $st = db()->prepare("UPDATE frases SET estado = 'aprobada' WHERE id = :id");
        $st->execute([':id' => $actual['id']]);
        json_respuesta(['ok' => true, 'mensaje' => 'Frase aprobada y publicada.']);
    }

    json_error('Acción no válida.');
} catch (Throwable $ex) {
    error_log('ZENIT frases: ' . $ex->getMessage());
    json_error('Ocurrió un error en el servidor. Inténtalo más tarde.', 500);
}
