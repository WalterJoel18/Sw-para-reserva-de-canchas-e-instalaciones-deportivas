  <!-- Pie de página -->
  <footer class="footer-principal">
    <div class="contenedor">
      <div class="footer-grid">
        <div class="footer-col">
          <div class="footer-logo-header">
            <span class="logo-icono">
              <img src="img/iconos/iconologomarca.svg" alt="Birrias de One" width="22" height="22">
            </span>
            <h3 class="footer-logo-texto">Birrias de One</h3>
          </div>
          <p>Sistema web centralizado para reserva y control de canchas e instalaciones deportivas de la Universidad Tecnológica de Panamá.</p>

          <ul class="social-icons-lista" style="margin-top: 16px;">
            <li class="social-item">
              <span class="social-tooltip">WhatsApp Comprobantes</span>
              <a href="https://wa.me/<?= e(WHATSAPP_NUMERO) ?>" target="_blank" rel="noopener" aria-label="Enviar comprobante por WhatsApp al 63516012">
                <img src="img/iconos/iconowhatsapp.svg" alt="WhatsApp">
              </a>
            </li>
            <li class="social-item">
              <span class="social-tooltip">Instagram Oficial</span>
              <a href="#" aria-label="Instagram">
                <img src="img/iconos/iconoinstagram.svg" alt="Instagram">
              </a>
            </li>
            <li class="social-item">
              <span class="social-tooltip">Facebook Oficial</span>
              <a href="#" aria-label="Facebook">
                <img src="img/iconos/iconofacebook.svg" alt="Facebook">
              </a>
            </li>
          </ul>
        </div>

        <div class="footer-col">
          <h4>Navegación</h4>
          <ul>
            <li><a href="index.php">Inicio</a></li>
            <li><a href="catalogo.php">Catálogo Completo</a></li>
            <li><a href="normas.php">Normas de Cancha</a></li>
            <li><a href="contacto.php">Contacto</a></li>
          </ul>
        </div>

        <div class="footer-col">
          <h4>Disciplinas</h4>
          <ul>
            <li><a href="catalogo.php?deporte[]=Futbol">Fútbol (5, 7, 9, Sala)</a></li>
            <li><a href="catalogo.php?deporte[]=Basquetbol">Básquetbol</a></li>
            <li><a href="catalogo.php?deporte[]=Tenis">Tenis</a></li>
            <li><a href="catalogo.php?deporte[]=Padel">Pádel</a></li>
            <li><a href="catalogo.php?deporte[]=Voleibol">Voleibol</a></li>
            <li><a href="catalogo.php?deporte[]=Badminton">Bádminton</a></li>
          </ul>
        </div>

        <div class="footer-col">
          <h4>Atención y Abonos</h4>
          <p><strong>Teléfono / WhatsApp:</strong> <?= e(TELEFONO_TEXTO) ?></p>
          <p><strong>Yappy Comercial:</strong> <?= e(YAPPY_NUMERO) ?> (@birriasdeone)</p>
          <p><strong>Horario:</strong> Lunes a Domingo de 06:00 a 22:00</p>
          <p><strong>Abono confirmatorio:</strong> 30% obligatorio en línea.</p>
          <p><strong>Política:</strong> Cancelable únicamente con más de 2 horas de anticipación.</p>
        </div>
      </div>

      <div class="footer-inferior">
        <p>&copy; <?= date('Y') ?> Birrias de One • Universidad Tecnológica de Panamá (UTP). Proyecto de Ingeniería Web.</p>
        <p>Integrantes: Walter Gonzalez, Jose Sanchez, Jose Rozette, Alexander Meneses</p>
      </div>
    </div>
  </footer>
</body>
</html>
