<?php
declare(strict_types=1);

putenv('APP_ENV=testing');
putenv('SESSION_DRIVER=files');
ini_set('session.save_path', sys_get_temp_dir());

require_once dirname(__DIR__) . '/includes/sesion.php';

$pruebas = 0;
$fallos = [];

function comprobar(bool $condicion, string $mensaje): void
{
    global $pruebas, $fallos;
    $pruebas++;
    if (!$condicion) {
        $fallos[] = $mensaje;
    }
}

$limpio = limpiar_html('<p onclick="alert(1)">Hola <strong>ZENIT</strong><script>alert(1)</script></p>');
comprobar(str_contains($limpio, '<p>'), 'Conserva párrafos permitidos.');
comprobar(str_contains($limpio, '<strong>ZENIT</strong>'), 'Conserva formato permitido.');
comprobar(!str_contains(strtolower($limpio), 'script'), 'Elimina scripts.');
comprobar(!str_contains(strtolower($limpio), 'onclick'), 'Elimina atributos de evento.');

$enlace = limpiar_html('<a href="https://example.com/ruta?q=1">Seguro</a>');
comprobar(str_contains($enlace, 'rel="noopener noreferrer"'), 'Protege enlaces externos.');
comprobar(str_contains($enlace, 'target="_blank"'), 'Abre enlaces externos sin acceso al opener.');

foreach ([
    '<a href="javascript:alert(1)">X</a>',
    '<a href="java&#x09;script:alert(1)">X</a>',
    '<a href="data:text/html,boom">X</a>',
    '<svg><script>alert(1)</script></svg>',
    '<img src=x onerror=alert(1)>',
    '<iframe srcdoc="<script>alert(1)</script>"></iframe>',
] as $ataque) {
    $resultado = strtolower(limpiar_html($ataque));
    comprobar(!preg_match('/javascript:|data:text|<script|<svg|<img|<iframe|onerror/', $resultado), 'Neutraliza: ' . $ataque);
}

comprobar(e('"<script>') === '&quot;&lt;script&gt;', 'Escapa salida HTML.');
comprobar(url_http_segura('https://example.com/a'), 'Acepta HTTPS absoluto.');
comprobar(!url_http_segura('javascript:alert(1)'), 'Rechaza javascript:.');
comprobar(!url_http_segura("https://example.com\n.evil.test"), 'Rechaza controles en URL.');

comprobar(ruta_fisica_upload('../config/conexion.php') === null, 'Bloquea traversal de uploads.');
comprobar(ruta_fisica_upload('uploads/abcdefabcdefabcdefabcdef.php') === null, 'Bloquea extensiones ejecutables.');
comprobar(ruta_fisica_upload('uploads/abcdefabcdefabcdefabcdef.jpg') !== null, 'Acepta nombre histórico válido.');
comprobar(ruta_fisica_upload('uploads/abcdefabcdefabcdefabcdefabcdefab.pdf') !== null, 'Acepta nombre nuevo válido.');

$schema = file_get_contents(dirname(__DIR__) . '/database/zenit.sql');
$migracion = file_get_contents(dirname(__DIR__) . '/database/migrations/001_security.sql');
comprobar($schema !== false && stripos($schema, 'DROP TABLE') === false, 'El esquema inicial no elimina tablas.');
comprobar($migracion !== false && stripos($migracion, 'DROP TABLE') === false, 'La migración no elimina tablas.');
comprobar($schema !== false && !str_contains($schema, 'admin@zenit.com'), 'El esquema no incluye credenciales demo.');

if ($fallos) {
    fwrite(STDERR, "FALLARON " . count($fallos) . " de {$pruebas} pruebas:\n- " . implode("\n- ", $fallos) . "\n");
    exit(1);
}

fwrite(STDOUT, "OK: {$pruebas} pruebas de seguridad.\n");
