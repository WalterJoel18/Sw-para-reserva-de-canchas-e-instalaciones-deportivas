<?php
/**
 * Reglamento del complejo, calzado por superficie y preguntas frecuentes.
 * El contenido es fijo; PHP solo pone la cabecera y el pie.
 */

require_once __DIR__ . '/config/helpers.php';

$titulo = 'Normas de Cancha, Calzado y Convivencia - Birrias de One';
$activo = 'normas';
require __DIR__ . '/includes/header.php';
?>

<main id="contenido" class="page-main">
    <div class="contenedor container-max-md">
      
      <!-- Migas de pan -->
      <nav aria-label="Migas de pan" class="migas">
        <a href="index.php">Inicio</a>
        <span>/</span>
        <span aria-current="page">Normas, Calzado y Convivencia</span>
      </nav>

      <div style="margin-bottom: 32px;">
        <h1>Reglamento Oficial y Guía de Calzado</h1>
        <p style="font-size: 1.05rem; margin-top: 6px;">
          Para garantizar la durabilidad de las instalaciones del complejo deportivo y prevenir lesiones articulares, el calzado reglamentario es estrictamente obligatorio para ingresar al terreno de juego.
        </p>
      </div>

      <!-- Calzado permitido y prohibido en cada superficie -->
      <section style="margin-bottom: 48px;">
        <h2 style="font-size: 1.35rem; margin-bottom: 18px; color: var(--color-primario);">Especificaciones de Calzado por Superficie</h2>
        
        <div class="calzado-grid">
          
          <!-- Césped sintético -->
          <article class="tarjeta-norma">
            <div class="tarjeta-norma-icono">
              <img src="img/iconos/iconocesped.svg" alt="Cesped Sintetico" width="28" height="28">
            </div>
            <h3 style="font-size:1.15rem; color:var(--color-primario); margin-bottom:4px;">Césped Sintético</h3>
            <p style="font-size:0.85rem; color:var(--color-texto-muted); margin-bottom:12px;">Fútbol 5, 7, 9 y Pádel</p>
            <div style="font-size:0.88rem; line-height: 1.5; color:var(--color-texto-suave);">
              <div style="margin-bottom: 6px;">
                <strong style="color: var(--color-verde);">Permitido:</strong> Zapatillas multitaco (suela tipo turf TF) o suela omni con microtacos de goma blanda.
              </div>
              <div>
                <strong style="color: var(--color-rojo);">Prohibido:</strong> Tacos largos de aluminio (SG), tacos moldeados duros (FG agresivos) o suelas lisas resbaladizas.
              </div>
            </div>
          </article>

          <!-- Tabloncillo / madera -->
          <article class="tarjeta-norma">
            <div class="tarjeta-norma-icono">
              <img src="img/iconos/iconomadera.svg" alt="Tabloncillo" width="28" height="28">
            </div>
            <h3 style="font-size:1.15rem; color:var(--color-primario); margin-bottom:4px;">Tabloncillo / Madera</h3>
            <p style="font-size:0.85rem; color:var(--color-texto-muted); margin-bottom:12px;">Futsal, Básquetbol, Voleibol y Bádminton</p>
            <div style="font-size:0.88rem; line-height: 1.5; color:var(--color-texto-suave);">
              <div style="margin-bottom: 6px;">
                <strong style="color: var(--color-verde);">Permitido:</strong> Zapatillas de duela con suela de goma limpia non-marking (que no deja marcas oscuras en la madera).
              </div>
              <div>
                <strong style="color: var(--color-rojo);">Prohibido:</strong> Calzado sucio con lodo o arena de la calle, tacos o suelas con marcas negras abrasivas.
              </div>
            </div>
          </article>

          <!-- Arcilla / tierra batida -->
          <article class="tarjeta-norma">
            <div class="tarjeta-norma-icono">
              <img src="img/iconos/iconotierrabatida.svg" alt="Tierra Batida" width="28" height="28">
            </div>
            <h3 style="font-size:1.15rem; color:var(--color-primario); margin-bottom:4px;">Arcilla / Tierra Batida</h3>
            <p style="font-size:0.85rem; color:var(--color-texto-muted); margin-bottom:12px;">Tenis Tradicional</p>
            <div style="font-size:0.88rem; line-height: 1.5; color:var(--color-texto-suave);">
              <div style="margin-bottom: 6px;">
                <strong style="color: var(--color-verde);">Permitido:</strong> Calzado especializado con patrón de suela espiga completa (herringbone / clay court) para deslizamiento controlado.
              </div>
              <div>
                <strong style="color: var(--color-rojo);">Prohibido:</strong> Zapatillas de correr tipo running con surcos transversales agresivos que rompan la arcilla compacta.
              </div>
            </div>
          </article>

          <!-- Arena de cuarzo -->
          <article class="tarjeta-norma">
            <div class="tarjeta-norma-icono">
              <img src="img/iconos/iconoarena.svg" alt="Arena de Cuarzo" width="28" height="28">
            </div>
            <h3 style="font-size:1.15rem; color:var(--color-primario); margin-bottom:4px;">Arena de Cuarzo</h3>
            <p style="font-size:0.85rem; color:var(--color-texto-muted); margin-bottom:12px;">Voleibol de Playa</p>
            <div style="font-size:0.88rem; line-height: 1.5; color:var(--color-texto-suave);">
              <div style="margin-bottom: 6px;">
                <strong style="color: var(--color-verde);">Permitido:</strong> Pies descalzos, vendajes de sujeción deportiva o calcetines térmicos elásticos especiales para arena.
              </div>
              <div>
                <strong style="color: var(--color-rojo);">Prohibido:</strong> Todo tipo de zapatillas rígidas o calzado cerrado que contamine la arena fina con tierra externa.
              </div>
            </div>
          </article>

        </div>
      </section>

      <!-- Prohibiciones y convivencia -->
      <section style="background:#fff; border:1px solid var(--color-borde); border-radius:20px; padding:32px; box-shadow:var(--sombra-tarjeta); margin-bottom:44px;">
        <div style="display: flex; align-items: center; gap: 14px; margin-bottom: 22px;">
          <div style="width: 44px; height: 44px; border-radius: 12px; background: rgba(198, 40, 40, 0.1); color: var(--color-rojo); display: flex; align-items: center; justify-content: center;">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <circle cx="12" cy="12" r="10"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/>
            </svg>
          </div>
          <div>
            <h2 style="font-size: 1.35rem; color: var(--color-primario); margin:0 0 4px 0;">Normas de Convivencia y Prohibiciones del Complejo</h2>
            <p style="font-size: 0.88rem; color: var(--color-texto-muted); margin:0;">Reglamento institucional de estricto cumplimiento para todos los usuarios y acompañantes</p>
          </div>
        </div>

        <div class="prohibiciones-grid">
          
          <div class="prohibicion-card">
            <img src="img/iconos/icononobocinas.svg" alt="Prohibido bocinas">
            <div>
              <strong class="prohibicion-titulo">Prohibido el ingreso de bocinas y altavoces:</strong>
              <span class="prohibicion-desc">Queda estrictamente prohibido introducir bocinas portátiles, parlantes bluetooth o equipos de sonido con volumen alto que perturben a los jugadores de canchas aledañas.</span>
            </div>
          </div>

          <div class="prohibicion-card">
            <img src="img/iconos/icononocomida.svg" alt="Prohibida comida">
            <div>
              <strong class="prohibicion-titulo">Prohibida comida externa y coolers:</strong>
              <span class="prohibicion-desc">No se permite el ingreso de alimentos externos preparados, snacks grasosos o coolers al área de juego. Solo se autoriza hidratación personal (agua o isotónicos).</span>
            </div>
          </div>

          <div class="prohibicion-card">
            <img src="img/iconos/icononovidrio.svg" alt="Prohibido vidrio">
            <div>
              <strong class="prohibicion-titulo">Prohibidas botellas y recipientes de vidrio:</strong>
              <span class="prohibicion-desc">Por motivos de seguridad física y prevención de cortes graves, todo envase debe ser de plástico reutilizable o aluminio deportivo termoaislante.</span>
            </div>
          </div>

          <div class="prohibicion-card">
            <img src="img/iconos/icononoalcohol.svg" alt="Cero alcohol">
            <div>
              <strong class="prohibicion-titulo">Cero alcohol y sustancias ilícitas:</strong>
              <span class="prohibicion-desc">El campus universitario mantiene política de tolerancia cero respecto al consumo de alcohol, estupefacientes o sustancias psicotrópicas.</span>
            </div>
          </div>

          <div class="prohibicion-card">
            <img src="img/iconos/icononofumar.svg" alt="Prohibido fumar">
            <div>
              <strong class="prohibicion-titulo">Prohibido fumar y vapear:</strong>
              <span class="prohibicion-desc">Todas las instalaciones deportivas, gradas, techados y vestidores son áreas 100% libres de humo y vaporizadores electrónicos.</span>
            </div>
          </div>

          <div class="prohibicion-card">
            <img src="img/iconos/icononomascotas.svg" alt="Mascotas restringidas">
            <div>
              <strong class="prohibicion-titulo">Mascotas restringidas:</strong>
              <span class="prohibicion-desc">No se permite el ingreso de mascotas al césped sintético, tabloncillo de madera ni canchas techadas (única excepción: perros guía y asistencia acreditada).</span>
            </div>
          </div>

        </div>
      </section>

      <!-- Preguntas frecuentes -->
      <section style="background:#fff; border:1px solid var(--color-borde); border-radius:20px; padding:32px; box-shadow:var(--sombra-tarjeta);">
        <h2 style="font-size:1.35rem; margin-bottom:20px; color:var(--color-primario);">Preguntas Frecuentes sobre el Servicio</h2>

        <div class="faq-lista">
          
          <details class="faq-item">
            <summary class="faq-summary">
              ¿Por qué es obligatorio el abono del 30%?
            </summary>
            <p class="faq-desc">
              El abono mínimo del 30% funciona como una garantía económica de asistencia. Al transferirlo mediante Yappy (al número 6351-6012, @birriasdeone) y remitir el comprobante, el administrador asegura tu horario y evita que otros usuarios aparten la misma cancha. El 70% restante se liquida tranquilamente en recepción al presentarte a jugar.
            </p>
          </details>

          <details class="faq-item">
            <summary class="faq-summary">
              ¿Hasta qué momento puedo cancelar una reserva?
            </summary>
            <p class="faq-desc">
              La política oficial de la plataforma establece que la cancelación es admisible <strong>únicamente si faltan más de 2 horas</strong> para el inicio del turno. A las 2 horas exactas o menos, el sistema bloquea automáticamente la opción de cancelación para evitar turnos desaprovechados en el complejo.
            </p>
          </details>

          <details class="faq-item">
            <summary class="faq-summary">
              ¿Qué ocurre si expira el temporizador de 45 minutos (TTL)?
            </summary>
            <p class="faq-desc">
              Toda reserva web nace en estado <strong>Pendiente</strong> y tiene 45 minutos para confirmarse con el comprobante de abono. Si el plazo vence sin validación, la reserva pasa a <strong>Expirada</strong> y el horario vuelve a quedar libre en el calendario.
            </p>
          </details>

          <details class="faq-item">
            <summary class="faq-summary">
              ¿Cómo funcionan las canchas de Fútbol 5, 7 y 9?
            </summary>
            <p class="faq-desc">
              Nuestras instalaciones cuentan con canchas de césped sintético modulares. Los trabajadores del complejo se encargan de unir sectores y acondicionar las redes divisorias retráctiles según la modalidad que hayas reservado (5, 7 o 9 jugadores por equipo).
            </p>
          </details>

        </div>
      </section>

    </div>
  </main>

<?php require __DIR__ . '/includes/footer.php'; ?>
