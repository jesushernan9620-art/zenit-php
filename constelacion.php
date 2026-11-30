<?php require_once __DIR__ . '/includes/sesion.php'; ?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#0b1020">
  <meta name="description" content="Busca, guarda y comparte frases para tu universo personal.">
  <title>Mi constelación — ZENIT</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600;700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="css/styles.css" rel="stylesheet">
</head>
<body data-page="constelacion">
  <a class="saltar" href="#contenido">Saltar al contenido</a>
  <header class="cabecera">
    <nav class="navbar navbar-expand-lg navbar-dark navegacion container contenedor" aria-label="Navegación principal">
      <a class="navbar-brand logo" href="index.php" aria-label="ZENIT, ir al inicio">ZENIT<img class="icono icono-logo" src="assets/icons/star.svg" alt="" aria-hidden="true"></a>
      <button class="navbar-toggler boton-menu" type="button" data-bs-toggle="collapse" data-bs-target="#menuPrincipal" aria-controls="menuPrincipal" aria-expanded="false" aria-label="Abrir menú">
        <img class="icono icono-menu" src="assets/icons/menu.svg" alt="" aria-hidden="true">
      </button>
      <div class="collapse navbar-collapse menu" id="menuPrincipal">
        <ul class="navbar-nav ms-auto lista-menu">
          <?php $pagina_menu = 'constelacion'; include __DIR__ . '/includes/menu.php'; ?>
        </ul>
      </div>
    </nav>
  </header>
  <!-- Herramientas personales para buscar, guardar y proponer frases. -->
  <main id="contenido">


    <section class="portada-tema tema-personal container contenedor" aria-labelledby="titulo-principal">
      <p class="etiqueta">Tu mapa, tus palabras</p>
      <h1 class="titulo-principal" id="titulo-principal">Arma una constelación <em>a tu manera.</em></h1>
      <p class="descripcion">Busca lo que necesitas, guarda lo que te encuentre y deja aquí una frase tuya para volver a leerla.</p>
      <button class="btn boton-secundario boton-sorpresa" type="button" data-accion="aleatoria">Sorpréndeme con una frase <img class="icono" src="assets/icons/sparkle.svg" alt="" aria-hidden="true"></button>
      <div class="frase-aleatoria" id="frase-aleatoria" aria-live="polite"></div>
      <figure class="imagen-tema">
        <div class="marco-imagen-tema">
          <img src="assets/constelacion.webp" alt="Cielo profundo con estrellas dispersas y luz de galaxia." width="1200" height="800">
        </div>
        <figcaption class="pie-foto">Elige las estrellas que quieras conservar.</figcaption>
      </figure>
    </section>


    <section class="seccion container contenedor" aria-labelledby="titulo-busqueda">
      <div class="cabecera-seccion">
        <p class="etiqueta">Encuentra tu próxima señal</p>
        <h2 class="titulo-seccion" id="titulo-busqueda">Busca entre <em>las estrellas</em></h2>
      </div>
      <div class="filtros row g-3 m-0">
        <div class="campo-filtro col-md-7">
          <label class="etiqueta-campo" for="buscar-frase">Palabra o emoción</label>
          <input class="form-control campo" id="buscar-frase" type="search" placeholder="Ej. calma, volver, límites" autocomplete="off">
        </div>
        <div class="campo-filtro col-md-5">
          <label class="etiqueta-campo" for="filtro-categoria">Explorar una órbita</label>
          <select class="form-select campo" id="filtro-categoria">
            <option value="todas">Todas las categorías</option>
            <option value="amor">Amor</option>
            <option value="orgullo">Ego y orgullo</option>
            <option value="renacer">Renacer</option>
          </select>
        </div>
      </div>
      <div class="encabezado-lista">
        <h3 class="titulo-corto">El mapa completo</h3>
        <p class="texto-apoyo" id="contador-frases" aria-live="polite"></p>
      </div>
      <div class="rejilla-frases row g-3" id="lista-frases" aria-live="polite"></div>
    </section>


    <section class="seccion container contenedor" aria-labelledby="titulo-favoritos">
      <div class="cabecera-seccion">
        <p class="etiqueta">Para volver cuando quieras</p>
        <h2 class="titulo-seccion" id="titulo-favoritos">Tus frases <em>favoritas</em></h2>
      </div>
      <div class="rejilla-frases row g-3" id="lista-favoritos" aria-live="polite"></div>
    </section>


    <section class="seccion container contenedor" aria-labelledby="titulo-formulario">
      <div class="diseno-formulario row g-4">
        <div class="col-lg-5">
          <p class="etiqueta">Una estrella escrita por ti</p>
          <h2 class="titulo-seccion" id="titulo-formulario">Deja una frase <em>en tu universo</em></h2>
          <p class="texto-apoyo">Tu propuesta se guarda en la base de datos de ZENIT y un administrador la revisa antes de publicarla. Necesitas iniciar sesión para enviarla.</p>
        </div>
        <div class="col-lg-7">
          <form id="formulario-frase" class="formulario" novalidate>
            <div class="fila-formulario">
              <label class="etiqueta-campo" for="nombre-propuesta">Tu nombre o seudónimo</label>
              <input class="form-control campo" id="nombre-propuesta" name="nombre" type="text" maxlength="30" autocomplete="nickname" required aria-describedby="error-nombre">
              <small class="error" id="error-nombre" aria-live="polite" aria-atomic="true"></small>
            </div>
            <div class="fila-formulario">
              <label class="etiqueta-campo" for="categoria-propuesta">Categoría</label>
              <select class="form-select campo" id="categoria-propuesta" name="categoria" required aria-describedby="error-categoria">
                <option value="">Elige una categoría</option>
                <option value="amor">Amor</option>
                <option value="orgullo">Ego y orgullo</option>
                <option value="renacer">Renacer</option>
              </select>
              <small class="error" id="error-categoria" aria-live="polite" aria-atomic="true"></small>
            </div>
            <div class="fila-formulario">
              <label class="etiqueta-campo" for="texto-propuesta">Tu frase</label>
              <textarea class="form-control campo" id="texto-propuesta" name="frase" rows="4" minlength="10" maxlength="240" required aria-describedby="error-frase"></textarea>
              <small class="error" id="error-frase" aria-live="polite" aria-atomic="true"></small>
            </div>
            <div class="fila-formulario form-check casilla">
              <input class="form-check-input" id="aceptar-local" name="aceptar" type="checkbox" required aria-describedby="error-aceptar">
              <label class="form-check-label" for="aceptar-local">Entiendo que la frase será revisada antes de publicarse.</label>
              <small class="error" id="error-aceptar" aria-live="polite" aria-atomic="true"></small>
            </div>
            <button class="btn boton-primario" type="submit">Guardar en mi constelación <img class="icono" src="assets/icons/arrow-right.svg" alt="" aria-hidden="true"></button>
            <p class="respuesta" id="mensaje-formulario" role="status" aria-live="polite"></p>
          </form>
        </div>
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
  <script src="js/app.js"></script>
  <script src="js/formulario.js"></script>
</body>
</html>
