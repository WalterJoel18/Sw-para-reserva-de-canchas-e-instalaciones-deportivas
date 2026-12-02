<?php
/**
 * Historial del usuario, más el alta de reservas y la cancelación con motivo.
 * Lo que llega por POST se atiende antes de mostrar la página.
 */

require_once __DIR__ . '/config/helpers.php';

$pdo = conexion();
expirar_pendientes($pdo);

$accion = $_POST['accion'] ?? '';

// Crear reserva
if ($accion === 'crear') {
    requiere_login('detalle.php?id=' . (int) ($_POST['cancha_id'] ?? 0));
    exigir_csrf();

    $usuario   = usuario_actual();
    $canchaId  = (int) ($_POST['cancha_id'] ?? 0);
    $fecha     = (string) ($_POST['fecha'] ?? '');
    $horas     = $_POST['horas'] ?? [];

    if (!is_array($horas)) {
        $horas = [];
    }

    $resultado = crear_reserva($pdo, (int) $usuario['id'], $canchaId, $fecha, $horas);

    if ($resultado['ok']) {
        flash('ok', 'Reserva ' . $resultado['codigo'] . ' registrada. Transfiere el 30% por Yappy para confirmarla.');
        redirigir('reservas.php#reserva-' . $resultado['id']);
    }

    flash('error', $resultado['mensaje']);
    redirigir('detalle.php?id=' . $canchaId . '&fecha=' . urlencode($fecha));
}

// Cancelar reserva
if ($accion === 'cancelar') {
    requiere_login();
    exigir_csrf();

    $usuario   = usuario_actual();
    $reservaId = (int) ($_POST['reserva_id'] ?? 0);
    $motivo    = trim((string) ($_POST['motivo'] ?? ''));
    $detalle   = trim((string) ($_POST['detalle'] ?? ''));
    $motivoCompleto = $motivo . ($detalle !== '' ? ': ' . $detalle : '');

    $resultado = cancelar_reserva($pdo, $reservaId, (int) $usuario['id'], $motivoCompleto);
    flash($resultado['ok'] ? 'ok' : 'error', $resultado['mensaje']);
    redirigir('reservas.php');
}

requiere_login();

$usuario = usuario_actual();
$estadosValidos = ['pendiente', 'confirmada', 'completada', 'cancelada', 'vencida'];
$filtroEstado = in_array($_GET['estado'] ?? '', $estadosValidos, true) ? $_GET['estado'] : '';

$reservas = reservas_de_usuario($pdo, (int) $usuario['id'], $filtroEstado ?: null);

$conteo = $pdo->prepare(
    'SELECT estado, COUNT(*) AS total FROM reservas WHERE usuario_id = :usuario GROUP BY estado'
);
$conteo->execute([':usuario' => $usuario['id']]);
$totales = array_fill_keys($estadosValidos, 0);
foreach ($conteo->fetchAll() as $fila) {
    $totales[$fila['estado']] = (int) $fila['total'];
}
$totalGeneral = array_sum($totales);

$titulo = 'Mis Reservas - Birrias de One';
$activo = 'reservas';
require __DIR__ . '/includes/header.php';
?>

<main id="contenido" class="page-main">
  <div class="contenedor">

    <nav aria-label="Migas de pan" class="migas">
      <a href="index.php">Inicio</a>
      <span>/</span>
      <span aria-current="page">Mis Reservas</span>
    </nav>

    <div class="flex-between" style="margin-bottom:24px;">
      <div>
        <h1>Historial de Mis Reservas</h1>
        <p class="texto-suave" style="font-size:0.95rem;">
          Reservas registradas a nombre de <?= e($usuario['nombre']) ?> (<?= e($usuario['correo']) ?>)
        </p>
      </div>
      <a href="catalogo.php" class="btn-primario" style="padding:10px 18px; font-size:0.9rem; text-decoration:none;">
        + Apartar nueva cancha
      </a>
    </div>

    <!-- Filtros por estado -->
    <div class="filtros-reservas">
      <a href="reservas.php" class="btn-acceso<?= $filtroEstado === '' ? ' btn-filtro-activo' : '' ?>">Todas (<?= $totalGeneral ?>)</a>
      <?php foreach ($estadosValidos as $estado): ?>
        <a href="reservas.php?estado=<?= e($estado) ?>" class="btn-acceso<?= $filtroEstado === $estado ? ' btn-filtro-activo' : '' ?>">
          <?= e(texto_estado($estado)) ?> (<?= $totales[$estado] ?>)
        </a>
      <?php endforeach; ?>
    </div>

    <?php if (!$reservas): ?>
      <div class="estado-vacio">
        <p style="font-weight:700; color:var(--color-primario); margin-bottom:6px;">Todavía no tienes reservas en esta categoría</p>
        <p>Explora el <a href="catalogo.php">catálogo de instalaciones</a> y aparta tu primer turno.</p>
      </div>
    <?php else: ?>
      <div class="lista-reservas">
        <?php foreach ($reservas as $reserva):
            $puedeCancelar = in_array($reserva['estado'], ['pendiente', 'confirmada'], true)
                && strtotime($reserva['fecha'] . ' ' . $reserva['hora_inicio']) - time() > CANCELACION_MIN_HORAS * 3600;
            $enlaceWhatsapp = 'https://wa.me/' . WHATSAPP_NUMERO . '?text=' . rawurlencode(
                'Hola Birrias de One. Adjunto comprobante del abono del 30% (' . dinero($reserva['abono'])
                . ') de la reserva ' . $reserva['codigo'] . ' para ' . $reserva['cancha_nombre']
                . ' el ' . $reserva['fecha'] . ' en el turno ' . texto_turnos($reserva['turnos']) . '.'
            );
        ?>
          <article class="tarjeta-reserva" id="reserva-<?= (int) $reserva['id'] ?>">
            <div class="tarjeta-reserva-header">
              <div>
                <span class="<?= e(clase_estado($reserva['estado'])) ?>" style="margin-bottom:6px;">
                  Estado: <?= e(texto_estado($reserva['estado'])) ?>
                </span>
                <h3 class="tarjeta-reserva-titulo"><?= e($reserva['cancha_nombre']) ?></h3>
                <div class="tarjeta-reserva-info">
                  Ubicación: <strong><?= e($reserva['sede']) ?>, Provincia de Panamá</strong> •
                  Fecha: <strong><?= e($reserva['fecha']) ?></strong> •
                  Turno(s): <strong><?= e($reserva['turnos'] ? texto_turnos($reserva['turnos']) : rango_horario($reserva['hora_inicio'], $reserva['hora_fin'])) ?> (<?= (int) $reserva['horas'] ?> h)</strong>
                </div>
              </div>

              <div class="tarjeta-reserva-acciones">
                <a href="detalle.php?id=<?= (int) $reserva['cancha_id'] ?>" class="btn-acceso" style="font-size:0.85rem; text-decoration:none;">
                  Ver cancha
                </a>
                <?php if ($reserva['estado'] === 'pendiente'): ?>
                  <a href="<?= e($enlaceWhatsapp) ?>" target="_blank" rel="noopener" class="btn-acceso btn-whatsapp-sm">
                    Enviar comprobante
                  </a>
                <?php endif; ?>
              </div>
            </div>

            <div class="reserva-valores-grid">
              <div>
                <span class="reserva-valor-etiqueta">Tarifa Total</span>
                <div class="reserva-valor-monto tabular" style="color:var(--color-primario);"><?= dinero($reserva['total']) ?></div>
              </div>
              <div>
                <span class="reserva-valor-etiqueta">Abono <?= $reserva['estado'] === 'pendiente' ? 'requerido' : 'registrado' ?> (30%)</span>
                <div class="reserva-valor-monto tabular" style="color:var(--color-verde);"><?= dinero($reserva['abono']) ?></div>
              </div>
              <div>
                <span class="reserva-valor-etiqueta">Saldo en Caja (70%)</span>
                <div class="reserva-valor-monto tabular" style="color:var(--color-ambar);"><?= dinero($reserva['saldo']) ?></div>
              </div>
              <div>
                <span class="reserva-valor-etiqueta">Comprobante ID</span>
                <div class="reserva-valor-monto"><?= e($reserva['codigo']) ?></div>
              </div>
            </div>

            <?php if ($reserva['estado'] === 'pendiente'): ?>
              <div class="alerta-sistema alerta-aviso" style="margin:0;">
                <strong>Tienes hasta las <?= e(date('H:i', strtotime($reserva['expira_en']))) ?> del <?= e(date('d/m', strtotime($reserva['expira_en']))) ?></strong>
                para transferir <?= dinero($reserva['abono']) ?> por Yappy al <?= e(YAPPY_NUMERO) ?> (@birriasdeone)
                y enviar el comprobante. Si el tiempo vence, los turnos se liberan automáticamente.
              </div>
            <?php elseif ($reserva['estado'] === 'confirmada'): ?>
              <div class="alerta-sistema alerta-ok" style="margin:0;">
                Abono validado por recepción. Preséntate 10 minutos antes y liquida
                <strong><?= dinero($reserva['saldo']) ?></strong> en caja con calzado reglamentario.
              </div>
            <?php elseif ($reserva['estado'] === 'completada'): ?>
              <div class="alerta-sistema alerta-info" style="margin:0;">
                Partido liquidado en recepción. Método de pago:
                <strong><?= e(ucfirst((string) ($reserva['metodo_pago'] ?? 'efectivo'))) ?></strong>.
                Saldo pendiente: <?= dinero($reserva['saldo']) ?>.
              </div>
            <?php elseif ($reserva['estado'] === 'vencida'): ?>
              <div class="alerta-sistema alerta-error" style="margin:0;">
                El plazo de <?= RESERVA_TTL_MINUTOS ?> minutos para el abono venció y el horario fue liberado.
              </div>
            <?php elseif ($reserva['estado'] === 'cancelada'): ?>
              <div class="alerta-sistema alerta-error" style="margin:0;">
                Reserva cancelada <?= $reserva['cancelada_en'] ? 'el ' . e(date('d/m/Y H:i', strtotime($reserva['cancelada_en']))) : '' ?>.
                <?= $reserva['motivo_cancelacion'] ? 'Motivo: ' . e($reserva['motivo_cancelacion']) . '.' : '' ?>
              </div>
            <?php endif; ?>

            <?php if ($puedeCancelar): ?>
              <details class="detalle-cancelacion">
                <summary>Cancelar esta reserva</summary>
                <form action="reservas.php" method="POST" class="form-cancelacion">
                  <?= csrf_campo() ?>
                  <input type="hidden" name="accion" value="cancelar">
                  <input type="hidden" name="reserva_id" value="<?= (int) $reserva['id'] ?>">

                  <div>
                    <label for="motivo-<?= (int) $reserva['id'] ?>" class="form-label">Motivo de la cancelación (obligatorio)</label>
                    <select id="motivo-<?= (int) $reserva['id'] ?>" name="motivo" required class="form-control">
                      <option value="">Selecciona una razón...</option>
                      <option value="Inconveniente personal o de salud">Inconveniente personal o de salud</option>
                      <option value="Falta de jugadores para el equipo">Falta de jugadores para el equipo</option>
                      <option value="Problemas de transporte o movilidad">Problemas de transporte o movilidad</option>
                      <option value="Condiciones meteorológicas">Condiciones meteorológicas / lluvia</option>
                      <option value="Otro motivo">Otro motivo</option>
                    </select>
                  </div>

                  <div>
                    <label for="detalle-<?= (int) $reserva['id'] ?>" class="form-label">Detalle adicional (opcional)</label>
                    <textarea id="detalle-<?= (int) $reserva['id'] ?>" name="detalle" class="form-control" rows="2"></textarea>
                  </div>

                  <p class="texto-muted-xs">
                    Solo se permite cancelar con más de <?= CANCELACION_MIN_HORAS ?> horas de anticipación.
                    Esta acción libera el horario de inmediato.
                  </p>

                  <button type="submit" class="btn-primario btn-peligro-solido">Confirmar cancelación</button>
                </form>
              </details>
            <?php elseif (in_array($reserva['estado'], ['pendiente', 'confirmada'], true)): ?>
              <p class="texto-muted-xs" style="margin:8px 0 0;">
                Ya no es posible cancelar en línea: faltan <?= CANCELACION_MIN_HORAS ?> horas o menos para el inicio del turno.
                Comunícate al <?= e(TELEFONO_TEXTO) ?>.
              </p>
            <?php endif; ?>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
