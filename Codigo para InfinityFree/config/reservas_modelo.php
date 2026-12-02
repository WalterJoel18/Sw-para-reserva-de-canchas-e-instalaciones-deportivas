<?php
/**
 * Todo lo que pasa con una reserva: qué turnos están libres, cómo se aparta
 * sin pisar otra, y cómo se confirma, cobra, cancela o expira.
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';

/**
 * Las reservas pendientes que pasaron su TTL se marcan como vencidas y sus
 * bloques se borran para que el horario vuelva a quedar libre.
 */
function expirar_pendientes(PDO $pdo): void
{
    $pdo->beginTransaction();
    try {
        $pdo->exec(
            "DELETE rb FROM reserva_bloques rb
               INNER JOIN reservas r ON r.id = rb.reserva_id
              WHERE r.estado = 'pendiente' AND r.expira_en IS NOT NULL AND r.expira_en < NOW()"
        );
        $pdo->exec(
            "UPDATE reservas
                SET estado = 'vencida'
              WHERE estado = 'pendiente' AND expira_en IS NOT NULL AND expira_en < NOW()"
        );
        $pdo->commit();
    } catch (Throwable $error) {
        $pdo->rollBack();
        throw $error;
    }
}

/**
 * Estado de cada turno de una cancha en una fecha:
 * [hora => ['estado' => libre|pendiente|ocupado|mantenimiento, 'codigo' => ...]].
 */
function disponibilidad_dia(PDO $pdo, int $canchaId, string $fecha): array
{
    $disponibilidad = [];
    foreach (horas_del_dia() as $hora) {
        $disponibilidad[$hora] = ['estado' => 'libre', 'codigo' => null];
    }

    $consulta = $pdo->prepare(
        "SELECT rb.hora_inicio, r.estado, r.codigo
           FROM reserva_bloques rb
           INNER JOIN reservas r ON r.id = rb.reserva_id
          WHERE rb.cancha_id = :cancha AND rb.fecha = :fecha
            AND r.estado IN ('pendiente', 'confirmada')"
    );
    $consulta->execute([':cancha' => $canchaId, ':fecha' => $fecha]);

    foreach ($consulta->fetchAll() as $bloque) {
        $hora = substr((string) $bloque['hora_inicio'], 0, 5);
        if (isset($disponibilidad[$hora])) {
            $disponibilidad[$hora] = [
                'estado' => $bloque['estado'] === 'pendiente' ? 'pendiente' : 'ocupado',
                'codigo' => $bloque['codigo'],
            ];
        }
    }

    $consulta = $pdo->prepare(
        'SELECT hora_inicio, motivo FROM bloqueos
          WHERE cancha_id = :cancha AND fecha = :fecha'
    );
    $consulta->execute([':cancha' => $canchaId, ':fecha' => $fecha]);

    foreach ($consulta->fetchAll() as $bloqueo) {
        $hora = substr((string) $bloqueo['hora_inicio'], 0, 5);
        if (isset($disponibilidad[$hora])) {
            $disponibilidad[$hora] = ['estado' => 'mantenimiento', 'codigo' => null];
        }
    }

    return $disponibilidad;
}

/**
 * Crea la reserva y sus bloques si los turnos siguen libres.
 * Devuelve ['ok' => bool, 'mensaje' => string, 'id' => ?int, 'codigo' => ?string].
 */
function crear_reserva(
    PDO $pdo,
    int $usuarioId,
    int $canchaId,
    string $fecha,
    array $horas,
    string $estado = 'pendiente',
    ?string $metodoPago = null
): array {
    $cancha = buscar_cancha($canchaId);
    if (!$cancha || (int) $cancha['activa'] !== 1) {
        return ['ok' => false, 'mensaje' => 'La instalación seleccionada no está disponible.', 'id' => null, 'codigo' => null];
    }

    if (!fecha_valida($fecha) || $fecha < date('Y-m-d')) {
        return ['ok' => false, 'mensaje' => 'La fecha seleccionada no es válida.', 'id' => null, 'codigo' => null];
    }

    // Quitamos repetidos y dejamos solo horas del horario del complejo.
    $validas = horas_del_dia();
    $horas = array_values(array_unique(array_filter(array_map(
        static fn ($hora) => is_string($hora) ? substr(trim($hora), 0, 5) : '',
        $horas
    ))));
    sort($horas);

    if (!$horas) {
        return ['ok' => false, 'mensaje' => 'Debes seleccionar al menos un turno horario.', 'id' => null, 'codigo' => null];
    }
    if (count($horas) > MAX_HORAS_POR_RESERVA) {
        return ['ok' => false, 'mensaje' => 'Solo puedes apartar hasta ' . MAX_HORAS_POR_RESERVA . ' turnos por reserva.', 'id' => null, 'codigo' => null];
    }
    foreach ($horas as $hora) {
        if (!in_array($hora, $validas, true)) {
            return ['ok' => false, 'mensaje' => 'Uno de los turnos seleccionados no existe en el horario del complejo.', 'id' => null, 'codigo' => null];
        }
        if (turno_ya_paso($fecha, $hora)) {
            return ['ok' => false, 'mensaje' => 'Ese turno ya empezó. Elige una hora más tarde.', 'id' => null, 'codigo' => null];
        }
    }

    // En línea no se aparta una hora que ya no alcanza a abonarse ni a cancelarse.
    // El mostrador sí puede vender la última hora porque cobra en el momento.
    if ($estado === 'pendiente' && turno_en_linea_cerrado($fecha, $horas[0])) {
        return ['ok' => false, 'mensaje' => 'Las reservas en línea se cierran ' . CANCELACION_MIN_HORAS . ' horas antes del turno. Si es para hoy, acércate a recepción.', 'id' => null, 'codigo' => null];
    }

    $cantidad = count($horas);
    $total    = round((float) $cancha['precio_hora'] * $cantidad, 2);
    $abono    = round($total * ABONO_PORCENTAJE, 2);
    $saldo    = round($total - $abono, 2);
    $marcas   = implode(', ', array_fill(0, $cantidad, '?'));
    $valores  = array_map(static fn ($hora) => $hora . ':00', $horas);

    $pdo->beginTransaction();
    try {
        // Antes de insertar revisamos las dos tablas que pueden ocupar un turno.
        // El FOR UPDATE evita que otra petición lo tome entre la revisión y el INSERT.
        $ocupados = $pdo->prepare(
            "SELECT rb.hora_inicio
               FROM reserva_bloques rb
               INNER JOIN reservas r ON r.id = rb.reserva_id
              WHERE rb.cancha_id = ? AND rb.fecha = ? AND rb.hora_inicio IN ($marcas)
                AND r.estado IN ('pendiente', 'confirmada')
              FOR UPDATE"
        );
        $ocupados->execute(array_merge([$canchaId, $fecha], $valores));
        if ($ocupados->fetchColumn() !== false) {
            $pdo->rollBack();
            return ['ok' => false, 'mensaje' => 'Uno de los turnos acaba de ser ocupado por otro usuario. Actualiza la disponibilidad y elige otro horario.', 'id' => null, 'codigo' => null];
        }

        $bloqueados = $pdo->prepare(
            "SELECT hora_inicio FROM bloqueos
              WHERE cancha_id = ? AND fecha = ? AND hora_inicio IN ($marcas)
              FOR UPDATE"
        );
        $bloqueados->execute(array_merge([$canchaId, $fecha], $valores));
        if ($bloqueados->fetchColumn() !== false) {
            $pdo->rollBack();
            return ['ok' => false, 'mensaje' => 'Uno de los turnos está bloqueado por mantenimiento. Elige otro horario.', 'id' => null, 'codigo' => null];
        }

        $consulta = $pdo->prepare(
            'INSERT INTO reservas
                (codigo, usuario_id, cancha_id, fecha, hora_inicio, hora_fin, horas,
                 total, abono, saldo, estado, metodo_pago, expira_en)
             VALUES
                (NULL, :usuario, :cancha, :fecha, :inicio, :fin, :horas,
                 :total, :abono, :saldo, :estado, :metodo, :expira)'
        );
        $consulta->execute([
            ':usuario' => $usuarioId,
            ':cancha'  => $canchaId,
            ':fecha'   => $fecha,
            ':inicio'  => $horas[0] . ':00',
            ':fin'     => sumar_horas(end($horas), 1) . ':00',
            ':horas'   => $cantidad,
            ':total'   => $total,
            ':abono'   => $abono,
            ':saldo'   => $saldo,
            ':estado'  => $estado,
            ':metodo'  => $metodoPago,
            ':expira'  => $estado === 'pendiente'
                ? date('Y-m-d H:i:s', time() + RESERVA_TTL_MINUTOS * 60)
                : null,
        ]);

        $reservaId = (int) $pdo->lastInsertId();
        $codigo    = 'REC-' . str_pad((string) $reservaId, 5, '0', STR_PAD_LEFT);

        $pdo->prepare('UPDATE reservas SET codigo = :codigo WHERE id = :id')
            ->execute([':codigo' => $codigo, ':id' => $reservaId]);

        $insertarBloque = $pdo->prepare(
            'INSERT INTO reserva_bloques (reserva_id, cancha_id, fecha, hora_inicio)
             VALUES (:reserva, :cancha, :fecha, :hora)'
        );
        foreach ($horas as $hora) {
            $insertarBloque->execute([
                ':reserva' => $reservaId,
                ':cancha'  => $canchaId,
                ':fecha'   => $fecha,
                ':hora'    => $hora . ':00',
            ]);
        }

        $pdo->commit();
        return ['ok' => true, 'mensaje' => 'Reserva registrada correctamente.', 'id' => $reservaId, 'codigo' => $codigo];
    } catch (PDOException $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($error->getCode() === '23000') {
            return ['ok' => false, 'mensaje' => 'Uno de los turnos acaba de ser ocupado por otro usuario. Actualiza la disponibilidad y elige otro horario.', 'id' => null, 'codigo' => null];
        }
        throw $error;
    }
}

/**
 * Cancela una reserva propia, o cualquiera si quien cancela es administrador.
 */
function cancelar_reserva(PDO $pdo, int $reservaId, ?int $usuarioId, string $motivo): array
{
    $consulta = $pdo->prepare(
        'SELECT r.*, c.nombre AS cancha_nombre
           FROM reservas r INNER JOIN canchas c ON c.id = r.cancha_id
          WHERE r.id = :id LIMIT 1'
    );
    $consulta->execute([':id' => $reservaId]);
    $reserva = $consulta->fetch();

    if (!$reserva) {
        return ['ok' => false, 'mensaje' => 'La reserva no existe.'];
    }
    if ($usuarioId !== null && (int) $reserva['usuario_id'] !== $usuarioId) {
        return ['ok' => false, 'mensaje' => 'No tienes permiso sobre esta reserva.'];
    }
    if (!in_array($reserva['estado'], ['pendiente', 'confirmada'], true)) {
        return ['ok' => false, 'mensaje' => 'Esta reserva ya no puede cancelarse (estado: ' . $reserva['estado'] . ').'];
    }

    $inicio = strtotime($reserva['fecha'] . ' ' . $reserva['hora_inicio']);
    if ($inicio - time() <= CANCELACION_MIN_HORAS * 3600) {
        return ['ok' => false, 'mensaje' => 'Solo se permite cancelar con más de ' . CANCELACION_MIN_HORAS . ' horas de anticipación.'];
    }

    $pdo->beginTransaction();
    try {
        $pdo->prepare('DELETE FROM reserva_bloques WHERE reserva_id = :id')
            ->execute([':id' => $reservaId]);
        $pdo->prepare(
            "UPDATE reservas
                SET estado = 'cancelada', cancelada_en = NOW(), motivo_cancelacion = :motivo, expira_en = NULL
              WHERE id = :id"
        )->execute([':motivo' => $motivo !== '' ? $motivo : 'Sin motivo indicado', ':id' => $reservaId]);
        $pdo->commit();
        return ['ok' => true, 'mensaje' => 'Reserva cancelada. El horario quedó libre nuevamente.'];
    } catch (Throwable $error) {
        $pdo->rollBack();
        throw $error;
    }
}

function confirmar_reserva(PDO $pdo, int $reservaId): array
{
    $consulta = $pdo->prepare('SELECT estado FROM reservas WHERE id = :id');
    $consulta->execute([':id' => $reservaId]);
    $estado = $consulta->fetchColumn();

    if (!$estado) {
        return ['ok' => false, 'mensaje' => 'La reserva no existe.'];
    }
    if ($estado !== 'pendiente') {
        return ['ok' => false, 'mensaje' => 'Solo se pueden validar reservas pendientes.'];
    }

    $pdo->prepare("UPDATE reservas SET estado = 'confirmada', expira_en = NULL WHERE id = :id")
        ->execute([':id' => $reservaId]);
    return ['ok' => true, 'mensaje' => 'Abono validado: la reserva quedó confirmada.'];
}

function registrar_pago_sitio(PDO $pdo, int $reservaId, string $metodo): array
{
    $metodos = ['efectivo', 'yappy', 'clave'];
    if (!in_array($metodo, $metodos, true)) {
        return ['ok' => false, 'mensaje' => 'Método de pago no válido.'];
    }

    $consulta = $pdo->prepare('SELECT estado FROM reservas WHERE id = :id');
    $consulta->execute([':id' => $reservaId]);
    $estado = $consulta->fetchColumn();

    if (!$estado) {
        return ['ok' => false, 'mensaje' => 'La reserva no existe.'];
    }
    if (!in_array($estado, ['confirmada', 'pendiente'], true)) {
        return ['ok' => false, 'mensaje' => 'La reserva no admite cobro en su estado actual.'];
    }

    $pdo->prepare(
        "UPDATE reservas
            SET estado = 'completada', saldo = 0.00, metodo_pago = :metodo, expira_en = NULL
          WHERE id = :id"
    )->execute([':metodo' => $metodo, ':id' => $reservaId]);

    return ['ok' => true, 'mensaje' => 'Cobro registrado y recibo emitido. Saldo liquidado.'];
}

/**
 * Horas apartadas de una reserva, en orden. Los turnos alternos quedan como
 * filas sueltas, por eso no alcanza con leer hora_inicio y hora_fin.
 */
function turnos_de_reserva(PDO $pdo, int $reservaId): array
{
    $consulta = $pdo->prepare(
        'SELECT hora_inicio FROM reserva_bloques WHERE reserva_id = :id ORDER BY hora_inicio'
    );
    $consulta->execute([':id' => $reservaId]);

    return array_map(
        static fn ($hora) => substr((string) $hora, 0, 5),
        $consulta->fetchAll(PDO::FETCH_COLUMN)
    );
}

/**
 * Reservas de un usuario con los datos de la cancha y sus turnos reales.
 */
function reservas_de_usuario(PDO $pdo, int $usuarioId, ?string $estado = null): array
{
    $sql = 'SELECT r.*, c.nombre AS cancha_nombre, c.sede, c.superficie, c.cubierta,
                   c.imagen, c.disciplina
              FROM reservas r INNER JOIN canchas c ON c.id = r.cancha_id
             WHERE r.usuario_id = :usuario';
    $parametros = [':usuario' => $usuarioId];

    if ($estado && in_array($estado, ['pendiente', 'confirmada', 'completada', 'cancelada', 'vencida'], true)) {
        $sql .= ' AND r.estado = :estado';
        $parametros[':estado'] = $estado;
    }

    $sql .= ' ORDER BY r.fecha DESC, r.hora_inicio DESC';
    $consulta = $pdo->prepare($sql);
    $consulta->execute($parametros);

    $reservas = $consulta->fetchAll();
    foreach ($reservas as $indice => $reserva) {
        $reservas[$indice]['turnos'] = turnos_de_reserva($pdo, (int) $reserva['id']);
    }

    return $reservas;
}
