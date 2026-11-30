<?php require_once __DIR__ . '/includes/sesion.php'; ?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#0b1020">
  <meta name="description" content="Frases sobre dignidad, confianza, límites y orgullo personal.">
  <title>Ego y orgullo — ZENIT</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600;700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="css/styles.css" rel="stylesheet">
</head>
<body data-page="orgullo">
  <a class="saltar" href="#contenido">Saltar al contenido</a>
  <header class="cabecera">
    <nav class="navbar navbar-expand-lg navbar-dark navegacion container contenedor" aria-label="Navegación principal">
      <a class="navbar-brand logo" href="index.php" aria-label="ZENIT, ir al inicio">ZENIT<img class="icono icono-logo" src="assets/icons/star.svg" alt="" aria-hidden="true"></a>
      <button class="navbar-toggler boton-menu" type="button" data-bs-toggle="collapse" data-bs-target="#menuPrincipal" aria-controls="menuPrincipal" aria-expanded="false" aria-label="Abrir menú">
        <img class="icono icono-menu" src="assets/icons/menu.svg" alt="" aria-hidden="true">
      </button>
      <div class="collapse navbar-collapse menu" id="menuPrincipal">
        <ul class="navbar-nav ms-auto lista-menu">
          <?php $pagina_menu = 'orgullo'; include __DIR__ . '/includes/menu.php'; ?>
        </ul>
      </div>
    </nav>
  </header>
  <!-- Presentación de la categoría y sus frases seleccionadas. -->
  <main id="contenido">


    <section class="portada-tema container contenedor tema-orgullo" aria-labelledby="titulo-principal">
      <p class="etiqueta">02 / sostener tu propio nombre</p>
      <h1 class="titulo-principal" id="titulo-principal">Tu paz también merece <em>un límite.</em></h1>
      <p class="descripcion">Recordatorios para elegirte sin pedir disculpas, confiar en tu camino y no negociar lo que te hace bien.</p>
      <div class="temas" aria-label="Temas de esta sección">
        <span>dignidad</span>
        <span>confianza</span>
        <span>límites</span>
        <span>ambición</span>
      </div>
      <figure class="imagen-tema">
        <div class="marco-imagen-tema">
          <img class="img-fluid" src="assets/orgullo.webp" alt="Olas oscuras y firmes que avanzan hacia la orilla." width="1200" height="800">
        </div>
        <figcaption class="pie-foto">Tu calma también merece espacio para existir.</figcaption>
      </figure>
    </section>


    <section class="seccion container contenedor" aria-labelledby="titulo-frases">
      <div class="cabecera-seccion">
        <p class="etiqueta">Una órbita que te pertenece</p>
        <h2 class="titulo-seccion" id="titulo-frases">No te hagas pequeño para <em>caber</em></h2>
      </div>
      <div class="rejilla-frases row g-3" id="lista-frases" aria-live="polite"></div>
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
</body>
</html>
