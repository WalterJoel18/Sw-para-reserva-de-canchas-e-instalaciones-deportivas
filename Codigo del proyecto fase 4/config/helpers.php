<?php
/**
 * Lo que comparten todas las páginas: sesión, escape de salida, CSRF,
 * permisos, formato de fechas y dinero, y las tarjetas del catálogo.
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/reservas_modelo.php';

date_default_timezone_set(ZONA_HORARIA);

// Cualquier fallo que se escape se anota en el log y el visitante ve un aviso
// entendible en lugar de un error de PHP a medio dibujar.
set_exception_handler(static function (Throwable $error): void {
    error_log('[Birrias de One] ' . $error->getMessage()
        . ' en ' . $error->getFile() . ':' . $error->getLine());
    pagina_error(
        500,
        'Algo salió mal',
        'No pudimos completar la operación. Inténtalo de nuevo en un momento; si el problema sigue, avisa en recepción.'
    );
});

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Salida segura

function e(mixed $valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

function dinero(float|int|string $monto): string
{
    return '$' . number_format((float) $monto, 2, '.', ',');
}

// Redirección

function redirigir(string $destino): never
{
    header('Location: ' . $destino);
    exit;
}

function volver(): string
{
    $referencia = $_SERVER['HTTP_REFERER'] ?? 'index.php';
    // Solo se permiten destinos internos.
    if (!preg_match('#^https?://#i', $referencia)) {
        return $referencia;
    }
    $partes = parse_url($referencia);
    if (($partes['host'] ?? '') === ($_SERVER['HTTP_HOST'] ?? '')) {
        return ($partes['path'] ?? 'index.php')
            . (isset($partes['query']) ? '?' . $partes['query'] : '');
    }
    return 'index.php';
}

// Mensajes flash

function flash(string $tipo, string $texto): void
{
    $_SESSION['flash'][] = ['tipo' => $tipo, 'texto' => $texto];
}

function tomar_flashes(): array
{
    $mensajes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $mensajes;
}

// CSRF

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_campo(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valido(?string $token): bool
{
    return is_string($token)
        && !empty($_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], $token);
}

/**
 * Página de error con el mismo aire del sitio. Se usa cuando ya no se puede
 * seguir (formulario vencido o un fallo inesperado) y todavía no se dibujó nada.
 */
function pagina_error(int $codigo, string $titulo, string $mensaje, string $enlace = 'index.php', string $textoEnlace = 'Volver al inicio'): never
{
    if (!headers_sent()) {
        http_response_code($codigo);
        header('Content-Type: text/html; charset=utf-8');
    }

    echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1.0">'
        . '<title>' . e($titulo) . ' - ' . APP_NOMBRE . '</title>'
        . '<style>body{font-family:system-ui,-apple-system,"Segoe UI",sans-serif;background:#f4f7f5;'
        . 'display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:24px}'
        . '.caja{background:#fff;border:1px solid #e2e8f0;border-radius:18px;padding:32px;max-width:560px;'
        . 'box-shadow:0 12px 30px -18px rgba(15,45,30,.35);text-align:center}'
        . 'h1{color:#14532d;font-size:1.3rem;margin:0 0 10px}'
        . 'p{color:#475569;line-height:1.6;font-size:.94rem;margin:0 0 22px}'
        . 'a{display:inline-block;background:#15803d;color:#fff;text-decoration:none;font-weight:600;'
        . 'padding:11px 24px;border-radius:10px;font-size:.9rem}'
        . 'a:hover{background:#166534}</style></head><body><div class="caja">'
        . '<h1>' . e($titulo) . '</h1>'
        . '<p>' . e($mensaje) . '</p>'
        . '<a href="' . e($enlace) . '">' . e($textoEnlace) . '</a>'
        . '</div></body></html>';
    exit;
}

function exigir_csrf(): void
{
    if (!csrf_valido($_POST['csrf'] ?? null)) {
        // 403 y no 419: Apache no reconoce el 419 y lo convierte en un 500.
        pagina_error(
            403,
            'El formulario caducó',
            'Por seguridad la página dejó de aceptar el envío. Regresa, recarga la página e inténtalo otra vez.'
        );
    }
}

// Sesión y permisos

function usuario_actual(): ?array
{
    static $cache = false;

    if ($cache !== false) {
        return $cache;
    }

    $id = $_SESSION['usuario_id'] ?? null;
    if (!$id) {
        return $cache = null;
    }

    $consulta = conexion()->prepare(
        'SELECT id, nombre, correo, telefono, rol, activo, creado_en
           FROM usuarios WHERE id = :id AND activo = 1 LIMIT 1'
    );
    $consulta->execute([':id' => $id]);
    $usuario = $consulta->fetch();

    if (!$usuario) {
        unset($_SESSION['usuario_id']);
        return $cache = null;
    }

    return $cache = $usuario;
}

function es_admin(): bool
{
    return (usuario_actual()['rol'] ?? '') === 'admin';
}

function iniciar_sesion_usuario(array $usuario): void
{
    session_regenerate_id(true);
    $_SESSION['usuario_id'] = (int) $usuario['id'];
    unset($_SESSION['csrf']);
}

function cerrar_sesion_usuario(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $parametros = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $parametros['path'], $parametros['domain'], (bool) $parametros['secure'], (bool) $parametros['httponly']);
    }
    session_destroy();
}

function requiere_login(?string $destino = null): void
{
    if (usuario_actual() === null) {
        $destino = $destino ?? $_SERVER['REQUEST_URI'] ?? 'index.php';
        flash('aviso', 'Inicia sesión para continuar con la reserva.');
        redirigir('login.php?destino=' . urlencode($destino));
    }
}

function requiere_admin(): void
{
    requiere_login();
    if (!es_admin()) {
        flash('error', 'Esa sección está reservada a los administradores del complejo.');
        redirigir('reservas.php');
    }
}

// Fechas y horas

function fecha_valida(string $fecha): bool
{
    $objeto = DateTime::createFromFormat('Y-m-d', $fecha);
    return $objeto !== false && $objeto->format('Y-m-d') === $fecha;
}

function fecha_larga(string $fecha): string
{
    $dias  = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
    $meses = ['', 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio',
              'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    $marca = strtotime($fecha);
    return $dias[(int) date('w', $marca)] . ' ' . date('j', $marca) . ' de '
        . $meses[(int) date('n', $marca)] . ' de ' . date('Y', $marca);
}

function nombre_dia_corto(string $fecha): string
{
    $dias  = ['DOM', 'LUN', 'MAR', 'MIÉ', 'JUE', 'VIE', 'SÁB'];
    $meses = ['', 'ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
    $marca = strtotime($fecha);
    return $dias[(int) date('w', $marca)] . ' ' . (int) date('j', $marca) . ' ' . $meses[(int) date('n', $marca)];
}

function horas_del_dia(): array
{
    $horas = [];
    for ($hora = HORA_APERTURA; $hora < HORA_CIERRE; $hora++) {
        $horas[] = str_pad((string) $hora, 2, '0', STR_PAD_LEFT) . ':00';
    }
    return $horas;
}

function sumar_horas(string $horaInicio, int $cantidad): string
{
    return date('H:i', strtotime($horaInicio) + ($cantidad * 3600));
}

function rango_horario(string $inicio, string $fin): string
{
    return substr($inicio, 0, 5) . ' - ' . substr($fin, 0, 5);
}

/**
 * Un turno ya empezó cuando su hora de inicio es anterior o igual a la actual.
 * Así no se ofrecen horas que ya pasaron cuando la fecha es hoy.
 */
function turno_ya_paso(string $fecha, string $hora): bool
{
    $inicio = strtotime($fecha . ' ' . $hora);
    return $inicio !== false && $inicio <= time();
}

/**
 * Un turno en línea se cierra con la misma anticipación que una cancelación.
 * Si al cliente no le queda tiempo ni para abonar ni para liberar la hora,
 * mejor no ofrecérsela.
 */
function turno_en_linea_cerrado(string $fecha, string $hora): bool
{
    if (turno_ya_paso($fecha, $hora)) {
        return true;
    }
    $inicio = strtotime($fecha . ' ' . $hora);
    return $inicio !== false && $inicio - time() <= CANCELACION_MIN_HORAS * 3600;
}

/**
 * Junta las horas de una reserva en rangos legibles. Por ejemplo, 06:00, 07:00
 * y 09:00 se muestran como "06:00 - 08:00, 09:00 - 10:00". Hace falta porque
 * una reserva puede tener turnos alternos, no solo un bloque seguido.
 */
function texto_turnos(array $horas): string
{
    $horas = array_values(array_unique(array_map(
        static fn ($hora) => substr(trim((string) $hora), 0, 5),
        $horas
    )));
    sort($horas);

    $bloques = [];
    $inicio  = null;
    $ultima  = null;

    foreach ($horas as $hora) {
        if ($inicio === null) {
            $inicio = $ultima = $hora;
            continue;
        }
        if (strtotime($hora) === strtotime($ultima) + 3600) {
            $ultima = $hora;
            continue;
        }
        $bloques[] = rango_horario($inicio, sumar_horas($ultima, 1));
        $inicio = $ultima = $hora;
    }

    if ($inicio !== null) {
        $bloques[] = rango_horario($inicio, sumar_horas($ultima, 1));
    }

    return implode(', ', $bloques);
}

// Catálogo

function etiqueta_disciplina(?string $disciplina): string
{
    return [
        'Futbol'     => 'Fútbol',
        'Basquetbol' => 'Básquetbol',
        'Tenis'      => 'Tenis',
        'Padel'      => 'Pádel',
        'Voleibol'   => 'Voleibol',
        'Badminton'  => 'Bádminton',
    ][$disciplina] ?? (string) $disciplina;
}

function listar_canchas(string $orden = 'defecto', array $filtros = []): array
{
    // Las pausadas no salen en el catálogo, aunque el filtro de deporte las incluya.
    $condiciones = ['c.activa = 1'];
    $parametros  = [];

    if (!empty($filtros['deporte'])) {
        $marcas = [];
        foreach ($filtros['deporte'] as $i => $valor) {
            $marcas[] = ':deporte' . $i;
            $parametros[':deporte' . $i] = $valor;
        }
        $condiciones[] = 'c.disciplina IN (' . implode(',', $marcas) . ')';
    }

    if (!empty($filtros['cubierta'])) {
        $marcas = [];
        foreach ($filtros['cubierta'] as $i => $valor) {
            $marcas[] = ':cubierta' . $i;
            $parametros[':cubierta' . $i] = $valor;
        }
        $condiciones[] = 'c.cubierta IN (' . implode(',', $marcas) . ')';
    }

    if (!empty($filtros['superficie'])) {
        $marcas = [];
        foreach ($filtros['superficie'] as $i => $valor) {
            $marcas[] = ':superficie' . $i;
            $parametros[':superficie' . $i] = $valor;
        }
        $condiciones[] = 'c.superficie IN (' . implode(',', $marcas) . ')';
    }

    $ordenes = [
        'precio-asc'  => 'c.precio_hora ASC, c.nombre ASC',
        'precio-desc' => 'c.precio_hora DESC, c.nombre ASC',
        'nombre'      => 'c.nombre ASC',
        'defecto'     => 'c.id ASC',
    ];
    $sqlOrden = $ordenes[$orden] ?? $ordenes['defecto'];

    $sql = 'SELECT c.* FROM canchas c';
    if ($condiciones) {
        $sql .= ' WHERE ' . implode(' AND ', $condiciones);
    }
    $sql .= ' ORDER BY ' . $sqlOrden;

    $consulta = conexion()->prepare($sql);
    $consulta->execute($parametros);
    return $consulta->fetchAll();
}

function buscar_cancha(int $id): ?array
{
    $consulta = conexion()->prepare('SELECT * FROM canchas WHERE id = :id LIMIT 1');
    $consulta->execute([':id' => $id]);
    $cancha = $consulta->fetch();
    return $cancha ?: null;
}

function imagen_cancha(?string $archivo): string
{
    $archivo = basename((string) $archivo);
    $ruta    = __DIR__ . '/../img/' . $archivo;
    return is_file($ruta) ? 'img/' . $archivo : 'img/canchafutboltecho.jpg';
}

function tarjeta_cancha(array $cancha): string
{
    $abono  = (float) $cancha['precio_hora'] * ABONO_PORCENTAJE;
    $desc   = mb_strimwidth((string) $cancha['descripcion'], 0, 92, '...', 'UTF-8');
    $modular = $cancha['modalidad']
        ? '<span class="tarjeta-badge-modular">' . e($cancha['modalidad']) . '</span>'
        : '';

    return '<article class="tarjeta-cancha">'
        . '<div class="tarjeta-imagen-wrapper">'
        . '<img src="' . e(imagen_cancha($cancha['imagen'])) . '" alt="' . e($cancha['nombre']) . '" class="tarjeta-imagen">'
        . '<span class="tarjeta-badge">' . e(etiqueta_disciplina($cancha['disciplina'])) . '</span>'
        . $modular
        . '</div>'
        . '<div class="tarjeta-cuerpo">'
        . '<h3>' . e($cancha['nombre']) . '</h3>'
        . '<div class="tarjeta-specs"><span>' . e($cancha['sede']) . '</span>'
        . '<span>' . e($cancha['superficie']) . '</span>'
        . '<span>' . e($cancha['cubierta']) . '</span></div>'
        . '<p class="tarjeta-desc">' . e($desc) . '</p>'
        . '<div class="tarjeta-precio-box"><div>'
        . '<div class="precio-monto tabular">' . dinero($cancha['precio_hora']) . '<small>/hora</small></div>'
        . '<div class="precio-abono-aviso">Abono 30%: ' . dinero($abono) . '</div>'
        . '</div>'
        . '<a href="detalle.php?id=' . (int) $cancha['id'] . '" class="btn-primario btn-cancha">Ver turnos</a>'
        . '</div></div></article>';
}

// Estados

function texto_estado(string $estado): string
{
    return [
        'pendiente'  => 'Pendiente (por confirmar)',
        'confirmada' => 'Confirmada',
        'completada' => 'Completada',
        'cancelada'  => 'Cancelada',
        'vencida'    => 'Expirada',
        'libre'      => 'Libre',
        'ocupado'    => 'Ocupado',
        'mantenimiento' => 'Mantenimiento',
    ][$estado] ?? ucfirst($estado);
}

function clase_estado(string $estado): string
{
    return match ($estado) {
        'pendiente'  => 'badge-pendiente',
        'confirmada' => 'badge-confirmada',
        'completada' => 'badge-completada',
        'cancelada'  => 'badge-cancelada',
        'vencida'    => 'badge-vencida',
        default      => 'badge-pendiente',
    };
}
