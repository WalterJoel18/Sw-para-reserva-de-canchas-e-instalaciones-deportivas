<?php
/**
 * Catálogo con filtros por disciplina, cubierta y superficie. Los filtros y el
 * orden se resuelven en la consulta SQL.
 */

require_once __DIR__ . '/config/helpers.php';

$pdo = conexion();
expirar_pendientes($pdo);

$deportesValidos = ['Futbol', 'Basquetbol', 'Tenis', 'Padel', 'Voleibol', 'Badminton'];
$cubiertasValidas = ['Techada', 'Al aire libre'];
$superficiesValidas = ['Césped sintético', 'Tabloncillo', 'Concreto pulido', 'Arcilla', 'Arena', 'Cemento sintético'];

$limpiar = static function (mixed $valor, array $permitidos): array {
    if (!is_array($valor)) {
        return [];
    }
    return array_values(array_intersect(array_map('strval', $valor), $permitidos));
};

$filtros = [
    'deporte'    => $limpiar($_GET['deporte'] ?? [], $deportesValidos),
    'cubierta'   => $limpiar($_GET['cubierta'] ?? [], $cubiertasValidas),
    'superficie' => $limpiar($_GET['superficie'] ?? [], $superficiesValidas),
];

$ordenesValidos = ['defecto', 'precio-asc', 'precio-desc', 'nombre'];
$orden = in_array($_GET['orden'] ?? '', $ordenesValidos, true) ? $_GET['orden'] : 'defecto';

$canchas = listar_canchas($orden, $filtros);
$totalCatalogo = (int) $pdo->query('SELECT COUNT(*) FROM canchas WHERE activa = 1')->fetchColumn();
$hayFiltros = $filtros['deporte'] || $filtros['cubierta'] || $filtros['superficie'];

$baseConsulta = $_GET;
unset($baseConsulta['orden']);
$enlaceOrden = static function (string $valor, string $texto, string $ordenActual, array $base): string {
    $parametros = $base;
    $parametros['orden'] = $valor;
    $clase = $valor === $ordenActual ? ' btn-filtro-activo' : '';
    return '<a class="btn-acceso' . $clase . '" href="catalogo.php?' . e(http_build_query($parametros)) . '">' . e($texto) . '</a>';
};

$titulo = 'Explorar Canchas - Birrias de One';
$activo = 'catalogo';
require __DIR__ . '/includes/header.php';
?>

<main id="contenido" class="page-main">
  <div class="contenedor">

    <nav aria-label="Migas de pan" class="migas">
      <a href="index.php">Inicio</a>
      <span>/</span>
      <span aria-current="page">Explorar Canchas</span>
    </nav>

    <div class="flex-between" style="margin-bottom:24px;">
      <div>
        <h1>Catálogo de Instalaciones</h1>
        <p class="texto-suave" style="font-size:0.95rem; margin-top:4px;">
          <?= count($canchas) ?> de <?= $totalCatalogo ?> instalaciones disponibles en Provincia de Panamá
        </p>
      </div>
    </div>

    <div class="catalogo-layout">
      <!-- Filtros -->
      <aside class="sidebar-filtros">
        <div class="flex-between" style="margin-bottom:18px;">
          <h2 class="filtro-titulo-panel">Filtros de búsqueda</h2>
          <a href="catalogo.php" class="btn-limpiar-filtros" title="Quitar todos los filtros">
            <svg viewBox="0 0 24 24"><path d="M17.65 6.35C16.2 4.9 14.21 4 12 4c-4.42 0-7.99 3.58-7.99 8s3.57 8 7.99 8c3.73 0 6.84-2.55 7.73-6h-2.08c-.82 2.33-3.04 4-5.65 4-3.31 0-6-2.69-6-6s2.69-6 6-6c1.66 0 3.14.69 4.22 1.78L13 11h7V4l-2.35 2.35z"/></svg>
            <span>Limpiar</span>
          </a>
        </div>

        <form action="catalogo.php" method="GET">
          <div style="margin-bottom:20px;">
            <h3 class="filtro-titulo">Disciplina</h3>
            <div class="filtro-opciones">
              <?php foreach ($deportesValidos as $deporte): ?>
                <label class="filtro-label">
                  <input type="checkbox" name="deporte[]" value="<?= e($deporte) ?>"
                    <?= in_array($deporte, $filtros['deporte'], true) ? 'checked' : '' ?>>
                  <?= e(etiqueta_disciplina($deporte)) ?>
                </label>
              <?php endforeach; ?>
            </div>
          </div>

          <div style="margin-bottom:20px; border-top:1px solid var(--color-borde); padding-top:16px;">
            <h3 class="filtro-titulo">Cubierta</h3>
            <div class="filtro-opciones">
              <?php foreach ($cubiertasValidas as $cubierta): ?>
                <label class="filtro-label">
                  <input type="checkbox" name="cubierta[]" value="<?= e($cubierta) ?>"
                    <?= in_array($cubierta, $filtros['cubierta'], true) ? 'checked' : '' ?>>
                  <?= e($cubierta) ?>
                </label>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="filtro-seccion">
            <h3 class="filtro-titulo">Tipo de Superficie</h3>
            <div class="filtro-opciones">
              <?php foreach ($superficiesValidas as $superficie): ?>
                <label class="filtro-label">
                  <input type="checkbox" name="superficie[]" value="<?= e($superficie) ?>"
                    <?= in_array($superficie, $filtros['superficie'], true) ? 'checked' : '' ?>>
                  <?= e($superficie) ?>
                </label>
              <?php endforeach; ?>
            </div>
          </div>

          <input type="hidden" name="orden" value="<?= e($orden) ?>">
          <button type="submit" class="btn-primario btn-aplicar-filtros">Aplicar filtros</button>
          <?php if ($hayFiltros): ?>
            <a href="catalogo.php" class="btn-acceso btn-quitar-filtros">Quitar filtros</a>
          <?php endif; ?>
        </form>
      </aside>

      <!-- Resultados -->
      <section>
        <div class="barra-orden">
          <span class="barra-orden-etiqueta">Ordenar por:</span>
          <?= $enlaceOrden('defecto', 'Predeterminado', $orden, $baseConsulta) ?>
          <?= $enlaceOrden('precio-asc', 'Menor tarifa', $orden, $baseConsulta) ?>
          <?= $enlaceOrden('precio-desc', 'Mayor tarifa', $orden, $baseConsulta) ?>
          <?= $enlaceOrden('nombre', 'A - Z', $orden, $baseConsulta) ?>
        </div>

        <?php if (!$canchas): ?>
          <div class="estado-vacio">
            <p style="font-weight:700; color:var(--color-primario); margin-bottom:6px;">Sin resultados para esa combinación de filtros</p>
            <p>Prueba con menos criterios o <a href="catalogo.php">limpia la búsqueda</a>.</p>
          </div>
        <?php else: ?>
          <div class="grid-catalogo">
            <?php foreach ($canchas as $cancha): ?>
              <?= tarjeta_cancha($cancha) ?>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>
    </div>
  </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
