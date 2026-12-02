<?php
/**
 * Abre la conexión PDO del sitio una sola vez por petición. Todas las consultas
 * pasan por sentencias preparadas.
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';

function conexion(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        DB_HOST,
        DB_PUERTO,
        DB_NOMBRE,
        DB_CHARSET
    );

    try {
        $pdo = new PDO($dsn, DB_USUARIO, DB_CLAVE, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $excepcion) {
        http_response_code(500);
        $detalle = htmlspecialchars($excepcion->getMessage(), ENT_QUOTES, 'UTF-8');
        echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8">'
            . '<title>Sin conexión a la base de datos</title>'
            . '<style>body{font-family:system-ui,sans-serif;background:#f1f5f9;display:flex;'
            . 'align-items:center;justify-content:center;min-height:100vh;margin:0;padding:24px}'
            . '.caja{background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:32px;'
            . 'max-width:640px;box-shadow:0 10px 30px -12px rgba(0,0,0,.2)}'
            . 'h1{color:#1e293b;font-size:1.3rem;margin:0 0 12px}'
            . 'code{background:#f1f5f9;padding:2px 6px;border-radius:6px;font-size:.85rem}'
            . 'p{color:#475569;line-height:1.6;font-size:.92rem}</style></head><body><div class="caja">'
            . '<h1>No fue posible conectar con MySQL</h1>'
            . '<p>Verifica que el servicio MySQL esté iniciado en XAMPP y que la base de datos '
            . '<code>' . DB_NOMBRE . '</code> exista. Luego importa el archivo '
            . '<code>sql/birrias_hosting.sql</code> desde phpMyAdmin.</p>'
            . '<p><strong>Detalle técnico:</strong> ' . $detalle . '</p>'
            . '</div></body></html>';
        exit;
    }

    // MySQL tiene que manejar la misma hora que PHP. Si no, NOW() y las fechas
    // de expiración o cancelación se comparan contra husos distintos.
    $pdo->exec("SET time_zone = '" . DB_ZONA_OFFSET . "'");
    $pdo->exec("SET NAMES 'utf8mb4'");

    return $pdo;
}
