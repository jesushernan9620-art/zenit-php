<?php
/**
 * Elementos <li> del menú principal. Cambian según el rol:
 * visitante (Ingresar), usuario (Mi panel, Salir) y admin (además Usuarios).
 * Antes de incluirlo se define $pagina_menu con la página actual.
 */
$p = $pagina_menu ?? '';
$clase = function (string $n) use ($p): string {
    return $p === $n ? ' actual active' : '';
};
$aria = function (string $n) use ($p): string {
    return $p === $n ? ' aria-current="page"' : '';
};
?>
<li class="nav-item"><a class="nav-link enlace-menu<?= $clase('inicio') ?>"<?= $aria('inicio') ?> href="index.php">Inicio</a></li>
          <li class="nav-item"><a class="nav-link enlace-menu<?= $clase('amor') ?>"<?= $aria('amor') ?> href="amor.php">Amor</a></li>
          <li class="nav-item"><a class="nav-link enlace-menu destacado<?= $clase('constelacion') ?>"<?= $aria('constelacion') ?> href="constelacion.php">Mi constelación <img class="icono" src="assets/icons/arrow-up-right.svg" alt="" aria-hidden="true"></a></li>
          <li class="nav-item"><a class="nav-link enlace-menu<?= $clase('acerca') ?>"<?= $aria('acerca') ?> href="acerca.php">Acerca de</a></li>
<?php if (esta_logueado()): ?>
          <li class="nav-item"><a class="nav-link enlace-menu<?= $clase('panel') ?>"<?= $aria('panel') ?> href="panel.php">Mi panel</a></li>
<?php if (es_admin()): ?>
          <li class="nav-item"><a class="nav-link enlace-menu<?= $clase('usuarios') ?>"<?= $aria('usuarios') ?> href="usuarios.php">Usuarios</a></li>
<?php endif; ?>
          <li class="nav-item">
            <form method="post" action="logout.php" class="d-inline">
              <input type="hidden" name="csrf" value="<?= e(token_csrf()) ?>">
              <button type="submit" class="nav-link enlace-menu border-0 bg-transparent">Salir</button>
            </form>
          </li>
<?php else: ?>
          <li class="nav-item"><a class="nav-link enlace-menu<?= $clase('login') ?>"<?= $aria('login') ?> href="login.php">Ingresar</a></li>
<?php endif; ?>
