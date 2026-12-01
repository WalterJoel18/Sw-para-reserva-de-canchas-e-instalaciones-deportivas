<?php
/**
 * Cabecera común. Cada página define $titulo y, si corresponde, $activo.
 */
$titulo = $titulo ?? (APP_NOMBRE . ' - Reserva de Canchas');
$activo = $activo ?? '';
$usuarioSesion = usuario_actual();
$enlacesNav = [
    'inicio'   => ['index.php', 'Inicio'],
    'catalogo' => ['catalogo.php', 'Explorar Canchas'],
    'normas'   => ['normas.php', 'Normas y Calzado'],
    'contacto' => ['contacto.php', 'Contacto'],
    'reservas' => ['reservas.php', 'Mis Reservas'],
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($titulo) ?></title>
  <link rel="stylesheet" href="css/estilos.css?v=8">
  <link rel="stylesheet" href="css/componentes.css?v=8">
  <link rel="stylesheet" href="css/responsive.css?v=8">
  <link rel="stylesheet" href="css/extra.css?v=8">
</head>
<body>

  <a class="saltar-contenido" href="#contenido">Ir al contenido principal</a>

  <!-- Cabecera -->
  <header class="header-principal">
    <div class="contenedor nav-contenedor">
      <a href="index.php" class="logo-marca">
        <span class="logo-icono">
          <img src="img/iconos/iconologomarca.svg" alt="" width="22" height="22">
        </span>
        <span>Birrias de One</span>
      </a>

      <nav aria-label="Navegación principal">
        <input type="checkbox" id="nav-toggle" class="nav-toggle-checkbox" aria-label="Abrir menú de navegación">
        <label for="nav-toggle" class="btn-hamburguesa">
          <span class="solo-lectores">Menú principal</span>
          <svg viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
        </label>
        <ul class="nav-enlaces">
          <?php foreach ($enlacesNav as $clave => [$destino, $texto]): ?>
            <li>
              <a href="<?= e($destino) ?>"<?= $activo === $clave ? ' class="activo" aria-current="page"' : '' ?>><?= e($texto) ?></a>
            </li>
          <?php endforeach; ?>
        </ul>
      </nav>

      <div class="nav-usuario">
        <?php if ($usuarioSesion): ?>
          <div class="nav-usuario-sesion">
            <?php if ($usuarioSesion['rol'] === 'admin'): ?>
              <a href="admin.php" class="btn-acceso btn-acceso-panel">Panel Admin</a>
            <?php endif; ?>
            <span class="btn-acceso btn-usuario-actual" title="Sesión iniciada como <?= e($usuarioSesion['correo']) ?>">
              <img src="img/iconos/iconousuario.svg" alt="" width="18" height="18">
              <span><?= e($usuarioSesion['nombre']) ?></span>
            </span>
            <a href="logout.php" class="btn-acceso btn-salir">Salir</a>
          </div>
        <?php else: ?>
          <a href="login.php" class="btn-acceso">
            <img src="img/iconos/iconousuario.svg" alt="" width="18" height="18">
            <span>Acceso</span>
          </a>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <?php $mensajesFlash = tomar_flashes(); ?>
  <?php if ($mensajesFlash): ?>
    <div class="contenedor zona-alertas" role="status">
      <?php foreach ($mensajesFlash as $mensaje): ?>
        <div class="alerta-sistema alerta-<?= e($mensaje['tipo']) ?>">
          <?= e($mensaje['texto']) ?>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
