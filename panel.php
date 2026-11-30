<?php
require_once __DIR__ . '/includes/sesion.php';
requerir_login();
$categorias = [];
try {
    $categorias = db()->query('SELECT id, nombre FROM categorias ORDER BY id')->fetchAll();
} catch (Throwable $ex) {
    error_log('ZENIT panel: ' . $ex->getMessage());
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#0b1020">
  <meta name="description" content="Panel para crear, editar y eliminar tus frases en ZENIT.">
  <title>Mi panel — ZENIT</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600;700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="css/styles.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css" rel="stylesheet">
</head>
<body data-page="panel">
  <a class="saltar" href="#contenido">Saltar al contenido</a>
  <header class="cabecera">
    <nav class="navbar navbar-expand-lg navbar-dark navegacion container contenedor" aria-label="Navegación principal">
      <a class="navbar-brand logo" href="index.php" aria-label="ZENIT, ir al inicio">ZENIT<img class="icono icono-logo" src="assets/icons/star.svg" alt="" aria-hidden="true"></a>
      <button class="navbar-toggler boton-menu" type="button" data-bs-toggle="collapse" data-bs-target="#menuPrincipal" aria-controls="menuPrincipal" aria-expanded="false" aria-label="Abrir menú">
        <img class="icono icono-menu" src="assets/icons/menu.svg" alt="" aria-hidden="true">
      </button>
      <div class="collapse navbar-collapse menu" id="menuPrincipal">
        <ul class="navbar-nav ms-auto lista-menu">
          <?php $pagina_menu = 'panel'; include __DIR__ . '/includes/menu.php'; ?>
        </ul>
      </div>
    </nav>
  </header>
  <!-- Presentación de la categoría y sus frases seleccionadas. -->
  <main id="contenido">

    <section class="portada-tema tema-personal container contenedor" aria-labelledby="titulo-principal">
      <p class="etiqueta"><?= es_admin() ? 'Panel de administración' : 'Mi panel' ?></p>
      <h1 class="titulo-principal" id="titulo-principal">Hola, <em><?= e(usuario_actual()['nombre']) ?>.</em></h1>
      <p class="descripcion"><?= es_admin()
          ? 'Como administrador puedes crear, editar, aprobar y eliminar cualquier frase, y gestionar a los usuarios.'
          : 'Aquí puedes crear, editar y eliminar tus propias frases. Cada frase nueva se revisa antes de publicarse.' ?></p>
    </section>

    <section class="seccion container contenedor" aria-labelledby="titulo-editor">
      <div class="cabecera-seccion">
        <p class="etiqueta" id="etiqueta-modo">Crear</p>
        <h2 class="titulo-seccion" id="titulo-editor">Una estrella <em>nueva</em></h2>
      </div>
      <form id="formulario-panel" class="formulario" novalidate enctype="multipart/form-data">
        <input type="hidden" id="frase-id" value="">
        <div class="row g-3">
          <div class="col-md-5 fila-formulario">
            <label class="etiqueta-campo" for="categoria">Categoría</label>
            <select class="form-select campo" id="categoria" required aria-describedby="error-categoria">
              <option value="">Elige una categoría</option>
<?php foreach ($categorias as $c): ?>
              <option value="<?= (int) $c['id'] ?>"><?= e($c['nombre']) ?></option>
<?php endforeach; ?>
            </select>
            <small class="error" id="error-categoria" aria-live="polite" aria-atomic="true"></small>
          </div>
          <div class="col-md-7 fila-formulario">
            <label class="etiqueta-campo" for="tema">Tema (opcional)</label>
            <input class="form-control campo" id="tema" type="text" maxlength="80" placeholder="Ej. Amor propio" aria-describedby="error-tema">
            <small class="error" id="error-tema" aria-live="polite" aria-atomic="true"></small>
          </div>
        </div>
        <div class="fila-formulario">
          <label class="etiqueta-campo" for="texto">Tu frase</label>
          <textarea class="form-control campo" id="texto" rows="3" minlength="10" maxlength="240" required aria-describedby="error-texto"></textarea>
          <small class="error" id="error-texto" aria-live="polite" aria-atomic="true"></small>
        </div>
        <div class="fila-formulario">
          <label class="etiqueta-campo" for="autor">Nombre o seudónimo que se mostrará</label>
          <input class="form-control campo" id="autor" type="text" minlength="2" maxlength="30" required value="<?= e(usuario_actual()['nombre']) ?>" aria-describedby="error-autor">
          <small class="error" id="error-autor" aria-live="polite" aria-atomic="true"></small>
        </div>
        <div class="fila-formulario">
          <span class="etiqueta-campo" id="etiqueta-reflexion">Reflexión (texto enriquecido, opcional)</span>
          <div class="editor-envoltura"><div id="editor" aria-labelledby="etiqueta-reflexion"></div></div>
          <small class="error" id="error-reflexion" aria-live="polite" aria-atomic="true"></small>
        </div>
        <div class="fila-formulario">
          <label class="etiqueta-campo" for="archivo">Imagen o PDF (opcional, máximo 2 MB)</label>
          <input class="form-control campo" id="archivo" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf" aria-describedby="error-archivo">
          <small class="error" id="error-archivo" aria-live="polite" aria-atomic="true"></small>
          <div class="form-check casilla d-none" id="bloque-quitar">
            <input class="form-check-input" id="quitar-archivo" type="checkbox">
            <label class="form-check-label" for="quitar-archivo">Quitar el archivo actual (<span id="nombre-archivo-actual"></span>)</label>
          </div>
        </div>
        <div class="botones-portada">
          <button class="btn boton-primario" type="submit" id="boton-guardar">Guardar frase <img class="icono" src="assets/icons/arrow-right.svg" alt="" aria-hidden="true"></button>
          <button class="btn boton-secundario d-none" type="button" id="boton-cancelar">Cancelar edición</button>
        </div>
        <p class="respuesta" id="mensaje-formulario" role="status" aria-live="polite"></p>
      </form>
    </section>

    <section class="seccion container contenedor" aria-labelledby="titulo-lista">
      <div class="cabecera-seccion">
        <p class="etiqueta"><?= es_admin() ? 'Todas las frases del sitio' : 'Lo que has compartido' ?></p>
        <h2 class="titulo-seccion" id="titulo-lista"><?= es_admin() ? 'Moderación <em>y catálogo</em>' : 'Tus frases <em>en ZENIT</em>' ?></h2>
      </div>
      <div class="table-responsive">
        <table class="table table-dark table-hover align-middle panel-tabla">
          <thead>
            <tr><th scope="col">Frase</th><th scope="col">Categoría</th><th scope="col">Estado</th><th scope="col">Archivo</th><?php if (es_admin()): ?><th scope="col">Dueño</th><?php endif; ?><th scope="col" class="text-end">Acciones</th></tr>
          </thead>
          <tbody id="tabla-frases"><tr><td colspan="6" class="vacio">Cargando…</td></tr></tbody>
        </table>
      </div>
    </section>

  </main>
  <p class="aviso container contenedor" id="mensaje-global" role="status" aria-live="polite"></p>
  <footer class="pie">
    <div class="container contenedor contenido-pie">
      <a class="logo logo-pie" href="index.php">ZENIT<img class="icono icono-logo" src="assets/icons/star.svg" alt="" aria-hidden="true"></a>
      <p class="nota-pie">Un universo dentro de ti. Hecho para acompañar, no para apresurar.</p>
      <a class="enlace-pie" href="constelacion.php">Tu constelación personal <img class="icono" src="assets/icons/arrow-up-right.svg" alt="" aria-hidden="true"></a>
    </div>
  </footer>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
  <script src="js/frases.php"></script>
  <script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js"></script>
  <script src="js/panel.js"></script>
<?php if (isset($_GET['denegado'])): ?>
  <script>Swal.fire({ icon: "warning", title: "Acceso restringido", text: "Esa sección es solo para administradores.", background: "#17172d", color: "#f0edf8", confirmButtonColor: "#a99ae8" });</script>
<?php endif; ?>
  </body>
</html>
