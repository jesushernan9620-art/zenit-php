<?php
require_once __DIR__ . '/includes/sesion.php';
if (esta_logueado()) {
    header('Location: panel.php');
    exit;
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#0b1020">
  <meta name="description" content="Crea tu cuenta de ZENIT.">
  <title>Crear cuenta — ZENIT</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600;700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="css/styles.css" rel="stylesheet">
</head>
<body data-page="login">
  <a class="saltar" href="#contenido">Saltar al contenido</a>
  <header class="cabecera">
    <nav class="navbar navbar-expand-lg navbar-dark navegacion container contenedor" aria-label="Navegación principal">
      <a class="navbar-brand logo" href="index.php" aria-label="ZENIT, ir al inicio">ZENIT<img class="icono icono-logo" src="assets/icons/star.svg" alt="" aria-hidden="true"></a>
      <button class="navbar-toggler boton-menu" type="button" data-bs-toggle="collapse" data-bs-target="#menuPrincipal" aria-controls="menuPrincipal" aria-expanded="false" aria-label="Abrir menú">
        <img class="icono icono-menu" src="assets/icons/menu.svg" alt="" aria-hidden="true">
      </button>
      <div class="collapse navbar-collapse menu" id="menuPrincipal">
        <ul class="navbar-nav ms-auto lista-menu">
          <?php $pagina_menu = 'login'; include __DIR__ . '/includes/menu.php'; ?>
        </ul>
      </div>
    </nav>
  </header>
  <!-- Presentación de la categoría y sus frases seleccionadas. -->
  <main id="contenido">

    <section class="portada-tema tema-personal container contenedor" aria-labelledby="titulo-principal">
      <p class="etiqueta">Un lugar para ti</p>
      <h1 class="titulo-principal" id="titulo-principal">Crea tu cuenta <em>en ZENIT.</em></h1>
      <p class="descripcion">Con tu cuenta puedes guardar favoritas y proponer frases que un administrador revisará.</p>
    </section>

    <section class="seccion container contenedor" aria-labelledby="titulo-registro">
      <div class="row justify-content-center">
        <div class="col-lg-6">
          <h2 class="visually-hidden" id="titulo-registro">Formulario de registro</h2>
          <form id="formulario-registro" class="formulario" novalidate>
          <div class="fila-formulario">
            <label class="etiqueta-campo" for="nombre">Tu nombre o seudónimo</label>
            <input class="form-control campo" id="nombre" name="nombre" type="text" minlength="2" maxlength="60" required autocomplete="nickname" aria-describedby="error-nombre">
            <small class="error" id="error-nombre" aria-live="polite" aria-atomic="true"></small>
          </div>
          <div class="fila-formulario">
            <label class="etiqueta-campo" for="correo">Correo electrónico</label>
            <input class="form-control campo" id="correo" name="correo" type="email" maxlength="120" required autocomplete="email" aria-describedby="error-correo">
            <small class="error" id="error-correo" aria-live="polite" aria-atomic="true"></small>
          </div>
          <div class="fila-formulario">
            <label class="etiqueta-campo" for="clave">Contraseña (mínimo 8, con letras y números)</label>
            <input class="form-control campo" id="clave" name="clave" type="password" minlength="8" maxlength="128" required autocomplete="new-password" aria-describedby="error-clave">
            <small class="error" id="error-clave" aria-live="polite" aria-atomic="true"></small>
          </div>
          <div class="fila-formulario">
            <label class="etiqueta-campo" for="confirmar">Confirmar contraseña</label>
            <input class="form-control campo" id="confirmar" name="confirmar" type="password" maxlength="128" required autocomplete="new-password" aria-describedby="error-confirmar">
            <small class="error" id="error-confirmar" aria-live="polite" aria-atomic="true"></small>
          </div>
            <button class="btn boton-primario" type="submit">Crear cuenta <img class="icono" src="assets/icons/arrow-right.svg" alt="" aria-hidden="true"></button>
            <p class="respuesta" id="mensaje-formulario" role="status" aria-live="polite"></p>
            <p class="texto-apoyo">¿Ya tienes cuenta? <a class="enlace" href="login.php">Inicia sesión</a></p>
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
  <script src="js/auth.js"></script>
  </body>
</html>
