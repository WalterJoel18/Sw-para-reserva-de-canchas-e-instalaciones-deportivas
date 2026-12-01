<?php
/**
 * Panel de administración: reservas, canchas, usuarios, mensajes y bloqueos.
 * Las acciones del panel llegan por POST y se resuelven antes de imprimir HTML.
 */

require_once __DIR__ . '/config/helpers.php';

requiere_admin();

$pdo = conexion();
expirar_pendientes($pdo);

$usuarioAdmin = usuario_actual();
$accion = (string) ($_POST['accion'] ?? '');

/* Acciones del panel (POST). */
if ($accion !== '') {
    exigir_csrf();

    switch ($accion) {
        case 'cancha_guardar':
            // Las canchas del complejo son fijas: aquí solo se editan las que ya existen.
            $id = (int) ($_POST['id'] ?? 0);
            if ($id <= 0) {
                flash('error', 'Las instalaciones no se crean desde el panel; solo se editan las que ya existen.');
                redirigir('admin.php?vista=canchas');
            }

            $nombre      = trim((string) ($_POST['nombre'] ?? ''));
            $disciplina  = (string) ($_POST['disciplina'] ?? '');
            $modalidad   = trim((string) ($_POST['modalidad'] ?? ''));
            $superficie  = (string) ($_POST['superficie'] ?? '');
            $cubierta    = (string) ($_POST['cubierta'] ?? '');
            $sede        = trim((string) ($_POST['sede'] ?? ''));
            $direccion   = trim((string) ($_POST['direccion'] ?? ''));
            $precio      = (float) ($_POST['precio_hora'] ?? 0);
            $descripcion = trim((string) ($_POST['descripcion'] ?? ''));
            $calzado     = trim((string) ($_POST['calzado'] ?? ''));
            $imagen      = basename((string) ($_POST['imagen'] ?? ''));
            $activa      = isset($_POST['activa']) ? 1 : 0;

            $disciplinas = ['Futbol', 'Basquetbol', 'Tenis', 'Padel', 'Voleibol', 'Badminton'];
            $superficies = ['Césped sintético', 'Tabloncillo', 'Concreto pulido', 'Arcilla', 'Arena', 'Cemento sintético'];
            $cubiertas   = ['Techada', 'Al aire libre'];

            $errores = [];
            if (mb_strlen($nombre) < 4)                  { $errores[] = 'El nombre de la instalación es obligatorio.'; }
            if (!in_array($disciplina, $disciplinas, true)) { $errores[] = 'Selecciona una disciplina válida.'; }
            if (!in_array($superficie, $superficies, true)) { $errores[] = 'Selecciona una superficie válida.'; }
            if (!in_array($cubierta, $cubiertas, true))     { $errores[] = 'Selecciona la condición de cubierta.'; }
            if ($sede === '' || $direccion === '')          { $errores[] = 'Indica la sede y la dirección.'; }
            if ($precio <= 0)                              { $errores[] = 'La tarifa por hora debe ser mayor que cero.'; }
            if ($descripcion === '')                       { $errores[] = 'Agrega una descripción de la instalación.'; }
            if ($calzado === '')                           { $errores[] = 'Indica el calzado reglamentario.'; }
            if ($imagen === '' || !is_file(__DIR__ . '/img/' . $imagen)) { $errores[] = 'Selecciona una imagen válida.'; }

            if ($errores) {
                flash('error', implode(' ', $errores));
                redirigir('admin.php?vista=cancha' . ($id ? '&id=' . $id : ''));
            }

            $pdo->prepare(
                'UPDATE canchas SET nombre = :nombre, disciplina = :disciplina, modalidad = :modalidad,
                        superficie = :superficie, cubierta = :cubierta, sede = :sede, direccion = :direccion,
                        precio_hora = :precio, descripcion = :descripcion, calzado = :calzado,
                        imagen = :imagen, activa = :activa
                  WHERE id = :id'
            )->execute([
                ':nombre' => $nombre, ':disciplina' => $disciplina, ':modalidad' => $modalidad ?: null,
                ':superficie' => $superficie, ':cubierta' => $cubierta, ':sede' => $sede,
                ':direccion' => $direccion, ':precio' => $precio, ':descripcion' => $descripcion,
                ':calzado' => $calzado, ':imagen' => $imagen, ':activa' => $activa, ':id' => $id,
            ]);
            flash('ok', 'Instalación actualizada correctamente.');
            redirigir('admin.php?vista=canchas');

        case 'cancha_estado':
            $id     = (int) ($_POST['id'] ?? 0);
            $nuevo  = (int) ($_POST['nuevo'] ?? 0) === 1 ? 1 : 0;
            $pdo->prepare('UPDATE canchas SET activa = :activa WHERE id = :id')
                ->execute([':activa' => $nuevo, ':id' => $id]);
            flash('ok', $nuevo ? 'Instalación habilitada para reservas.' : 'Instalación pausada: no admite nuevas reservas.');
            redirigir('admin.php?vista=canchas');

        case 'reserva_confirmar':
            $resultado = confirmar_reserva($pdo, (int) ($_POST['id'] ?? 0));
            flash($resultado['ok'] ? 'ok' : 'error', $resultado['mensaje']);
            redirigir('admin.php?vista=reservas');

        case 'reserva_pago':
            $resultado = registrar_pago_sitio($pdo, (int) ($_POST['id'] ?? 0), (string) ($_POST['metodo'] ?? ''));
            flash($resultado['ok'] ? 'ok' : 'error', $resultado['mensaje']);
            redirigir('admin.php?vista=reservas');

        case 'reserva_cancelar':
            $id = (int) ($_POST['id'] ?? 0);
            $pdo->beginTransaction();
            try {
                $pdo->prepare('DELETE FROM reserva_bloques WHERE reserva_id = :id')->execute([':id' => $id]);
                $cambio = $pdo->prepare(
                    "UPDATE reservas
                        SET estado = 'cancelada', cancelada_en = NOW(),
                            motivo_cancelacion = 'Cancelada por administración', expira_en = NULL
                      WHERE id = :id AND estado IN ('pendiente','confirmada')"
                );
                $cambio->execute([':id' => $id]);

                if ($cambio->rowCount() === 0) {
                    // La reserva ya estaba cancelada, vencida o no existe.
                    $pdo->rollBack();
                    flash('error', 'Esa reserva ya no se puede cancelar: revisa su estado actual.');
                } else {
                    $pdo->commit();
                    flash('ok', 'Reserva cancelada desde el panel administrativo.');
                }
            } catch (Throwable $error) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                flash('error', 'No fue posible cancelar la reserva.');
            }
            redirigir('admin.php?vista=reservas');

        case 'reserva_asistida':
            $usuarioId = (int) ($_POST['usuario_id'] ?? 0);
            $canchaId  = (int) ($_POST['cancha_id'] ?? 0);
            $fecha     = (string) ($_POST['fecha'] ?? '');
            $horas     = $_POST['horas'] ?? [];
            $metodo    = (string) ($_POST['metodo'] ?? 'efectivo');
            $pago      = (string) ($_POST['pago'] ?? 'abono');

            if (!is_array($horas)) {
                $horas = [];
            }
            if (!in_array($metodo, ['efectivo', 'yappy', 'clave'], true)) {
                $metodo = 'efectivo';
            }

            // Igual que en el formulario, solo se atiende a clientes activos.
            $clienteActivo = $pdo->prepare(
                "SELECT COUNT(*) FROM usuarios WHERE id = :id AND rol = 'cliente' AND activo = 1"
            );
            $clienteActivo->execute([':id' => $usuarioId]);

            if ((int) $clienteActivo->fetchColumn() === 0) {
                flash('error', 'Elige un cliente activo para registrar la reserva asistida.');
            } else {
                $resultado = crear_reserva($pdo, $usuarioId, $canchaId, $fecha, $horas, 'confirmada', $metodo);

                if (!$resultado['ok']) {
                    flash('error', $resultado['mensaje']);
                } elseif ($pago === 'total') {
                    // Si en caja pagaron todo, la reserva nace liquidada y no deja saldo pendiente.
                    $cobro = registrar_pago_sitio($pdo, (int) $resultado['id'], $metodo);
                    if ($cobro['ok']) {
                        flash('ok', 'Reserva asistida ' . $resultado['codigo'] . ' registrada y cobrada al 100%.');
                    } else {
                        flash('aviso', 'Reserva ' . $resultado['codigo'] . ' registrada, pero el cobro total no se pudo aplicar: ' . $cobro['mensaje']);
                    }
                } else {
                    flash('ok', 'Reserva asistida ' . $resultado['codigo'] . ' registrada con el abono del 30%; queda saldo por cobrar.');
                }
            }
            redirigir('admin.php?vista=reservas');

        case 'usuario_rol':
            $id   = (int) ($_POST['id'] ?? 0);
            $rol  = (string) ($_POST['rol'] ?? '');
            if ($id === (int) $usuarioAdmin['id']) {
                flash('error', 'No puedes cambiar tu propio rol desde el panel.');
            } elseif (!in_array($rol, ['cliente', 'admin'], true)) {
                flash('error', 'Rol no válido.');
            } else {
                $pdo->prepare('UPDATE usuarios SET rol = :rol WHERE id = :id')
                    ->execute([':rol' => $rol, ':id' => $id]);
                flash('ok', 'Rol del usuario actualizado.');
            }
            redirigir('admin.php?vista=usuarios');

        case 'usuario_estado':
            $id    = (int) ($_POST['id'] ?? 0);
            $nuevo = (int) ($_POST['nuevo'] ?? 0) === 1 ? 1 : 0;
            if ($id === (int) $usuarioAdmin['id']) {
                flash('error', 'No puedes desactivar tu propia cuenta.');
            } else {
                $pdo->prepare('UPDATE usuarios SET activo = :activo WHERE id = :id')
                    ->execute([':activo' => $nuevo, ':id' => $id]);
                flash('ok', $nuevo ? 'Cuenta activada.' : 'Cuenta desactivada: no podrá iniciar sesión.');
            }
            redirigir('admin.php?vista=usuarios');

        case 'mensaje_leido':
            $id    = (int) ($_POST['id'] ?? 0);
            $nuevo = (int) ($_POST['nuevo'] ?? 0) === 1 ? 1 : 0;
            $pdo->prepare('UPDATE mensajes SET leido = :leido WHERE id = :id')
                ->execute([':leido' => $nuevo, ':id' => $id]);
            flash('ok', $nuevo ? 'Mensaje marcado como atendido.' : 'Mensaje marcado como pendiente.');
            redirigir('admin.php?vista=mensajes');

        case 'bloqueo_crear':
            $canchaId = (int) ($_POST['cancha_id'] ?? 0);
            $fecha    = (string) ($_POST['fecha'] ?? '');
            $hora     = substr((string) ($_POST['hora_inicio'] ?? ''), 0, 5);
            $motivo   = trim((string) ($_POST['motivo'] ?? ''));

            if ($canchaId <= 0 || !fecha_valida($fecha) || !in_array($hora, horas_del_dia(), true) || $motivo === '') {
                flash('error', 'Completa todos los datos del bloqueo de mantenimiento.');
            } else {
                $pdo->beginTransaction();
                try {
                    // El bloqueo tiene su propia clave única, así que no detecta por sí solo
                    // una reserva activa. La revisamos aquí antes de insertar.
                    $reservado = $pdo->prepare(
                        "SELECT rb.id
                           FROM reserva_bloques rb
                           INNER JOIN reservas r ON r.id = rb.reserva_id
                          WHERE rb.cancha_id = :cancha AND rb.fecha = :fecha
                            AND rb.hora_inicio = :hora
                            AND r.estado IN ('pendiente', 'confirmada')
                          FOR UPDATE"
                    );
                    $reservado->execute([
                        ':cancha' => $canchaId, ':fecha' => $fecha, ':hora' => $hora . ':00',
                    ]);

                    if ($reservado->fetchColumn() !== false) {
                        $pdo->rollBack();
                        flash('error', 'Ese turno ya está reservado; no se puede bloquear.');
                    } else {
                        $pdo->prepare(
                            'INSERT INTO bloqueos (cancha_id, fecha, hora_inicio, motivo)
                             VALUES (:cancha, :fecha, :hora, :motivo)'
                        )->execute([
                            ':cancha' => $canchaId, ':fecha' => $fecha,
                            ':hora' => $hora . ':00', ':motivo' => $motivo,
                        ]);
                        $pdo->commit();
                        flash('ok', 'Bloqueo de mantenimiento programado.');
                    }
                } catch (PDOException $error) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    flash('error', 'Ese turno ya está bloqueado para esa fecha.');
                }
            }
            redirigir('admin.php?vista=mantenimiento');

        case 'bloqueo_eliminar':
            $pdo->prepare('DELETE FROM bloqueos WHERE id = :id')
                ->execute([':id' => (int) ($_POST['id'] ?? 0)]);
            flash('ok', 'Bloqueo de mantenimiento eliminado.');
            redirigir('admin.php?vista=mantenimiento');
    }

    flash('error', 'Acción administrativa no reconocida.');
    redirigir('admin.php');
}

/* Datos para las vistas. */
$vistasValidas = ['panel', 'canchas', 'cancha', 'reservas', 'usuarios', 'mensajes', 'mantenimiento'];
$vista = in_array($_GET['vista'] ?? '', $vistasValidas, true) ? $_GET['vista'] : 'panel';

$metricas = $pdo->query(
    "SELECT
        (SELECT COUNT(*) FROM canchas WHERE activa = 1) AS canchas_activas,
        (SELECT COUNT(*) FROM canchas) AS canchas_total,
        (SELECT COUNT(*) FROM reservas WHERE fecha = CURDATE()
            AND estado IN ('pendiente','confirmada','completada')) AS reservas_hoy,
        (SELECT COUNT(*) FROM reservas WHERE estado = 'pendiente') AS pendientes,
        (SELECT COALESCE(SUM(abono), 0) FROM reservas
            WHERE estado IN ('confirmada','completada')) AS abonos_recaudados,
        (SELECT COALESCE(SUM(saldo), 0) FROM reservas WHERE estado = 'confirmada') AS saldo_por_cobrar,
        (SELECT COUNT(*) FROM mensajes WHERE leido = 0) AS mensajes_nuevos
    "
)->fetch();

$clientes = $pdo->query(
    "SELECT id, nombre, correo FROM usuarios WHERE rol = 'cliente' AND activo = 1 ORDER BY nombre"
)->fetchAll();

$canchasActivas = $pdo->query('SELECT id, nombre, sede, precio_hora FROM canchas WHERE activa = 1 ORDER BY nombre')->fetchAll();

/* Tabla que comparten el panel y el listado de reservas. */
function tabla_reservas(array $reservas): string
{
    if (!$reservas) {
        return '<div class="estado-vacio" style="margin:16px;">No hay reservas que coincidan con el filtro seleccionado.</div>';
    }

    // Una sola consulta para toda la tabla: así se muestran los turnos reales,
    // también los alternos, sin preguntar por cada reserva.
    $turnos = [];
    $ids = array_map(static fn ($reserva) => (int) $reserva['id'], $reservas);
    if ($ids) {
        $marcas = implode(',', array_fill(0, count($ids), '?'));
        $consulta = conexion()->prepare(
            "SELECT reserva_id, hora_inicio FROM reserva_bloques
              WHERE reserva_id IN ($marcas) ORDER BY hora_inicio"
        );
        $consulta->execute($ids);
        foreach ($consulta->fetchAll() as $bloque) {
            $turnos[(int) $bloque['reserva_id']][] = substr((string) $bloque['hora_inicio'], 0, 5);
        }
    }

    $html = '<div class="tabla-responsive-wrapper"><table class="tabla-admin"><thead><tr>'
        . '<th scope="col">Reserva / Cancha</th><th scope="col">Cliente</th><th scope="col">Fecha y Horario</th>'
        . '<th scope="col" class="col-center">Estado</th><th scope="col">Finanzas (Total / Abono / Saldo)</th>'
        . '<th scope="col" class="col-right">Acciones</th></tr></thead><tbody>';

    foreach ($reservas as $reserva) {
        $alerta = $reserva['estado'] === 'pendiente' ? ' class="admin-fila-alerta"' : '';
        $horario = texto_turnos($turnos[(int) $reserva['id']] ?? []);
        if ($horario === '') {
            $horario = rango_horario($reserva['hora_inicio'], $reserva['hora_fin']);
        }
        $html .= '<tr' . $alerta . '>'
            . '<td><strong style="color:var(--color-primario); display:block;">' . e($reserva['codigo']) . '</strong>'
            . '<span style="font-size:0.82rem; color:var(--color-texto-suave);">' . e($reserva['cancha_nombre']) . '</span></td>'
            . '<td><strong>' . e($reserva['cliente']) . '</strong>'
            . '<div style="font-size:0.76rem; color:var(--color-texto-muted);">'
            . e($reserva['telefono']) . ' • ' . e($reserva['correo']) . '</div></td>'
            . '<td><strong>' . e($reserva['fecha']) . '</strong>'
            . '<div style="color:var(--color-texto-suave);">'
            . e($horario)
            . ' (' . (int) $reserva['horas'] . ' h)</div></td>'
            . '<td class="col-center"><span class="' . e(clase_estado($reserva['estado'])) . '">'
            . e(texto_estado($reserva['estado'])) . '</span></td>'
            . '<td><div>Total: <strong class="tabular">' . dinero($reserva['total']) . '</strong></div>'
            . '<div style="color:var(--color-verde);">Abono: <strong class="tabular">' . dinero($reserva['abono']) . '</strong></div>'
            . '<div style="color:var(--color-ambar);">Saldo: <span class="tabular">' . dinero($reserva['saldo']) . '</span></div></td>'
            . '<td class="col-right"><div class="acciones-inline">';

        if ($reserva['estado'] === 'pendiente') {
            $html .= '<form action="admin.php" method="POST">' . csrf_campo()
                . '<input type="hidden" name="accion" value="reserva_confirmar">'
                . '<input type="hidden" name="id" value="' . (int) $reserva['id'] . '">'
                . '<button type="submit" class="btn-primario btn-validar">Validar abono</button></form>';
        }

        if ($reserva['estado'] === 'confirmada') {
            $html .= '<form action="admin.php" method="POST">' . csrf_campo()
                . '<input type="hidden" name="accion" value="reserva_pago">'
                . '<input type="hidden" name="id" value="' . (int) $reserva['id'] . '">'
                . '<select name="metodo" class="form-control" aria-label="Método de cobro">'
                . '<option value="efectivo">Efectivo</option>'
                . '<option value="yappy">Yappy</option>'
                . '<option value="clave">Clave / POS</option>'
                . '</select>'
                . '<button type="submit" class="btn-primario btn-pos">Cobrar ' . dinero($reserva['saldo']) . '</button></form>';
        }

        if (in_array($reserva['estado'], ['pendiente', 'confirmada'], true)) {
            $html .= '<form action="admin.php" method="POST">' . csrf_campo()
                . '<input type="hidden" name="accion" value="reserva_cancelar">'
                . '<input type="hidden" name="id" value="' . (int) $reserva['id'] . '">'
                . '<button type="submit" class="btn-mini btn-mini-peligro">Cancelar</button></form>';
        }

        if (!in_array($reserva['estado'], ['pendiente', 'confirmada'], true)) {
            $html .= '<span style="font-size:0.78rem; color:var(--color-texto-muted);">Sin acciones</span>';
        }

        $html .= '</div></td></tr>';
    }

    return $html . '</tbody></table></div>';
}

/* Datos que necesita cada vista. */
$reservasPanel = $pdo->query(
    'SELECT r.*, u.nombre AS cliente, u.correo, u.telefono, c.nombre AS cancha_nombre, c.sede
       FROM reservas r
       INNER JOIN usuarios u ON u.id = r.usuario_id
       INNER JOIN canchas c  ON c.id = r.cancha_id
      ORDER BY r.creada_en DESC, r.id DESC
      LIMIT 8'
)->fetchAll();

$filtroReserva = in_array($_GET['estado'] ?? '', ['pendiente', 'confirmada', 'completada', 'cancelada', 'vencida'], true)
    ? $_GET['estado'] : '';
$busqueda = trim((string) ($_GET['q'] ?? ''));

$sqlReservas = 'SELECT r.*, u.nombre AS cliente, u.correo, u.telefono, c.nombre AS cancha_nombre, c.sede
                  FROM reservas r
                  INNER JOIN usuarios u ON u.id = r.usuario_id
                  INNER JOIN canchas c  ON c.id = r.cancha_id
                 WHERE 1 = 1';
$parametrosReservas = [];
if ($filtroReserva !== '') {
    $sqlReservas .= ' AND r.estado = :estado';
    $parametrosReservas[':estado'] = $filtroReserva;
}
if ($busqueda !== '') {
    $sqlReservas .= ' AND (r.codigo LIKE :busqueda OR u.nombre LIKE :busqueda
                        OR u.correo LIKE :busqueda OR c.nombre LIKE :busqueda)';
    $parametrosReservas[':busqueda'] = '%' . $busqueda . '%';
}
$sqlReservas .= ' ORDER BY r.fecha DESC, r.hora_inicio DESC LIMIT 100';
$consultaReservas = $pdo->prepare($sqlReservas);
$consultaReservas->execute($parametrosReservas);
$reservasLista = $consultaReservas->fetchAll();

$usuariosLista = $pdo->query(
    'SELECT u.*, (SELECT COUNT(*) FROM reservas r WHERE r.usuario_id = u.id) AS total_reservas
       FROM usuarios u ORDER BY u.rol ASC, u.nombre ASC'
)->fetchAll();

$mensajesLista = $pdo->query('SELECT * FROM mensajes ORDER BY creado_en DESC, id DESC')->fetchAll();

$bloqueosLista = $pdo->query(
    'SELECT b.*, c.nombre AS cancha_nombre FROM bloqueos b
       INNER JOIN canchas c ON c.id = b.cancha_id
      ORDER BY b.fecha DESC, b.hora_inicio ASC'
)->fetchAll();

if ($vista === 'cancha') {
    $idEdicion  = (int) ($_GET['id'] ?? 0);
    $encontrada = $idEdicion > 0 ? buscar_cancha($idEdicion) : null;
    if (!$encontrada) {
        flash('error', 'Elige una instalación existente para editarla.');
        redirigir('admin.php?vista=canchas');
    }
    $canchaEdicion = $encontrada;
}

/* Reserva asistida: primero se consulta la disponibilidad y luego se confirma. */
$asistidaCliente = (int) ($_GET['asistida_cliente'] ?? 0);
$asistidaCancha  = (int) ($_GET['asistida_cancha'] ?? 0);
$asistidaFecha   = (string) ($_GET['asistida_fecha'] ?? date('Y-m-d'));

$asistidaLista = $vista === 'reservas'
    && in_array($asistidaCancha, array_map(static fn ($fila) => (int) $fila['id'], $canchasActivas), true)
    && in_array($asistidaCliente, array_map(static fn ($fila) => (int) $fila['id'], $clientes), true)
    && fecha_valida($asistidaFecha)
    && $asistidaFecha >= date('Y-m-d');

$disponibilidadAsistida = $asistidaLista ? disponibilidad_dia($pdo, $asistidaCancha, $asistidaFecha) : [];
$libresAsistida = 0;
foreach ($disponibilidadAsistida as $horaAsistida => $turnoAsistida) {
    if ($turnoAsistida['estado'] === 'libre' && !turno_ya_paso($asistidaFecha, $horaAsistida)) {
        $libresAsistida++;
    }
}

$imagenesDisponibles = array_map('basename', glob(__DIR__ . '/img/*.jpg') ?: []);

$titulo = 'Panel de Control Administrativo - Birrias de One';
$activo = '';
require __DIR__ . '/includes/header.php';

$menuAdmin = [
    'panel'         => ['Panel de Control', 'M9 3h6v4H9zM3 9h18v12H3z'],
    'canchas'       => ['Canchas', 'M3 3h18v18H3zM3 9h18M9 21V9'],
    'reservas'      => ['Reservas y POS', 'M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6'],
    'usuarios'      => ['Usuarios', 'M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8z'],
    'mensajes'      => ['Mensajes', 'M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z'],
    'mantenimiento' => ['Mantenimiento', 'M14.7 6.3a4 4 0 0 1-5.4 5.4L4 17v3h3l5.3-5.3a4 4 0 0 1 5.4-5.4z'],
];
?>

<div class="admin-layout">

  <aside class="admin-sidebar" aria-label="Módulos de gestión">
    <div>
      <div style="margin-bottom:24px;">
        <div class="sidebar-seccion-titulo">Módulos de Gestión</div>
        <?php foreach ($menuAdmin as $clave => [$texto, $ruta]): ?>
          <a href="admin.php?vista=<?= e($clave) ?>" class="sidebar-btn<?= $vista === $clave ? ' activo' : '' ?>">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
              <path d="<?= e($ruta) ?>"/>
            </svg>
            <span><?= e($texto) ?></span>
            <?php if ($clave === 'mensajes' && (int) $metricas['mensajes_nuevos'] > 0): ?>
              <span style="margin-left:auto; background:var(--color-ambar); color:#fff; border-radius:20px; padding:1px 8px; font-size:0.72rem;">
                <?= (int) $metricas['mensajes_nuevos'] ?>
              </span>
            <?php endif; ?>
          </a>
        <?php endforeach; ?>
      </div>

      <div>
        <div class="sidebar-seccion-titulo">Sitio Público</div>
        <a href="index.php" class="sidebar-btn">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15 15 0 0 1 0 20 15 15 0 0 1 0-20z"/>
          </svg>
          <span>Ver sitio público</span>
        </a>
      </div>
    </div>

    <div class="admin-empleado-card">
      <div class="admin-avatar"><?= e(mb_strtoupper(mb_substr($usuarioAdmin['nombre'], 0, 2))) ?></div>
      <div>
        <strong style="color:#fff; font-size:0.85rem; display:block;"><?= e($usuarioAdmin['nombre']) ?></strong>
        <span style="font-size:0.75rem; color:#94a3b8;">Recepción • <?= e($usuarioAdmin['correo']) ?></span>
      </div>
    </div>
  </aside>

  <main class="admin-contenido" id="contenido">

    <?php if ($vista === 'panel'): ?>
      <div class="flex-between" style="margin-bottom:22px;">
        <div>
          <h1 style="font-size:1.5rem;">Panel de Control</h1>
          <p class="texto-suave" style="font-size:0.9rem;">
            Resumen operativo del complejo deportivo • <?= e(fecha_larga(date('Y-m-d'))) ?>
          </p>
        </div>
        <a href="admin.php?vista=reservas" class="btn-primario" style="padding:10px 18px; font-size:0.9rem; text-decoration:none;">
          + Nueva reserva asistida
        </a>
      </div>

      <div class="grid-metricas">
        <div class="tarjeta-metrica">
          <span class="reserva-valor-etiqueta">Instalaciones Activas</span>
          <div class="tabular" style="font-size:1.8rem; font-weight:800; color:var(--color-primario);">
            <?= (int) $metricas['canchas_activas'] ?> <span style="font-size:0.9rem;">de <?= (int) $metricas['canchas_total'] ?></span>
          </div>
          <span style="font-size:0.8rem; color:var(--color-verde); font-weight:600;">Habilitadas para reservar</span>
        </div>
        <div class="tarjeta-metrica">
          <span class="reserva-valor-etiqueta">Turnos de Hoy</span>
          <div class="tabular" style="font-size:1.8rem; font-weight:800; color:var(--color-primario);"><?= (int) $metricas['reservas_hoy'] ?></div>
          <span style="font-size:0.8rem; color:var(--color-texto-suave);">Reservas con turno hoy</span>
        </div>
        <div class="tarjeta-metrica">
          <span class="reserva-valor-etiqueta">Abonos por Validar</span>
          <div class="tabular" style="font-size:1.8rem; font-weight:800; color:var(--color-ambar);"><?= (int) $metricas['pendientes'] ?></div>
          <span style="font-size:0.8rem; color:var(--color-ambar); font-weight:600;">TTL de <?= RESERVA_TTL_MINUTOS ?> minutos</span>
        </div>
        <div class="tarjeta-metrica">
          <span class="reserva-valor-etiqueta">Abonos 30% Recaudados</span>
          <div class="tabular" style="font-size:1.8rem; font-weight:800; color:var(--color-verde);"><?= dinero($metricas['abonos_recaudados']) ?></div>
          <span style="font-size:0.8rem; color:var(--color-texto-suave);">Saldo por cobrar: <?= dinero($metricas['saldo_por_cobrar']) ?></span>
        </div>
      </div>

      <div class="flex-between" style="margin-bottom:14px;">
        <h2 style="font-size:1.2rem;">Últimas reservas registradas</h2>
        <a href="admin.php?vista=reservas" class="enlace-verde">Ver todas &rarr;</a>
      </div>
      <div class="admin-tabla-card"><?= tabla_reservas($reservasPanel) ?></div>

    <?php elseif ($vista === 'canchas'): ?>
      <div class="flex-between" style="margin-bottom:20px;">
        <div>
          <h1 style="font-size:1.5rem;">Gestión de Canchas</h1>
          <p class="texto-suave" style="font-size:0.9rem;">
            Edita las <?= (int) $metricas['canchas_total'] ?> instalaciones: datos, tarifa y estado.
          </p>
        </div>
      </div>

      <?php
      $todasCanchas = $pdo->query('SELECT * FROM canchas ORDER BY id')->fetchAll();
      ?>
      <div class="admin-tabla-card">
        <div class="tabla-responsive-wrapper">
          <table class="tabla-admin">
            <thead>
              <tr>
                <th scope="col">Instalación y Ubicación</th>
                <th scope="col">Disciplina</th>
                <th scope="col">Cubierta</th>
                <th scope="col">Tarifa / Abono 30%</th>
                <th scope="col" class="col-center">Estado</th>
                <th scope="col" class="col-right">Acciones</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($todasCanchas as $fila): ?>
                <tr>
                  <td>
                    <div class="admin-cancha-item">
                      <img src="<?= e(imagen_cancha($fila['imagen'])) ?>" alt="" class="admin-cancha-thumb">
                      <div>
                        <strong class="admin-cancha-nombre"><?= e($fila['nombre']) ?></strong>
                        <div class="admin-cancha-sector"><?= e($fila['sede']) ?>, Panamá</div>
                      </div>
                    </div>
                  </td>
                  <td><?= e(etiqueta_disciplina($fila['disciplina'])) ?><?= $fila['modalidad'] ? ' (' . e($fila['modalidad']) . ')' : '' ?></td>
                  <td><span class="badge <?= $fila['cubierta'] === 'Techada' ? 'badge-techada' : 'badge-airelibre' ?>"><?= e($fila['cubierta']) ?></span></td>
                  <td><strong><?= dinero($fila['precio_hora']) ?>/h</strong>
                    <span class="admin-tarifa-abono">(Abono <?= dinero((float) $fila['precio_hora'] * ABONO_PORCENTAJE) ?>)</span>
                  </td>
                  <td class="col-center">
                    <?php if ((int) $fila['activa'] === 1): ?>
                      <span class="badge badge-confirmada">Activa</span>
                    <?php else: ?>
                      <span class="badge-cancelada">Pausada</span>
                    <?php endif; ?>
                  </td>
                  <td class="col-right">
                    <div class="acciones-inline">
                      <a href="admin.php?vista=cancha&id=<?= (int) $fila['id'] ?>" class="btn-acceso">Editar</a>
                      <form action="admin.php" method="POST">
                        <?= csrf_campo() ?>
                        <input type="hidden" name="accion" value="cancha_estado">
                        <input type="hidden" name="id" value="<?= (int) $fila['id'] ?>">
                        <input type="hidden" name="nuevo" value="<?= (int) $fila['activa'] === 1 ? 0 : 1 ?>">
                        <button type="submit" class="btn-mini <?= (int) $fila['activa'] === 1 ? 'btn-mini-peligro' : 'btn-mini-exito' ?>">
                          <?= (int) $fila['activa'] === 1 ? 'Pausar' : 'Activar' ?>
                        </button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

    <?php elseif ($vista === 'cancha'): ?>
      <div class="flex-between" style="margin-bottom:20px;">
        <div>
          <h1 style="font-size:1.5rem;">Editar instalación</h1>
          <p class="texto-suave" style="font-size:0.9rem;">Los cambios se ven de inmediato en el catálogo público.</p>
        </div>
        <a href="admin.php?vista=canchas" class="btn-acceso">&larr; Volver al listado</a>
      </div>

      <form action="admin.php" method="POST" class="admin-form-card">
        <?= csrf_campo() ?>
        <input type="hidden" name="accion" value="cancha_guardar">
        <input type="hidden" name="id" value="<?= (int) $canchaEdicion['id'] ?>">

        <div class="admin-form-grid">
          <div class="admin-form-full">
            <label for="cancha-nombre" class="form-label">Nombre de la instalación</label>
            <input type="text" id="cancha-nombre" name="nombre" required class="form-control"
                   value="<?= e($canchaEdicion['nombre']) ?>" placeholder="Cancha Sintética Centenario">
          </div>

          <div>
            <label for="cancha-disciplina" class="form-label">Disciplina</label>
            <select id="cancha-disciplina" name="disciplina" class="form-control">
              <?php foreach (['Futbol', 'Basquetbol', 'Tenis', 'Padel', 'Voleibol', 'Badminton'] as $disciplina): ?>
                <option value="<?= e($disciplina) ?>" <?= $canchaEdicion['disciplina'] === $disciplina ? 'selected' : '' ?>>
                  <?= e(etiqueta_disciplina($disciplina)) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label for="cancha-modalidad" class="form-label">Modalidad</label>
            <input type="text" id="cancha-modalidad" name="modalidad" class="form-control"
                   value="<?= e($canchaEdicion['modalidad']) ?>" placeholder="Modular (5, 7, 9)">
          </div>

          <div>
            <label for="cancha-superficie" class="form-label">Superficie</label>
            <select id="cancha-superficie" name="superficie" class="form-control">
              <?php foreach (['Césped sintético', 'Tabloncillo', 'Concreto pulido', 'Arcilla', 'Arena', 'Cemento sintético'] as $superficie): ?>
                <option value="<?= e($superficie) ?>" <?= $canchaEdicion['superficie'] === $superficie ? 'selected' : '' ?>>
                  <?= e($superficie) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label for="cancha-cubierta" class="form-label">Cubierta</label>
            <select id="cancha-cubierta" name="cubierta" class="form-control">
              <?php foreach (['Techada', 'Al aire libre'] as $cubierta): ?>
                <option value="<?= e($cubierta) ?>" <?= $canchaEdicion['cubierta'] === $cubierta ? 'selected' : '' ?>>
                  <?= e($cubierta) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label for="cancha-sede" class="form-label">Sector / Sede</label>
            <input type="text" id="cancha-sede" name="sede" required class="form-control"
                   value="<?= e($canchaEdicion['sede']) ?>" placeholder="Vía Centenario">
          </div>

          <div>
            <label for="cancha-direccion" class="form-label">Dirección completa</label>
            <input type="text" id="cancha-direccion" name="direccion" required class="form-control"
                   value="<?= e($canchaEdicion['direccion']) ?>" placeholder="Vía Centenario, Ancón, Ciudad de Panamá">
          </div>

          <div>
            <label for="cancha-precio" class="form-label">Tarifa por hora ($)</label>
            <input type="number" id="cancha-precio" name="precio_hora" required min="1" step="0.01" class="form-control"
                   value="<?= e($canchaEdicion['precio_hora']) ?>" placeholder="35.00">
          </div>

          <div>
            <label for="cancha-imagen" class="form-label">Imagen</label>
            <select id="cancha-imagen" name="imagen" class="form-control">
              <?php foreach ($imagenesDisponibles as $imagen): ?>
                <option value="<?= e($imagen) ?>" <?= $canchaEdicion['imagen'] === $imagen ? 'selected' : '' ?>>
                  <?= e($imagen) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="admin-form-full">
            <label for="cancha-descripcion" class="form-label">Descripción</label>
            <textarea id="cancha-descripcion" name="descripcion" rows="3" required class="form-control"><?= e($canchaEdicion['descripcion']) ?></textarea>
          </div>

          <div class="admin-form-full">
            <label for="cancha-calzado" class="form-label">Calzado reglamentario</label>
            <input type="text" id="cancha-calzado" name="calzado" required class="form-control"
                   value="<?= e($canchaEdicion['calzado']) ?>" placeholder="Zapatillas multitaco (turf TF)...">
          </div>

          <div class="admin-form-full">
            <label class="filtro-label" style="font-weight:600;">
              <input type="checkbox" name="activa" value="1" <?= (int) $canchaEdicion['activa'] === 1 ? 'checked' : '' ?>>
              Instalación habilitada para recibir reservas
            </label>
          </div>
        </div>

        <div class="acciones-inline" style="justify-content:flex-start; margin-top:22px;">
          <button type="submit" class="btn-primario" style="padding:11px 26px;">Guardar instalación</button>
          <a href="admin.php?vista=canchas" class="btn-acceso">Cancelar</a>
        </div>
      </form>

    <?php elseif ($vista === 'reservas'): ?>
      <div class="flex-between" style="margin-bottom:18px;">
        <div>
          <h1 style="font-size:1.5rem;">Reservas y Cobro en Sitio</h1>
          <p class="texto-suave" style="font-size:0.9rem;">
            Valida comprobantes de abono y registra la liquidación del 70% en recepción.
          </p>
        </div>
      </div>

      <details class="admin-form-card" style="max-width:100%; margin-bottom:22px; padding:0;"<?= $asistidaLista ? ' open' : '' ?>>
        <summary style="padding:16px 20px; cursor:pointer; font-weight:700; color:var(--color-primario);">
          + Registrar reserva asistida (mostrador)
        </summary>

        <form action="admin.php" method="GET" style="padding:0 20px 18px;">
          <input type="hidden" name="vista" value="reservas">

          <div class="admin-form-grid">
            <div>
              <label for="asistida-cliente" class="form-label">Cliente</label>
              <select id="asistida-cliente" name="asistida_cliente" required class="form-control">
                <?php foreach ($clientes as $cliente): ?>
                  <option value="<?= (int) $cliente['id'] ?>" <?= (int) $cliente['id'] === $asistidaCliente ? 'selected' : '' ?>><?= e($cliente['nombre']) ?> — <?= e($cliente['correo']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div>
              <label for="asistida-cancha" class="form-label">Instalación</label>
              <select id="asistida-cancha" name="asistida_cancha" required class="form-control">
                <?php foreach ($canchasActivas as $canchaOpcion): ?>
                  <option value="<?= (int) $canchaOpcion['id'] ?>" <?= (int) $canchaOpcion['id'] === $asistidaCancha ? 'selected' : '' ?>>
                    <?= e($canchaOpcion['nombre']) ?> (<?= e($canchaOpcion['sede']) ?>) — <?= dinero($canchaOpcion['precio_hora']) ?>/h
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div>
              <label for="asistida-fecha" class="form-label">Fecha</label>
              <input type="date" id="asistida-fecha" name="asistida_fecha" required class="form-control"
                     min="<?= e(date('Y-m-d')) ?>" value="<?= e($asistidaFecha) ?>">
            </div>
          </div>

          <button type="submit" class="btn-primario" style="padding:10px 22px; margin-top:16px;">
            Ver turnos libres
          </button>
        </form>

        <?php if ($asistidaLista): ?>
          <form action="admin.php" method="POST" style="padding:0 20px 20px; border-top:1px solid var(--color-borde);">
            <?= csrf_campo() ?>
            <input type="hidden" name="accion" value="reserva_asistida">
            <input type="hidden" name="usuario_id" value="<?= (int) $asistidaCliente ?>">
            <input type="hidden" name="cancha_id" value="<?= (int) $asistidaCancha ?>">
            <input type="hidden" name="fecha" value="<?= e($asistidaFecha) ?>">

            <p class="texto-suave" style="font-size:0.86rem; margin:16px 0 10px;">
              <?= e(fecha_larga($asistidaFecha)) ?> • <?= $libresAsistida ?> turnos libres de <?= count(horas_del_dia()) ?>.
              Las horas en gris ya están ocupadas, bloqueadas o fuera de horario.
            </p>

            <div class="selector-horas">
              <?php foreach (horas_del_dia() as $hora): ?>
                <?php if ($disponibilidadAsistida[$hora]['estado'] === 'libre' && !turno_ya_paso($asistidaFecha, $hora)): ?>
                  <label class="chip-opcion">
                    <input type="checkbox" name="horas[]" value="<?= e($hora) ?>">
                    <span><?= e($hora) ?></span>
                  </label>
                <?php else: ?>
                  <span class="chip-opcion chip-opcion-off">
                    <span><?= e(substr($hora, 0, 5)) ?> · <?= e(turno_ya_paso($asistidaFecha, $hora) ? 'no disponible' : ($disponibilidadAsistida[$hora]['estado'] === 'pendiente' ? 'por confirmar' : texto_estado($disponibilidadAsistida[$hora]['estado']))) ?></span>
                  </span>
                <?php endif; ?>
              <?php endforeach; ?>
            </div>

            <div class="admin-form-grid" style="margin-top:18px;">
              <div>
                <label for="asistida-metodo" class="form-label">Método de pago</label>
                <select id="asistida-metodo" name="metodo" class="form-control">
                  <option value="efectivo">Efectivo en ventanilla</option>
                  <option value="yappy">Yappy presencial</option>
                  <option value="clave">Tarjeta Clave / POS</option>
                </select>
              </div>

              <div>
                <label for="asistida-pago" class="form-label">Pago recibido en caja</label>
                <select id="asistida-pago" name="pago" class="form-control">
                  <option value="abono">Solo el abono (30%) · queda saldo por cobrar</option>
                  <option value="total">Pago total (100%) · sin saldo pendiente</option>
                </select>
              </div>
            </div>

            <button type="submit" class="btn-primario" style="padding:10px 22px; margin-top:16px;">
              Registrar reserva
            </button>
          </form>
        <?php else: ?>
          <p class="texto-suave" style="padding:0 20px 20px; font-size:0.86rem;">
            Elige cliente, instalación y fecha y pulsa «Ver turnos libres» para revisar qué horas están ocupadas antes de confirmar.
          </p>
        <?php endif; ?>
      </details>

      <form action="admin.php" method="GET" class="admin-filtros">
        <input type="hidden" name="vista" value="reservas">
        <input type="search" name="q" class="form-control" style="max-width:280px;"
               placeholder="Buscar por código, cliente o cancha" value="<?= e($busqueda) ?>">
        <select name="estado" class="form-control" style="max-width:200px;">
          <option value="">Todos los estados</option>
          <?php foreach (['pendiente', 'confirmada', 'completada', 'cancelada', 'vencida'] as $estado): ?>
            <option value="<?= e($estado) ?>" <?= $filtroReserva === $estado ? 'selected' : '' ?>>
              <?= e(texto_estado($estado)) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="btn-primario" style="padding:8px 18px; font-size:0.85rem;">Filtrar</button>
        <a href="admin.php?vista=reservas" class="btn-acceso">Limpiar</a>
      </form>

      <div class="admin-tabla-card"><?= tabla_reservas($reservasLista) ?></div>

    <?php elseif ($vista === 'usuarios'): ?>
      <div class="flex-between" style="margin-bottom:20px;">
        <div>
          <h1 style="font-size:1.5rem;">Usuarios Registrados</h1>
          <p class="texto-suave" style="font-size:0.9rem;">
            <?= count($usuariosLista) ?> cuentas en el sistema. Las cuentas desactivadas no pueden iniciar sesión.
          </p>
        </div>
        <a href="login.php" class="btn-acceso">Ir al registro público</a>
      </div>

      <div class="admin-tabla-card">
        <div class="tabla-responsive-wrapper">
          <table class="tabla-admin">
            <thead>
              <tr>
                <th scope="col">Usuario</th>
                <th scope="col">Contacto</th>
                <th scope="col" class="col-center">Reservas</th>
                <th scope="col" class="col-center">Rol</th>
                <th scope="col" class="col-center">Estado</th>
                <th scope="col" class="col-right">Acciones</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($usuariosLista as $fila): ?>
                <tr>
                  <td>
                    <strong style="color:var(--color-primario);"><?= e($fila['nombre']) ?></strong>
                    <div style="font-size:0.78rem; color:var(--color-texto-muted);">
                      Registrado el <?= e(date('d/m/Y', strtotime($fila['creado_en']))) ?>
                    </div>
                  </td>
                  <td>
                    <?= e($fila['correo']) ?>
                    <div style="font-size:0.78rem; color:var(--color-texto-muted);"><?= e($fila['telefono']) ?></div>
                  </td>
                  <td class="col-center"><?= (int) $fila['total_reservas'] ?></td>
                  <td class="col-center">
                    <form action="admin.php" method="POST" class="acciones-inline" style="justify-content:center;">
                      <?= csrf_campo() ?>
                      <input type="hidden" name="accion" value="usuario_rol">
                      <input type="hidden" name="id" value="<?= (int) $fila['id'] ?>">
                      <select name="rol" class="form-control" aria-label="Rol de <?= e($fila['nombre']) ?>">
                        <option value="cliente" <?= $fila['rol'] === 'cliente' ? 'selected' : '' ?>>Cliente</option>
                        <option value="admin" <?= $fila['rol'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                      </select>
                      <button type="submit" class="btn-mini">Cambiar</button>
                    </form>
                  </td>
                  <td class="col-center">
                    <?= (int) $fila['activo'] === 1
                        ? '<span class="badge badge-confirmada">Activo</span>'
                        : '<span class="badge-cancelada">Inactivo</span>' ?>
                  </td>
                  <td class="col-right">
                    <form action="admin.php" method="POST">
                      <?= csrf_campo() ?>
                      <input type="hidden" name="accion" value="usuario_estado">
                      <input type="hidden" name="id" value="<?= (int) $fila['id'] ?>">
                      <input type="hidden" name="nuevo" value="<?= (int) $fila['activo'] === 1 ? 0 : 1 ?>">
                      <button type="submit" class="btn-mini <?= (int) $fila['activo'] === 1 ? 'btn-mini-peligro' : 'btn-mini-exito' ?>">
                        <?= (int) $fila['activo'] === 1 ? 'Desactivar' : 'Activar' ?>
                      </button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

    <?php elseif ($vista === 'mensajes'): ?>
      <div class="flex-between" style="margin-bottom:20px;">
        <div>
          <h1 style="font-size:1.5rem;">Mensajes de Contacto</h1>
          <p class="texto-suave" style="font-size:0.9rem;">
            <?= (int) $metricas['mensajes_nuevos'] ?> mensajes sin atender de un total de <?= count($mensajesLista) ?>.
          </p>
        </div>
      </div>

      <?php if (!$mensajesLista): ?>
        <div class="estado-vacio">Todavía no hay mensajes enviados desde el formulario de contacto.</div>
      <?php endif; ?>

      <?php
      $etiquetasAsunto = [
          'consulta' => 'Consulta de tarifas',
          'abono'    => 'Comprobante de abono',
          'torneo'   => 'Torneos y eventos',
          'otro'     => 'Otro tema',
      ];
      foreach ($mensajesLista as $mensaje): ?>
        <article class="mensaje-card<?= (int) $mensaje['leido'] === 0 ? ' no-leido' : '' ?>">
          <div class="flex-between" style="margin-bottom:10px;">
            <div>
              <strong style="color:var(--color-primario); font-size:1rem;"><?= e($mensaje['nombre']) ?></strong>
              <div style="font-size:0.8rem; color:var(--color-texto-muted);">
                <?= e($mensaje['correo']) ?> • <?= e(date('d/m/Y H:i', strtotime($mensaje['creado_en']))) ?>
              </div>
            </div>
            <div class="acciones-inline">
              <span class="badge-pendiente" style="font-size:0.75rem;"><?= e($etiquetasAsunto[$mensaje['asunto']] ?? $mensaje['asunto']) ?></span>
              <a href="mailto:<?= e($mensaje['correo']) ?>" class="btn-acceso" style="font-size:0.78rem;">Responder</a>
              <form action="admin.php" method="POST">
                <?= csrf_campo() ?>
                <input type="hidden" name="accion" value="mensaje_leido">
                <input type="hidden" name="id" value="<?= (int) $mensaje['id'] ?>">
                <input type="hidden" name="nuevo" value="<?= (int) $mensaje['leido'] === 1 ? 0 : 1 ?>">
                <button type="submit" class="btn-mini">
                  <?= (int) $mensaje['leido'] === 1 ? 'Marcar pendiente' : 'Marcar atendido' ?>
                </button>
              </form>
            </div>
          </div>
          <p style="font-size:0.9rem; color:var(--color-texto-suave); line-height:1.55; margin:0;">
            <?= nl2br(e($mensaje['mensaje'])) ?>
          </p>
        </article>
      <?php endforeach; ?>

    <?php elseif ($vista === 'mantenimiento'): ?>
      <div class="flex-between" style="margin-bottom:20px;">
        <div>
          <h1 style="font-size:1.5rem;">Bloqueos por Mantenimiento</h1>
          <p class="texto-suave" style="font-size:0.9rem;">
            Los turnos bloqueados aparecen como «Mantenimiento» y no pueden reservarse en línea.
          </p>
        </div>
      </div>

      <form action="admin.php" method="POST" class="admin-form-card" style="max-width:100%; margin-bottom:24px;">
        <?= csrf_campo() ?>
        <input type="hidden" name="accion" value="bloqueo_crear">

        <div class="admin-form-grid">
          <div>
            <label for="bloqueo-cancha" class="form-label">Instalación</label>
            <select id="bloqueo-cancha" name="cancha_id" required class="form-control">
              <?php foreach ($canchasActivas as $canchaOpcion): ?>
                <option value="<?= (int) $canchaOpcion['id'] ?>"><?= e($canchaOpcion['nombre']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label for="bloqueo-fecha" class="form-label">Fecha</label>
            <input type="date" id="bloqueo-fecha" name="fecha" required class="form-control"
                   min="<?= e(date('Y-m-d')) ?>" value="<?= e(date('Y-m-d')) ?>">
          </div>

          <div>
            <label for="bloqueo-hora" class="form-label">Turno</label>
            <select id="bloqueo-hora" name="hora_inicio" required class="form-control">
              <?php foreach (horas_del_dia() as $hora): ?>
                <option value="<?= e($hora) ?>"><?= e(rango_horario($hora, sumar_horas($hora, 1))) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label for="bloqueo-motivo" class="form-label">Motivo</label>
            <input type="text" id="bloqueo-motivo" name="motivo" required class="form-control"
                   placeholder="Repintado de líneas, cambio de redes...">
          </div>
        </div>

        <button type="submit" class="btn-primario" style="padding:10px 22px; margin-top:16px;">Programar bloqueo</button>
      </form>

      <div class="admin-tabla-card">
        <div class="tabla-responsive-wrapper">
          <table class="tabla-admin">
            <thead>
              <tr>
                <th scope="col">Instalación</th>
                <th scope="col">Fecha</th>
                <th scope="col">Turno</th>
                <th scope="col">Motivo</th>
                <th scope="col" class="col-right">Acción</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!$bloqueosLista): ?>
                <tr><td colspan="5">No hay bloqueos de mantenimiento programados.</td></tr>
              <?php endif; ?>
              <?php foreach ($bloqueosLista as $bloqueo): ?>
                <tr>
                  <td><strong style="color:var(--color-primario);"><?= e($bloqueo['cancha_nombre']) ?></strong></td>
                  <td><?= e($bloqueo['fecha']) ?></td>
                  <td><?= e(rango_horario($bloqueo['hora_inicio'], sumar_horas(substr($bloqueo['hora_inicio'], 0, 5), 1))) ?></td>
                  <td style="font-size:0.84rem; color:var(--color-texto-suave);"><?= e($bloqueo['motivo']) ?></td>
                  <td class="col-right">
                    <form action="admin.php" method="POST">
                      <?= csrf_campo() ?>
                      <input type="hidden" name="accion" value="bloqueo_eliminar">
                      <input type="hidden" name="id" value="<?= (int) $bloqueo['id'] ?>">
                      <button type="submit" class="btn-mini btn-mini-peligro">Liberar turno</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    <?php endif; ?>

  </main>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
