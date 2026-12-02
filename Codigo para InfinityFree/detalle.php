<?php
/**
 * Ficha de una cancha, calendario semanal con la disponibilidad real y el
 * formulario para apartar turnos.
 */

require_once __DIR__ . '/config/helpers.php';

$pdo = conexion();
expirar_pendientes($pdo);

$canchaId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$cancha   = buscar_cancha($canchaId);

if (!$cancha || (int) $cancha['activa'] !== 1) {
    http_response_code(404);
    $titulo = 'Instalación no encontrada - Birrias de One';
    $activo = 'catalogo';
    require __DIR__ . '/includes/header.php';
    ?>
    <main id="contenido" class="page-main">
      <div class="contenedor container-max-md">
        <div class="estado-vacio">
          <h1 style="font-size:1.4rem; color:var(--color-primario); margin-bottom:8px;">Instalación no disponible</h1>
          <p>La cancha solicitada no existe o se encuentra fuera de servicio.</p>
          <p style="margin-top:16px;"><a class="btn-primario" href="catalogo.php" style="text-decoration:none; padding:10px 20px; display:inline-block;">Volver al catálogo</a></p>
        </div>
      </div>
    </main>
    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

// Fecha que se está viendo
$hoy        = date('Y-m-d');
$fechaTope  = date('Y-m-d', strtotime('+' . 60 . ' days'));
$fecha      = (string) ($_GET['fecha'] ?? $hoy);
if (!fecha_valida($fecha) || $fecha < $hoy || $fecha > $fechaTope) {
    $fecha = $hoy;
}

// La selección puede traer una hora o varias separadas por coma. Se acepta
// también el parámetro antiguo "hora" para no romper enlaces viejos.
$horasCrudas = $_GET['horas'] ?? ($_GET['hora'] ?? '');
if (is_array($horasCrudas)) {
    $horasCrudas = implode(',', $horasCrudas);
}

$horasSeleccionadas = [];
foreach (explode(',', (string) $horasCrudas) as $valorHora) {
    $hora = substr(trim($valorHora), 0, 5);
    if ($hora === '' || !in_array($hora, horas_del_dia(), true) || in_array($hora, $horasSeleccionadas, true)) {
        continue;
    }
    if (!turno_ya_paso($fecha, $hora)) {
        $horasSeleccionadas[] = $hora;
    }
}
sort($horasSeleccionadas);

// Semana de lunes a domingo que contiene la fecha elegida.
$lunes = date('Y-m-d', strtotime('monday this week', strtotime($fecha)));
$dias  = [];
for ($i = 0; $i < 7; $i++) {
    $dias[] = date('Y-m-d', strtotime('+' . $i . ' days', strtotime($lunes)));
}

$disponibilidadSemana = [];
foreach ($dias as $dia) {
    $disponibilidadSemana[$dia] = disponibilidad_dia($pdo, $canchaId, $dia);
}

$disponibilidadFecha = $disponibilidadSemana[$fecha];
$libresFecha = 0;
foreach ($disponibilidadFecha as $horaTurno => $turno) {
    if ($turno['estado'] === 'libre' && !turno_en_linea_cerrado($fecha, $horaTurno)) {
        $libresFecha++;
    }
}

// Si una hora se ocupó mientras la persona elegía, se cae de la selección.
$horasValidas = [];
foreach ($horasSeleccionadas as $horaPedida) {
    if ($disponibilidadFecha[$horaPedida]['estado'] === 'libre' && !turno_en_linea_cerrado($fecha, $horaPedida)) {
        $horasValidas[] = $horaPedida;
    }
}
$horasSeleccionadas = array_slice($horasValidas, 0, MAX_HORAS_POR_RESERVA);

// Cada celda del calendario agrega su hora a la selección o la quita si ya estaba.
// Sin JavaScript, la selección viaja en la URL y la página se vuelve a dibujar.
$enlaceTurno = static function (string $dia, string $hora) use ($canchaId, $fecha, $horasSeleccionadas): string {
    $seleccion = $horasSeleccionadas;
    if ($dia !== $fecha) {
        $seleccion = [$hora];
    } elseif (($posicion = array_search($hora, $seleccion, true)) !== false) {
        unset($seleccion[$posicion]);
    } elseif (count($seleccion) < MAX_HORAS_POR_RESERVA) {
        $seleccion[] = $hora;
    }
    sort($seleccion);

    $enlace = 'detalle.php?id=' . $canchaId . '&fecha=' . urlencode($dia);
    if ($seleccion !== []) {
        $enlace .= '&horas=' . urlencode(implode(',', $seleccion));
    }
    // El ancla evita que el navegador salte al inicio de la pagina al recargar.
    return $enlace . '#calendario';
};

$lunesAnterior = date('Y-m-d', strtotime('-7 days', strtotime($lunes)));
$lunesSiguiente = date('Y-m-d', strtotime('+7 days', strtotime($lunes)));
$semanaAnteriorPermitida = $lunesAnterior >= date('Y-m-d', strtotime('monday this week'));
$semanaSiguientePermitida = $lunesSiguiente <= $fechaTope;

$abonoHora = (float) $cancha['precio_hora'] * ABONO_PORCENTAJE;
$usuario   = usuario_actual();
$destino   = 'detalle.php?id=' . $canchaId . '&fecha=' . urlencode($fecha);
if ($horasSeleccionadas !== []) {
    $destino .= '&horas=' . urlencode(implode(',', $horasSeleccionadas));
}

$titulo = $cancha['nombre'] . ' - Birrias de One';
$activo = 'catalogo';
require __DIR__ . '/includes/header.php';
?>

<main id="contenido" class="page-main-sm">
  <div class="contenedor">

    <nav aria-label="Migas de pan" class="migas">
      <a href="index.php">Inicio</a>
      <span>/</span>
      <a href="catalogo.php">Catálogo</a>
      <span>/</span>
      <span aria-current="page"><?= e($cancha['nombre']) ?></span>
    </nav>

    <!-- Ficha técnica -->
    <section class="ficha-tecnica-grid">
      <div class="ficha-img-col">
        <div class="ficha-img-box">
          <img src="<?= e(imagen_cancha($cancha['imagen'])) ?>" alt="<?= e($cancha['nombre']) ?>" class="ficha-img">
        </div>
      </div>

      <div class="ficha-datos">
        <div>
          <div class="ficha-etiquetas">
            <span class="badge badge-confirmada" style="border-radius:6px;">
              <?= e(etiqueta_disciplina($cancha['disciplina'])) ?><?= $cancha['modalidad'] ? ' (' . e($cancha['modalidad']) . ')' : '' ?>
            </span>
            <span class="texto-muted-sm">Instalación Reglamentaria</span>
          </div>

          <h1><?= e($cancha['nombre']) ?></h1>
          <p class="ficha-descripcion"><?= e($cancha['descripcion']) ?></p>

          <?php if ($cancha['disciplina'] === 'Futbol' && $cancha['modalidad'] && str_contains($cancha['modalidad'], 'Modular')): ?>
            <div class="ficha-aviso-modular">
              <strong>Espacio modular adaptable</strong>
              <p>Configurable para fútbol 5, 7 o 9 mediante redes retráctiles y delimitaciones cromáticas.</p>
            </div>
          <?php endif; ?>

          <div class="ficha-specs-grid">
            <div class="ficha-spec-item">
              <div class="form-label-muted">Superficie</div>
              <strong><?= e($cancha['superficie']) ?></strong>
            </div>
            <div class="ficha-spec-item">
              <div class="form-label-muted">Condición de Cubierta</div>
              <strong><?= e($cancha['cubierta']) ?></strong>
            </div>
            <div class="ficha-spec-item ficha-spec-full">
              <div class="form-label-muted">Ubicación en Provincia de Panamá</div>
              <strong><?= e($cancha['direccion']) ?></strong>
            </div>
          </div>

          <div class="ficha-aviso-calzado">
            <strong>Calzado Requerido</strong>
            <span><?= e($cancha['calzado']) ?></span>
          </div>
        </div>

        <div class="ficha-precio-footer">
          <div>
            <div class="texto-muted-sm">Tarifa por hora</div>
            <div class="precio-monto tabular"><?= dinero($cancha['precio_hora']) ?></div>
          </div>
          <div style="text-align:right;">
            <div class="texto-verde-sm">Abono mínimo (30%)</div>
            <div class="precio-abono-grande"><?= dinero($abonoHora) ?></div>
          </div>
        </div>
      </div>
    </section>

    <!-- Disponibilidad + panel de reserva -->
    <section class="detalle-grid-layout">

      <div class="calendario-card" id="calendario">
        <div class="flex-between" style="margin-bottom:20px;">
          <div>
            <h2>Disponibilidad en Tiempo Real</h2>
            <p class="texto-suave-sm">
              Semana del <?= e(fecha_larga($lunes)) ?>. Haz clic en varios turnos verdes para apartarlos juntos.
            </p>
          </div>

          <div class="calendario-leyenda">
            <span class="leyenda-item" style="color:var(--color-verde);"><span class="leyenda-dot" style="background:var(--color-verde);"></span> Libre</span>
            <span class="leyenda-item" style="color:var(--color-ambar);"><span class="leyenda-dot" style="background:var(--color-ambar);"></span> Por confirmar</span>
            <span class="leyenda-item" style="color:var(--color-gris-ocupado);"><span class="leyenda-dot" style="background:var(--color-gris-ocupado);"></span> Ocupado</span>
            <span class="leyenda-item" style="color:#b78103;"><span class="leyenda-dot" style="background:#ffd54f;"></span> Mantenimiento</span>
          </div>
        </div>

        <div class="calendario-nav">
          <?php if ($semanaAnteriorPermitida): ?>
            <a class="btn-mini" href="detalle.php?id=<?= $canchaId ?>&fecha=<?= e($lunesAnterior) ?>#calendario">&larr; Semana anterior</a>
          <?php else: ?>
            <span class="btn-mini btn-mini-inactivo">&larr; Semana anterior</span>
          <?php endif; ?>
          <span class="calendario-semana-actual"><?= e(date('d/m', strtotime($lunes))) ?> - <?= e(date('d/m', strtotime($dias[6]))) ?></span>
          <?php if ($semanaSiguientePermitida): ?>
            <a class="btn-mini" href="detalle.php?id=<?= $canchaId ?>&fecha=<?= e($lunesSiguiente) ?>#calendario">Semana siguiente &rarr;</a>
          <?php else: ?>
            <span class="btn-mini btn-mini-inactivo">Semana siguiente &rarr;</span>
          <?php endif; ?>
        </div>

        <div class="tabla-responsive-wrapper">
          <table class="tabla-disponibilidad">
            <caption class="tabla-caption">Disponibilidad de <?= e($cancha['nombre']) ?> del <?= e(date('d/m/Y', strtotime($lunes))) ?> al <?= e(date('d/m/Y', strtotime($dias[6]))) ?></caption>
            <thead>
              <tr>
                <th scope="col" style="text-align:left; width:110px;">Hora</th>
                <?php foreach ($dias as $dia): ?>
                  <th scope="col"<?= $dia === $fecha ? ' class="columna-fecha-activa"' : '' ?>>
                    <?= e(nombre_dia_corto($dia)) ?>
                    <?php if ($dia === $hoy): ?><br><small>hoy</small><?php endif; ?>
                  </th>
                <?php endforeach; ?>
              </tr>
            </thead>
            <tbody>
              <?php foreach (horas_del_dia() as $hora): ?>
                <tr>
                  <td class="celda-hora"><?= e(rango_horario($hora, sumar_horas($hora, 1))) ?></td>
                  <?php foreach ($dias as $dia):
                      $turno = $disponibilidadSemana[$dia][$hora];
                      $esActivo = $dia === $fecha && in_array($hora, $horasSeleccionadas, true);
                      $topeAlcanzado = $dia === $fecha && !$esActivo
                          && count($horasSeleccionadas) >= MAX_HORAS_POR_RESERVA;
                      $clase = 'chip-estado chip-' . $turno['estado'];
                      if ($esActivo) {
                          $clase = 'chip-estado chip-seleccionado';
                      }
                  ?>
                    <td>
                      <?php if ($turno['estado'] === 'libre' && !turno_en_linea_cerrado($dia, $hora)): ?>
                        <a class="<?= e($clase) ?>"
                           href="<?= e($enlaceTurno($dia, $hora)) ?>"
                           <?= $topeAlcanzado ? 'title="Máximo ' . MAX_HORAS_POR_RESERVA . ' turnos por reserva"' : '' ?>
                           aria-label="<?= $esActivo ? 'Quitar' : 'Agregar' ?> el turno de las <?= e($hora) ?> del <?= e($dia) ?>">
                          <?= $esActivo ? 'Seleccionado' : 'Libre' ?>
                        </a>
                      <?php elseif (turno_ya_paso($dia, $hora)): ?>
                        <span class="chip-estado chip-ocupado" title="El turno ya pasó">No disponible</span>
                      <?php elseif (turno_en_linea_cerrado($dia, $hora)): ?>
                        <span class="chip-estado chip-ocupado" title="Las reservas en línea cerraron para este turno">No disponible</span>
                      <?php else: ?>
                        <span class="<?= e($clase) ?>" title="<?= e(texto_estado($turno['estado'])) ?>">
                          <?= e($turno['estado'] === 'pendiente' ? 'Por confirmar' : texto_estado($turno['estado'])) ?>
                        </span>
                      <?php endif; ?>
                    </td>
                  <?php endforeach; ?>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Panel de reserva -->
      <aside class="sidebar-resumen-card">
        <h3 style="font-size:1.1rem; margin-bottom:6px;">Resumen de Selección</h3>
        <p class="texto-suave-sm" style="margin-bottom:16px;"><?= e(fecha_larga($fecha)) ?></p>

        <div class="sidebar-resumen-lista" style="margin-bottom:16px;">
          <div class="resumen-fila">
            <span class="texto-suave-sm">Turnos libres ese día:</span>
            <strong><?= $libresFecha ?> de <?= count(horas_del_dia()) ?></strong>
          </div>
          <div class="resumen-fila">
            <span class="texto-suave-sm">Tarifa por hora:</span>
            <strong class="tabular"><?= dinero($cancha['precio_hora']) ?></strong>
          </div>
          <div class="resumen-fila resumen-fila-verde">
            <span>Abono por hora (30%):</span>
            <strong class="tabular"><?= dinero($abonoHora) ?></strong>
          </div>
        </div>

        <?php if ($libresFecha === 0): ?>
          <div class="alerta-sistema alerta-aviso" style="font-size:0.82rem;">
            No quedan turnos libres para esta fecha. Selecciona otro día en el calendario.
          </div>
        <?php elseif ($usuario === null): ?>
          <div class="alerta-sistema alerta-info" style="font-size:0.82rem;">
            Inicia sesión para apartar uno o varios turnos y generar tu comprobante de abono.
          </div>
          <a class="btn-primario btn-ancho" href="login.php?destino=<?= e(urlencode($destino)) ?>">Iniciar sesión y reservar</a>
        <?php else: ?>
          <form action="reservas.php" method="POST" class="form-reserva">
            <?= csrf_campo() ?>
            <input type="hidden" name="accion" value="crear">
            <input type="hidden" name="cancha_id" value="<?= (int) $cancha['id'] ?>">
            <input type="hidden" name="fecha" value="<?= e($fecha) ?>">

            <fieldset class="seleccion-turnos">
              <legend>Selecciona tus turnos (máx. <?= MAX_HORAS_POR_RESERVA ?>)</legend>
              <div class="selector-horas">
                <?php foreach (horas_del_dia() as $hora):
                    $turno = $disponibilidadFecha[$hora];
                    $paso  = turno_en_linea_cerrado($fecha, $hora);
                    $libre = $turno['estado'] === 'libre' && !$paso;
                ?>
                  <?php if ($libre): ?>
                    <label class="chip-opcion">
                      <input type="checkbox" name="horas[]" value="<?= e($hora) ?>"
                        <?= in_array($hora, $horasSeleccionadas, true) ? 'checked' : '' ?>>
                      <span><?= e(substr($hora, 0, 5)) ?></span>
                    </label>
                  <?php else: ?>
                    <span class="chip-opcion chip-opcion-off">
                      <span><?= e(substr($hora, 0, 5)) ?> · <?= e($paso ? 'no disponible' : ($turno['estado'] === 'pendiente' ? 'por confirmar' : texto_estado($turno['estado']))) ?></span>
                    </span>
                  <?php endif; ?>
                <?php endforeach; ?>
              </div>
            </fieldset>

            <div class="modal-aviso" style="font-size:0.8rem;">
              El abono del 30% se calcula sobre las horas seleccionadas y debe transferirse por Yappy
              al <?= e(YAPPY_NUMERO) ?> dentro de los <?= RESERVA_TTL_MINUTOS ?> minutos siguientes.
            </div>

            <button type="submit" class="btn-primario btn-ancho">
              Apartar turno(s) y generar abono
            </button>
            <p class="texto-muted-xs" style="text-align:center; margin-top:8px;">
              Las reservas en línea se cierran <?= CANCELACION_MIN_HORAS ?> horas antes del turno, igual que la cancelación.
            </p>
          </form>
        <?php endif; ?>
      </aside>

    </section>
  </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
