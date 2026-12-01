<?php
/**
 * Página de inicio: buscador, disciplinas y las canchas con más reservas.
 */

require_once __DIR__ . '/config/helpers.php';

$pdo = conexion();
expirar_pendientes($pdo);

$destacadas = $pdo->query(
    'SELECT c.*,
            (SELECT COUNT(*) FROM reserva_bloques rb WHERE rb.cancha_id = c.id) AS total_reservas
       FROM canchas c
      WHERE c.activa = 1
      ORDER BY total_reservas DESC, c.id ASC
      LIMIT 4'
)->fetchAll();

$resumen = $pdo->query(
    "SELECT
        (SELECT COUNT(*) FROM canchas WHERE activa = 1) AS canchas,
        (SELECT COUNT(*) FROM reservas WHERE estado IN ('confirmada','completada')) AS confirmadas"
)->fetch();

$titulo = 'Birrias de One - Reserva de Canchas e Instalaciones Deportivas';
$activo = 'inicio';
require __DIR__ . '/includes/header.php';
?>

<main id="contenido">
  <!-- Presentación y buscador -->
  <section class="hero-inicio">
    <div class="contenedor hero-inicio-caja">
      <span class="hero-badge-tag">Complejo Multideportivo • 6 Disciplinas</span>
      <h1>Reserva tu cancha en línea con abono del 30%</h1>
      <p>
        Consulta la disponibilidad real del complejo, asegura tu turno transfiriendo el abono mínimo
        por Yappy (al <?= e(YAPPY_NUMERO) ?>) y liquida el 70% restante en recepción al presentarte a jugar.
      </p>

      <form action="catalogo.php" method="GET" class="hero-buscador-barra">
        <div class="hero-buscador-campo">
          <label for="buscar-deporte" class="hero-campo-etiqueta">Deporte</label>
          <select id="buscar-deporte" name="deporte[]" class="hero-campo-select">
            <option value="">Todas las disciplinas</option>
            <option value="Futbol">Fútbol</option>
            <option value="Basquetbol">Básquetbol</option>
            <option value="Tenis">Tenis</option>
            <option value="Padel">Pádel</option>
            <option value="Voleibol">Voleibol</option>
            <option value="Badminton">Bádminton</option>
          </select>
        </div>

        <div class="hero-buscador-campo">
          <label for="buscar-cubierta" class="hero-campo-etiqueta">Entorno</label>
          <select id="buscar-cubierta" name="cubierta[]" class="hero-campo-select">
            <option value="">Cualquier cubierta</option>
            <option value="Techada">Techada</option>
            <option value="Al aire libre">Al aire libre</option>
          </select>
        </div>

        <button type="submit" class="btn-primario hero-buscador-btn">
          <span>Buscar canchas</span>
        </button>
      </form>

      <div class="hero-datos">
        <span><strong><?= (int) $resumen['canchas'] ?></strong> instalaciones operativas</span>
        <span><strong><?= (int) $resumen['confirmadas'] ?></strong> reservas confirmadas</span>
        <span>Provincia de Panamá</span>
      </div>
    </div>
  </section>

  <!-- Disciplinas -->
  <section class="seccion-sombra-divisoria seccion-padding-alt">
    <div class="contenedor">
      <div class="seccion-header-flex">
        <div>
          <h2>Explora nuestras 6 disciplinas</h2>
          <p>Instalaciones certificadas con reglamentación técnica y calzado específico en Provincia de Panamá</p>
        </div>
        <a href="catalogo.php" class="enlace-verde">Ver catálogo completo &rarr;</a>
      </div>

      <div class="grid-deportes">
        <?php
        $disciplinas = [
            ['Futbol', 'Fútbol', '5, 7, 9 y Sala', 'iconofutbol.svg', 'icono-grad-futbol'],
            ['Basquetbol', 'Básquetbol', '3x3 y 5x5', 'iconobasquetbol.svg', 'icono-grad-basket'],
            ['Tenis', 'Tenis', 'Arcilla y Rápida', 'iconotenis.svg', 'icono-grad-tenis'],
            ['Padel', 'Pádel', 'Cristal y Césped', 'iconopadel.svg', 'icono-grad-padel'],
            ['Voleibol', 'Voleibol', 'Sala y Arena', 'iconovoleibol.svg', 'icono-grad-voleibol'],
            ['Badminton', 'Bádminton', 'Tabloncillo Indoor', 'iconobadminton.svg', 'icono-grad-badminton'],
        ];
        foreach ($disciplinas as [$clave, $nombre, $detalle, $icono, $gradiente]): ?>
          <a href="catalogo.php?deporte[]=<?= e($clave) ?>" class="deporte-card">
            <div class="deporte-icono-box <?= e($gradiente) ?>">
              <img src="img/iconos/<?= e($icono) ?>" alt="<?= e($nombre) ?>" width="48" height="48">
            </div>
            <h3><?= e($nombre) ?></h3>
            <p><?= e($detalle) ?></p>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- Cómo funciona -->
  <section class="seccion-sombra-divisoria seccion-padding-white">
    <div class="contenedor">
      <div class="seccion-header-center">
        <h2>Cómo funciona el proceso de reserva</h2>
        <p>Un sistema directo, transparente y sin cobros automáticos de tarjeta de crédito</p>
      </div>

      <div class="grid-pasos">
        <?php
        $pasos = [
            ['Elige tu Cancha', 'Filtra por disciplina, superficie y condición techada o al aire libre.'],
            ['Consulta Horarios', 'El calendario muestra la disponibilidad real guardada en MySQL al instante.'],
            ['Transfiere el 30%', 'Dispones de ' . RESERVA_TTL_MINUTOS . ' minutos para abonar por Yappy (' . YAPPY_NUMERO . ') y enviar el comprobante.'],
            ['Liquida en Caja (70%)', 'Al presentarte, pagas el saldo pendiente en recepción y disfrutas tu partido.'],
        ];
        foreach ($pasos as $indice => [$tituloPaso, $textoPaso]): ?>
          <div class="tarjeta-paso">
            <span class="tarjeta-paso-numero"><?= $indice + 1 ?></span>
            <h3><?= e($tituloPaso) ?></h3>
            <p><?= e($textoPaso) ?></p>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- Canchas destacadas -->
  <section class="seccion-fondo">
    <div class="contenedor">
      <div class="seccion-header-flex seccion-header-flex--fin">
        <div>
          <h2>Instalaciones destacadas</h2>
          <p>Selección de las canchas con más turnos registrados en el sistema</p>
        </div>
        <a href="catalogo.php" class="enlace-verde">Ver todas las canchas &rarr;</a>
      </div>

      <div class="grid-canchas">
        <?php foreach ($destacadas as $cancha): ?>
          <?= tarjeta_cancha($cancha) ?>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
