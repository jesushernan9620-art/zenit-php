<?php require_once __DIR__ . '/includes/sesion.php'; ?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#0b1020">
  <meta name="description" content="Conoce el propósito de ZENIT y a la persona detrás de este universo de palabras.">
  <title>Acerca de nosotros — ZENIT</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600;700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="css/styles.css" rel="stylesheet">
</head>
<body data-page="acerca">
  <a class="saltar" href="#contenido">Saltar al contenido</a>
  <header class="cabecera">
    <nav class="navbar navbar-expand-lg navbar-dark navegacion container contenedor" aria-label="Navegación principal">
      <a class="navbar-brand logo" href="index.php" aria-label="ZENIT, ir al inicio">ZENIT<img class="icono icono-logo" src="assets/icons/star.svg" alt="" aria-hidden="true"></a>
      <button class="navbar-toggler boton-menu" type="button" data-bs-toggle="collapse" data-bs-target="#menuPrincipal" aria-controls="menuPrincipal" aria-expanded="false" aria-label="Abrir menú">
        <img class="icono icono-menu" src="assets/icons/menu.svg" alt="" aria-hidden="true">
      </button>
      <div class="collapse navbar-collapse menu" id="menuPrincipal">
        <ul class="navbar-nav ms-auto lista-menu">
          <?php $pagina_menu = 'acerca'; include __DIR__ . '/includes/menu.php'; ?>
        </ul>
      </div>
    </nav>
  </header>
  <main id="contenido">


    <section class="portada-tema container contenedor pagina-acerca" aria-labelledby="titulo-principal">
      <div class="row align-items-center g-5">
        <div class="col-lg-6">
          <p class="etiqueta">Un proyecto hecho con intención</p>
          <h1 class="titulo-principal" id="titulo-principal">Un lugar para volver <em>a ti.</em></h1>
          <p class="descripcion">ZENIT nació para acompañar esos momentos en los que una palabra puede abrir espacio, dar calma o recordarte que no estás detenido: también estás creciendo.</p>
          <p class="texto-apoyo">Cada frase y cada sección busca ofrecer un respiro sin prisa, con respeto por todo lo que estás sintiendo.</p>
        </div>
        <div class="col-lg-6">
          <figure class="imagen-acerca">
            <img class="img-fluid" src="assets/zenit-universo.svg" alt="Ilustración original de un planeta luminoso y sus anillos bajo un cielo estrellado." width="1000" height="760">
            <figcaption class="pie-foto">Una pequeña imagen de nuestro universo compartido.</figcaption>
          </figure>
          <a class="btn boton-secundario boton-descarga" href="assets/zenit-universo.svg" download="zenit-universo.svg">Descargar la ilustración <img class="icono" src="assets/icons/arrow-down.svg" alt="" aria-hidden="true"></a>
        </div>
      </div>
    </section>


    <section class="seccion container contenedor" aria-labelledby="titulo-proposito">
      <div class="tarjeta-proposito">
        <p class="etiqueta">Una frase para guardar</p>
        <blockquote class="frase-proposito" id="titulo-proposito">“Incluso en tus noches más largas, dentro de ti sigue existiendo un lugar capaz de encontrar la luz.”</blockquote>
        <p class="texto-apoyo">Gracias por visitar ZENIT y hacer de este espacio parte de tu camino.</p>
      </div>
    </section>


    <section class="seccion container contenedor" aria-labelledby="titulo-contacto">
      <div class="contacto-acerca">
        <p class="etiqueta">Detrás de ZENIT</p>
        <h2 class="titulo-seccion" id="titulo-contacto">Creado por <em>Jesús Eduardo Hernández</em></h2>
        <p class="texto-apoyo">¿Quieres compartir una idea o ponerte en contacto? Puedes escribirme a:</p>
        <a class="enlace-correo" href="mailto:bernardohernandez.je@gmail.com">bernardohernandez.je@gmail.com</a>
      </div>
    </section>


  </main>
  <footer class="pie">
    <div class="container contenedor contenido-pie">
      <a class="logo logo-pie" href="index.php">ZENIT<img class="icono icono-logo" src="assets/icons/star.svg" alt="" aria-hidden="true"></a>
      <p class="nota-pie">Un universo dentro de ti. Hecho para acompañar, no para apresurar.</p>
      <a class="enlace-pie" href="constelacion.php">Tu constelación personal <img class="icono" src="assets/icons/arrow-up-right.svg" alt="" aria-hidden="true"></a>
    </div>
  </footer>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
  <script src="js/frases.php"></script>
  <script src="js/app.js"></script>
</body>
</html>
