<?php require_once __DIR__ . '/includes/sesion.php'; ?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#0b1020">
  <meta name="description" content="ZENIT: frases originales para explorar tu propio universo.">
  <title>ZENIT — Un universo dentro de ti</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600;700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="css/styles.css" rel="stylesheet">
</head>
<body data-page="inicio">
  <a class="saltar" href="#contenido">Saltar al contenido</a>
  <!-- Cabecera compartida con la navegación del sitio. -->
  <header class="cabecera">
    <nav class="navbar navbar-expand-lg navbar-dark navegacion container contenedor" aria-label="Navegación principal">
      <a class="navbar-brand logo" href="index.php" aria-label="ZENIT, ir al inicio">ZENIT<img class="icono icono-logo" src="assets/icons/star.svg" alt="" aria-hidden="true"></a>
      <button class="navbar-toggler boton-menu" type="button" data-bs-toggle="collapse" data-bs-target="#menuPrincipal" aria-controls="menuPrincipal" aria-expanded="false" aria-label="Abrir menú">
        <img class="icono icono-menu" src="assets/icons/menu.svg" alt="" aria-hidden="true">
      </button>
      <div class="collapse navbar-collapse menu" id="menuPrincipal">
        <ul class="navbar-nav ms-auto lista-menu">
          <?php $pagina_menu = 'inicio'; include __DIR__ . '/includes/menu.php'; ?>
        </ul>
      </div>
    </nav>
  </header>
  <!-- Portada y contenido principal de la página de inicio. -->
  <main id="contenido">


    <section class="portada container contenedor" aria-labelledby="titulo-principal">
      <div class="portada-cuadricula row align-items-center g-4">
        <div class="texto-portada col-12 col-lg-7">
          <p class="etiqueta"><img class="icono" src="assets/icons/star.svg" alt="" aria-hidden="true"> Un lugar para volver a ti</p>
          <h1 class="titulo-principal" id="titulo-principal">Hay universos que <em>solo tú</em> sabes habitar.</h1>
          <p class="descripcion">ZENIT reúne palabras para esos días en los que necesitas mirar hacia adentro, soltar un poco de peso o recordar todo lo que aún puedes ser.</p>
          <div class="botones-portada">
            <a class="btn boton-primario" href="constelacion.php">Explorar frases <img class="icono" src="assets/icons/arrow-right.svg" alt="" aria-hidden="true"></a>
            <button class="btn boton-secundario" type="button" data-accion="aleatoria">Encontrar una señal <img class="icono" src="assets/icons/sparkle.svg" alt="" aria-hidden="true"></button>
          </div>
          <div class="frase-aleatoria" id="frase-aleatoria" aria-live="polite"></div>
        </div>
        <div class="imagen-portada-columna col-lg-5 d-none d-lg-flex">
          <figure class="marco-portada">
            <div class="marco-imagen-portada">
              <img class="img-fluid imagen-portada" src="assets/galaxia.webp" alt="Nebulosa violeta y azul iluminada por estrellas." width="1440" height="960">
            </div>
            <figcaption class="pie-foto">Un pequeño rincón del universo</figcaption>
          </figure>
        </div>
      </div>
      <p class="nota-desplazamiento"><img class="icono" src="assets/icons/arrow-down.svg" alt="" aria-hidden="true"> sigue tu propia órbita</p>
    </section>


    <section class="seccion container contenedor" aria-labelledby="titulo-categorias">
      <div class="cabecera-seccion cabecera-categorias row g-4">
        <div class="col-lg-7">
          <p class="etiqueta">Pequeños mapas para grandes días</p>
          <h2 class="titulo-seccion" id="titulo-categorias">¿Qué parte de tu universo <em>visitas hoy?</em></h2>
        </div>
        <div class="col-lg-5"><p class="texto-apoyo">No tienes que tenerlo todo resuelto. Empieza por la emoción que te trajo hasta aquí.</p></div>
      </div>
      <div class="rejilla-temas row g-3">
        <div class="columna-tema">
          <a class="tarjeta-tema fondo-amor" href="amor.php">
            <img class="icono-tema" src="assets/icons/moon.svg" alt="" aria-hidden="true">
            <span class="numero-tema">01 / sentir</span>
            <h3>Amor</h3>
            <span class="enlace-tema">Entrar en órbita <img class="icono" src="assets/icons/arrow-up-right.svg" alt="" aria-hidden="true"></span>
          </a>
        </div>
        <div class="columna-tema">
          <a class="tarjeta-tema fondo-orgullo" href="orgullo.php">
            <img class="icono-tema" src="assets/icons/star.svg" alt="" aria-hidden="true">
            <span class="numero-tema">02 / sostenerte</span>
            <h3>Ego y orgullo</h3>
            <span class="enlace-tema">Reconocer tu valor <img class="icono" src="assets/icons/arrow-up-right.svg" alt="" aria-hidden="true"></span>
          </a>
        </div>
        <div class="columna-tema">
          <a class="tarjeta-tema fondo-renacer" href="renacer.php">
            <img class="icono-tema" src="assets/icons/sunrise.svg" alt="" aria-hidden="true">
            <span class="numero-tema">03 / avanzar</span>
            <h3>Renacer</h3>
            <span class="enlace-tema">Volver a empezar <img class="icono" src="assets/icons/arrow-up-right.svg" alt="" aria-hidden="true"></span>
          </a>
        </div>
      </div>
    </section>


    <section class="seccion container contenedor" aria-labelledby="titulo-momentos">
      <div class="cabecera-seccion">
        <p class="etiqueta">También hay espacio para lo que duele</p>
        <h2 class="titulo-seccion" id="titulo-momentos">Palabras para <em>cada momento</em></h2>
        <p class="texto-apoyo">Elige lo que se parece a lo que sientes. No tienes que atravesarlo todo de una vez.</p>
      </div>
      <div class="rejilla-momentos row g-4">
        <div class="columna-momento">
          <a class="enlace-momento" href="constelacion.php?buscar=Tristeza">Tristeza <span>Tomarte el tiempo que necesitas</span></a>
        </div>
        <div class="columna-momento">
          <a class="enlace-momento" href="constelacion.php?buscar=Desamor">Desamor <span>Soltar sin negar lo que sentiste</span></a>
        </div>
        <div class="columna-momento">
          <a class="enlace-momento" href="constelacion.php?buscar=Enojo">Enojo <span>Escuchar lo que tu límite señala</span></a>
        </div>
        <div class="columna-momento">
          <a class="enlace-momento" href="constelacion.php?buscar=Odio%20y%20resentimiento">Odio y resentimiento <span>Encontrar espacio para cuidarte</span></a>
        </div>
        <div class="columna-momento">
          <a class="enlace-momento" href="constelacion.php?buscar=Sentimentalismo">Sentimentalismo <span>Hacer lugar a lo que sientes</span></a>
        </div>
        <div class="columna-momento">
          <a class="enlace-momento" href="constelacion.php?buscar=P%C3%A9rdida">Pérdida <span>Recordar a tu manera</span></a>
        </div>
        <div class="columna-momento">
          <a class="enlace-momento" href="constelacion.php?buscar=Motivaci%C3%B3n%20despu%C3%A9s%20de%20un%20momento%20dif%C3%ADcil">Volver a empezar <span>Un paso pequeño también cuenta</span></a>
        </div>
      </div>
    </section>


    <section class="seccion seccion-frases" aria-labelledby="titulo-destacadas">
      <div class="container contenedor">
        <div class="cabecera-seccion cabecera-destacadas">
          <div>
            <p class="etiqueta">Una pausa entre estrellas</p>
            <h2 class="titulo-seccion" id="titulo-destacadas">Palabras para <em>quedarte</em></h2>
          </div>
          <a class="enlace" href="constelacion.php">Ver todas las frases <img class="icono" src="assets/icons/arrow-right.svg" alt="" aria-hidden="true"></a>
        </div>
        <div class="rejilla-frases row g-3" id="lista-frases" aria-live="polite"></div>
      </div>
    </section>


  </main>
  <p class="aviso container contenedor" id="mensaje-global" role="status" aria-live="polite"></p>
  <!-- Pie con enlaces de regreso a las secciones principales. -->
  <footer class="pie">
    <div class="container contenedor contenido-pie">
      <a class="logo logo-pie" href="index.php">ZENIT<img class="icono icono-logo" src="assets/icons/star.svg" alt="" aria-hidden="true"></a>
      <p class="nota-pie">Un universo dentro de ti. Hecho para acompañar, no para apresurar.</p>
      <a class="enlace-pie" href="constelacion.php">Tu constelación personal <img class="icono" src="assets/icons/arrow-up-right.svg" alt="" aria-hidden="true"></a>
    </div>
  </footer>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script src="js/frases.php"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
  <script src="js/app.js"></script>
</body>
</html>
