<?php
/**
 * Canales de atención y formulario de mensajes. Cada consulta se guarda en la
 * tabla mensajes para que el administrador la vea en el panel.
 */

require_once __DIR__ . '/config/helpers.php';

$pdo = conexion();
expirar_pendientes($pdo);

$errores = [];
$valores = ['nombre' => '', 'correo' => '', 'asunto' => 'consulta', 'mensaje' => ''];
$usuario = usuario_actual();

if ($usuario) {
    $valores['nombre'] = $usuario['nombre'];
    $valores['correo'] = $usuario['correo'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigir_csrf();

    $valores['nombre']  = trim((string) ($_POST['nombre'] ?? ''));
    $valores['correo']  = strtolower(trim((string) ($_POST['correo'] ?? '')));
    $valores['asunto']  = (string) ($_POST['asunto'] ?? 'consulta');
    $valores['mensaje'] = trim((string) ($_POST['mensaje'] ?? ''));

    $asuntosValidos = ['consulta', 'abono', 'torneo', 'otro'];

    if (mb_strlen($valores['nombre']) < 3) {
        $errores[] = 'Escribe tu nombre completo.';
    }
    if (!filter_var($valores['correo'], FILTER_VALIDATE_EMAIL)) {
        $errores[] = 'El correo electrónico no es válido.';
    }
    if (!in_array($valores['asunto'], $asuntosValidos, true)) {
        $errores[] = 'Selecciona un asunto válido.';
    }
    if (mb_strlen($valores['mensaje']) < 10) {
        $errores[] = 'El mensaje debe tener al menos 10 caracteres.';
    }

    if (!$errores) {
        $insertar = $pdo->prepare(
            'INSERT INTO mensajes (nombre, correo, asunto, mensaje)
             VALUES (:nombre, :correo, :asunto, :mensaje)'
        );
        $insertar->execute([
            ':nombre'  => $valores['nombre'],
            ':correo'  => $valores['correo'],
            ':asunto'  => $valores['asunto'],
            ':mensaje' => $valores['mensaje'],
        ]);

        redirigir('contacto.php?enviado=1');
    }
}

$enviado = ($_GET['enviado'] ?? '') === '1';

$titulo = 'Contacto y Canales de Atención - Birrias de One';
$activo = 'contacto';
require __DIR__ . '/includes/header.php';
?>

<main id="contenido" class="page-main">
  <div class="contenedor container-max-md">

    <nav aria-label="Migas de pan" class="migas">
      <a href="index.php">Inicio</a>
      <span>/</span>
      <span aria-current="page">Contacto y Canales de Atención</span>
    </nav>

    <div style="margin-bottom:32px;">
      <h1>Canales de Atención y Ubicación</h1>
      <p style="font-size:1.05rem; margin-top:6px;">
        Comunícate con recepción para consultas, asistencia en sitio o remisión de comprobantes de abono.
      </p>
    </div>

    <div class="contacto-layout">
      <div class="contacto-columna">

        <div class="contacto-whatsapp-box">
          <div class="contacto-titulo-fila">
            <div class="contacto-icono-circulo">
              <img src="img/iconos/iconowhatsapp.svg" alt="WhatsApp" width="24" height="24">
            </div>
            <h2 class="contacto-titulo-whatsapp">WhatsApp y Yappy Oficial</h2>
          </div>
          <p class="contacto-texto-whatsapp">
            Canal directo para consultas, atención inmediata y recepción de comprobantes de abono del 30%.
          </p>
          <div class="contacto-datos-box">
            <div>• <strong>Teléfono / WhatsApp:</strong> <?= e(TELEFONO_TEXTO) ?></div>
            <div>• <strong>Yappy Comercial:</strong> al número <?= e(YAPPY_NUMERO) ?> (@birriasdeone)</div>
          </div>
          <a href="https://wa.me/<?= e(WHATSAPP_NUMERO) ?>" target="_blank" rel="noopener"
             class="btn-whatsapp-confirmar" style="max-width:280px; text-decoration:none;">
            <img src="img/iconos/iconowhatsapp.svg" alt="" width="18" height="18">
            <span>Abrir chat de WhatsApp</span>
          </a>
        </div>

        <div class="contacto-card">
          <h2>Horarios y Sedes Deportivas</h2>
          <div class="contacto-info-lista">
            <div>
              <strong>Ámbito de Cobertura:</strong><br>
              <span>Instalaciones ubicadas exclusivamente en la Provincia de Panamá (sectores: Vía Centenario, Juan Díaz, El Cangrejo, San Francisco, Costa del Este, Bethania y Calzada de Amador).</span>
            </div>
            <div>
              <strong>Sede Central y Recepción:</strong><br>
              <span>Complejo Deportivo, Campus Central Dr. Víctor Levi Sasso, Vía Centenario, Ancón, Ciudad de Panamá.</span>
            </div>
            <div>
              <strong>Horario de Operación:</strong><br>
              <span>Lunes a Domingo: 06:00 a 22:00 (Jornada continua).</span>
            </div>
            <div>
              <strong>Teléfono Directo:</strong><br>
              <span><?= e(TELEFONO_TEXTO) ?></span>
            </div>
          </div>
        </div>
      </div>

      <div class="contacto-card">
        <h2>Envíanos un Mensaje</h2>

        <?php foreach ($errores as $error): ?>
          <div class="alerta-sistema alerta-error"><?= e($error) ?></div>
        <?php endforeach; ?>

        <form action="contacto.php" method="POST" class="modal-cuerpo form-contacto">
          <?= csrf_campo() ?>

          <div>
            <label for="contacto-nombre" class="form-label">Nombre completo</label>
            <input type="text" id="contacto-nombre" name="nombre" required placeholder="Tu nombre y apellido"
                   class="form-control" value="<?= e($valores['nombre']) ?>">
          </div>

          <div>
            <label for="contacto-correo" class="form-label">Correo electrónico</label>
            <input type="email" id="contacto-correo" name="correo" required placeholder="correo@ejemplo.com"
                   class="form-control" value="<?= e($valores['correo']) ?>">
          </div>

          <div>
            <label for="contacto-asunto" class="form-label">Asunto de la consulta</label>
            <select id="contacto-asunto" name="asunto" class="form-control">
              <option value="consulta" <?= $valores['asunto'] === 'consulta' ? 'selected' : '' ?>>Consulta de tarifas e instalaciones</option>
              <option value="abono" <?= $valores['asunto'] === 'abono' ? 'selected' : '' ?>>Duda con comprobante de abono (30%)</option>
              <option value="torneo" <?= $valores['asunto'] === 'torneo' ? 'selected' : '' ?>>Organización de torneos o eventos</option>
              <option value="otro" <?= $valores['asunto'] === 'otro' ? 'selected' : '' ?>>Otro tema</option>
            </select>
          </div>

          <div>
            <label for="contacto-mensaje" class="form-label">Mensaje</label>
            <textarea id="contacto-mensaje" name="mensaje" required placeholder="Escribe aquí tu consulta o mensaje..."
                      class="form-control" style="height:110px;"><?= e($valores['mensaje']) ?></textarea>
          </div>

          <button type="submit" class="btn-primario btn-ancho">Enviar Consulta</button>
          <p class="texto-muted-xs" style="text-align:center;">
            Tu mensaje queda registrado en el panel de administración del complejo.
          </p>
        </form>
      </div>
    </div>
  </div>
</main>

<?php if ($enviado): ?>
  <div id="modal-contacto-enviado" class="modal-overlay activo">
    <div class="modal-caja" style="text-align:center;">
      <div class="modal-icono-exito">
        <img src="img/iconos/iconoverificado.svg" alt="Enviado" width="26" height="26">
      </div>
      <h2 style="color:var(--color-verde); margin-bottom:8px;">¡Consulta Recibida!</h2>
      <p style="font-size:0.9rem; color:var(--color-texto-suave); margin-bottom:16px;">
        Tu mensaje fue registrado y el equipo de recepción lo revisará a la brevedad posible.
      </p>
      <a href="contacto.php" class="btn-primario" style="display:inline-block; padding:10px 24px; text-decoration:none;">Aceptar</a>
    </div>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
