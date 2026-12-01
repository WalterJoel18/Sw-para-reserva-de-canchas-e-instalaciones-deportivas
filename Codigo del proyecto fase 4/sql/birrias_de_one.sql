-- ============================================================================
--  Birrias de One - Fase 4: Backend PHP, MySQL e integración funcional
--  Base de datos: birrias_de_one
--  Importar desde phpMyAdmin (XAMPP) o con:
--      mysql -u root < sql/birrias_de_one.sql
--
--  Cuentas de prueba (contraseña: 123)
--      admin@birrias.com    -> Administrador
--      cliente@birrias.com  -> Cliente (Carlos Méndez)
--      jrozette@birrias.com -> Cliente (José Rozette)
--      alex@birrias.com     -> Cliente (Alexander Meneses)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS birrias_de_one
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE birrias_de_one;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS reserva_bloques;
DROP TABLE IF EXISTS reservas;
DROP TABLE IF EXISTS bloqueos;
DROP TABLE IF EXISTS mensajes;
DROP TABLE IF EXISTS canchas;
DROP TABLE IF EXISTS usuarios;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------------
-- Usuarios
-- ---------------------------------------------------------------------------
CREATE TABLE usuarios (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre        VARCHAR(120) NOT NULL,
  correo        VARCHAR(150) NOT NULL,
  telefono      VARCHAR(30)  NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  rol           ENUM('cliente','admin') NOT NULL DEFAULT 'cliente',
  activo        TINYINT(1) NOT NULL DEFAULT 1,
  creado_en     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_usuarios_correo (correo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Canchas / instalaciones
-- ---------------------------------------------------------------------------
CREATE TABLE canchas (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre      VARCHAR(150) NOT NULL,
  disciplina  ENUM('Futbol','Basquetbol','Tenis','Padel','Voleibol','Badminton') NOT NULL,
  modalidad   VARCHAR(60) NULL,
  superficie  ENUM('Césped sintético','Tabloncillo','Concreto pulido','Arcilla','Arena','Cemento sintético') NOT NULL,
  cubierta    ENUM('Techada','Al aire libre') NOT NULL,
  sede        VARCHAR(120) NOT NULL,
  direccion   VARCHAR(180) NOT NULL,
  precio_hora DECIMAL(10,2) NOT NULL,
  descripcion TEXT NOT NULL,
  calzado     VARCHAR(255) NOT NULL,
  imagen      VARCHAR(120) NOT NULL,
  activa      TINYINT(1) NOT NULL DEFAULT 1,
  creada_en   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_canchas_disciplina (disciplina),
  KEY idx_canchas_activa (activa)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Reservas (una fila por reserva, aunque incluya varios turnos)
-- ---------------------------------------------------------------------------
CREATE TABLE reservas (
  id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  codigo              VARCHAR(20) NULL,
  usuario_id          INT UNSIGNED NOT NULL,
  cancha_id           INT UNSIGNED NOT NULL,
  fecha               DATE NOT NULL,
  hora_inicio         TIME NOT NULL,
  hora_fin            TIME NOT NULL,
  horas               TINYINT UNSIGNED NOT NULL DEFAULT 1,
  total               DECIMAL(10,2) NOT NULL,
  abono               DECIMAL(10,2) NOT NULL,
  saldo               DECIMAL(10,2) NOT NULL,
  estado              ENUM('pendiente','confirmada','completada','cancelada','vencida') NOT NULL DEFAULT 'pendiente',
  metodo_pago         ENUM('efectivo','yappy','clave') NULL,
  expira_en           DATETIME NULL,
  cancelada_en        DATETIME NULL,
  motivo_cancelacion  VARCHAR(255) NULL,
  creada_en           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_reservas_codigo (codigo),
  KEY idx_reservas_usuario (usuario_id, estado),
  KEY idx_reservas_fecha (fecha),
  CONSTRAINT fk_reservas_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id),
  CONSTRAINT fk_reservas_cancha  FOREIGN KEY (cancha_id)  REFERENCES canchas (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Bloques horarios ocupados
-- La clave única (cancha, fecha, hora) impide la doble reserva a nivel de BD.
-- Al cancelar una reserva o vencer su TTL, los bloques se eliminan.
-- ---------------------------------------------------------------------------
CREATE TABLE reserva_bloques (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  reserva_id  INT UNSIGNED NOT NULL,
  cancha_id   INT UNSIGNED NOT NULL,
  fecha       DATE NOT NULL,
  hora_inicio TIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_bloque_cancha_fecha_hora (cancha_id, fecha, hora_inicio),
  KEY idx_bloques_reserva (reserva_id),
  CONSTRAINT fk_bloques_reserva FOREIGN KEY (reserva_id) REFERENCES reservas (id) ON DELETE CASCADE,
  CONSTRAINT fk_bloques_cancha  FOREIGN KEY (cancha_id)  REFERENCES canchas (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Bloqueos por mantenimiento
-- ---------------------------------------------------------------------------
CREATE TABLE bloqueos (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  cancha_id   INT UNSIGNED NOT NULL,
  fecha       DATE NOT NULL,
  hora_inicio TIME NOT NULL,
  motivo      VARCHAR(150) NOT NULL,
  creado_en   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_bloqueo_cancha_fecha_hora (cancha_id, fecha, hora_inicio),
  CONSTRAINT fk_bloqueos_cancha FOREIGN KEY (cancha_id) REFERENCES canchas (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Mensajes de contacto
-- ---------------------------------------------------------------------------
CREATE TABLE mensajes (
  id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre    VARCHAR(120) NOT NULL,
  correo    VARCHAR(150) NOT NULL,
  asunto    ENUM('consulta','abono','torneo','otro') NOT NULL DEFAULT 'consulta',
  mensaje   TEXT NOT NULL,
  leido     TINYINT(1) NOT NULL DEFAULT 0,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_mensajes_leido (leido)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
--  Datos iniciales
-- ============================================================================

-- Contraseña para todas las cuentas de prueba: 123
INSERT INTO usuarios (id, nombre, correo, telefono, password_hash, rol) VALUES
(1, 'Recepción Admin', 'admin@birrias.com',  '6351-6012', '$2y$10$0IF.Sv3XyBb8/J9sIFmON.9Sybd2qJIHFG4x.BfHvMjrhPEp50/RS', 'admin'),
(2, 'Carlos Méndez',   'cliente@birrias.com','6351-6012', '$2y$10$0IF.Sv3XyBb8/J9sIFmON.9Sybd2qJIHFG4x.BfHvMjrhPEp50/RS', 'cliente'),
(3, 'José Rozette',    'jrozette@birrias.com','6789-0123','$2y$10$0IF.Sv3XyBb8/J9sIFmON.9Sybd2qJIHFG4x.BfHvMjrhPEp50/RS', 'cliente'),
(4, 'Alexander Meneses','alex@birrias.com',  '6234-5678', '$2y$10$0IF.Sv3XyBb8/J9sIFmON.9Sybd2qJIHFG4x.BfHvMjrhPEp50/RS', 'cliente');

INSERT INTO canchas
(nombre, disciplina, modalidad, superficie, cubierta, sede, direccion, precio_hora, descripcion, calzado, imagen) VALUES
('Cancha Sintética Centenario', 'Futbol', 'Modular (5, 7, 9)', 'Césped sintético', 'Techada', 'Vía Centenario', 'Vía Centenario, Ancón, Ciudad de Panamá', 35.00,
 'Cancha principal techada con grama monofilamento shock-pad y graderías para espectadores.',
 'Zapatillas multitaco (turf TF) o suela omni. Prohibido tacos de aluminio o suelas lisas.', 'canchafutboltecho.jpg'),

('Cancha Sintética Costa Sur', 'Futbol', 'Fútbol 7', 'Césped sintético', 'Al aire libre', 'Juan Díaz', 'Juan Díaz, Ciudad de Panamá', 28.00,
 'Cancha abierta para fútbol 7 con iluminación LED nocturna de alta potencia.',
 'Zapatillas multitaco (turf TF) o suela omni. Prohibido tacos de aluminio o suelas lisas.', 'canchafutbolsintecho.jpg'),

('Cancha Futsal El Cangrejo', 'Futbol', 'Fútbol Sala', 'Tabloncillo', 'Techada', 'El Cangrejo', 'El Cangrejo, Ciudad de Panamá', 30.00,
 'Pista techada de tabloncillo de madera con amortiguación para futsal profesional.',
 'Zapatillas de duela con suela de goma non-marking. Prohibido calzado con lodo o suelas abrasivas.', 'canchafutbolsalatecho.jpg'),

('Cancha Futsal San Francisco', 'Futbol', 'Fútbol Sala', 'Concreto pulido', 'Al aire libre', 'San Francisco', 'San Francisco, Ciudad de Panamá', 22.00,
 'Superficie de microcemento pulido antideslizante con delimitación reglamentaria.',
 'Zapatillas de suela de goma antideslizante. Prohibido tacos metálicos.', 'canchafutbolsalasintecho.jpg'),

('Domo de Básquetbol Centenario', 'Basquetbol', '5x5', 'Tabloncillo', 'Techada', 'Vía Centenario', 'Vía Centenario, Ancón, Ciudad de Panamá', 32.00,
 'Tabloncillo de arce importado de alto rebote con aros hidráulicos regulables.',
 'Zapatillas de duela con suela de goma non-marking. Prohibido calzado con lodo o suelas abrasivas.', 'canchabaskettecho.jpg'),

('Cancha de Básquetbol Bethania', 'Basquetbol', '3x3', 'Concreto pulido', 'Al aire libre', 'Bethania', 'Bethania, Ciudad de Panamá', 20.00,
 'Cancha comunitaria al aire libre con tableros de fibra de vidrio y rejas metálicas.',
 'Zapatillas de suela de goma antideslizante. Prohibido tacos metálicos.', 'canchabasketsintecho.jpg'),

('Cancha Tenis Arcilla El Cangrejo', 'Tenis', 'Individual / Dobles', 'Arcilla', 'Al aire libre', 'El Cangrejo', 'El Cangrejo, Ciudad de Panamá', 25.00,
 'Tierra batida clásica con mantenimiento y regado diario para tenis tradicional.',
 'Calzado con suela espiga completa (clay court). Prohibido running con surcos agresivos.', 'canchatenisarenasintecho.jpg'),

('Cancha Tenis Rápida Costa del Este', 'Tenis', 'Individual / Dobles', 'Cemento sintético', 'Techada', 'Costa del Este', 'Costa del Este, Ciudad de Panamá', 34.00,
 'Pista techada con resina acrílica acolchada tipo US Open que reduce el impacto.',
 'Zapatillas de suela de goma antideslizante. Prohibido tacos metálicos.', 'canchatenispisotecho.jpg'),

('Cancha Tenis San Francisco', 'Tenis', 'Individual / Dobles', 'Cemento sintético', 'Al aire libre', 'San Francisco', 'San Francisco, Ciudad de Panamá', 26.00,
 'Pista rápida abierta con pintura acrílica y excelente iluminación LED.',
 'Zapatillas de suela de goma antideslizante. Prohibido tacos metálicos.', 'canchatenispisositecho.jpg'),

('Cancha Pádel Cristal Centenario', 'Padel', 'Dobles', 'Césped sintético', 'Techada', 'Vía Centenario', 'Vía Centenario, Ancón, Ciudad de Panamá', 38.00,
 'Pista panorámica con vidrio templado de 12 mm y césped texturizado con arena de sílice.',
 'Zapatillas multitaco (turf TF) o suela omni. Prohibido tacos de aluminio o suelas lisas.', 'canchapadeltecho.jpg'),

('Cancha Pádel Costa del Este', 'Padel', 'Dobles', 'Césped sintético', 'Al aire libre', 'Costa del Este', 'Costa del Este, Ciudad de Panamá', 32.00,
 'Pista exterior con césped sintético fibrilado y estructura de acero galvanizado.',
 'Zapatillas multitaco (turf TF) o suela omni. Prohibido tacos de aluminio o suelas lisas.', 'canchapadelsintecho.jpg'),

('Cancha Voleibol Playa Amador', 'Voleibol', 'Playa', 'Arena', 'Al aire libre', 'Calzada de Amador', 'Calzada de Amador, Ciudad de Panamá', 24.00,
 'Cancha oficial de arena blanca de cuarzo cribada, ideal para vóley de playa.',
 'Pies descalzos o calcetines elásticos para arena. Prohibido calzado cerrado.', 'canchavolleyarena.jpg'),

('Cancha Voleibol Sala Centenario', 'Voleibol', 'Sala', 'Tabloncillo', 'Techada', 'Vía Centenario', 'Vía Centenario, Ancón, Ciudad de Panamá', 30.00,
 'Pabellón techado con postes anclados y protección acolchada reglamentaria.',
 'Zapatillas de duela con suela de goma non-marking. Prohibido calzado con lodo o suelas abrasivas.', 'canchavolleytecho.jpg'),

('Cancha Voleibol Bethania', 'Voleibol', 'Recreativo', 'Concreto pulido', 'Al aire libre', 'Bethania', 'Bethania, Ciudad de Panamá', 18.00,
 'Cancha multifuncional exterior demarcada para partidos amistosos de voleibol.',
 'Zapatillas de suela de goma antideslizante. Prohibido tacos metálicos.', 'canchavolleysintecho.jpg'),

('Pabellón de Bádminton Centenario', 'Badminton', 'Individual / Dobles', 'Tabloncillo', 'Techada', 'Vía Centenario', 'Vía Centenario, Ancón, Ciudad de Panamá', 26.00,
 'Área climatizada sin corrientes de aire que desvíen el volante, con suelo flotante.',
 'Zapatillas de duela con suela de goma non-marking. Prohibido calzado con lodo o suelas abrasivas.', 'canchabadmintontecho.jpg');

-- Reservas de ejemplo (fechas relativas al día de la importación)
INSERT INTO reservas
(id, codigo, usuario_id, cancha_id, fecha, hora_inicio, hora_fin, horas, total, abono, saldo, estado, metodo_pago, expira_en, creada_en) VALUES
(1, 'REC-00001', 2, 1,
 DATE_ADD(CURDATE(), INTERVAL 1 DAY), '18:00:00', '19:00:00', 1, 35.00, 10.50, 24.50, 'confirmada', NULL, NULL,
 DATE_SUB(NOW(), INTERVAL 2 DAY)),

(2, 'REC-00002', 2, 7,
 DATE_ADD(CURDATE(), INTERVAL 2 DAY), '16:00:00', '17:00:00', 1, 25.00, 7.50, 17.50, 'pendiente', NULL,
 DATE_ADD(NOW(), INTERVAL 45 MINUTE), NOW()),

(3, 'REC-00003', 3, 10,
 DATE_ADD(CURDATE(), INTERVAL 3 DAY), '17:00:00', '18:00:00', 1, 38.00, 11.40, 26.60, 'confirmada', NULL, NULL,
 DATE_SUB(NOW(), INTERVAL 1 DAY)),

(4, 'REC-00004', 4, 5,
 DATE_SUB(CURDATE(), INTERVAL 3 DAY), '19:00:00', '20:00:00', 1, 32.00, 9.60, 0.00, 'completada', 'yappy', NULL,
 DATE_SUB(NOW(), INTERVAL 6 DAY));

INSERT INTO reserva_bloques (reserva_id, cancha_id, fecha, hora_inicio) VALUES
(1, 1,  DATE_ADD(CURDATE(), INTERVAL 1 DAY), '18:00:00'),
(2, 7,  DATE_ADD(CURDATE(), INTERVAL 2 DAY), '16:00:00'),
(3, 10, DATE_ADD(CURDATE(), INTERVAL 3 DAY), '17:00:00'),
(4, 5,  DATE_SUB(CURDATE(), INTERVAL 3 DAY), '19:00:00');

-- Bloqueo de mantenimiento de ejemplo
INSERT INTO bloqueos (cancha_id, fecha, hora_inicio, motivo) VALUES
(2, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '14:00:00', 'Mantenimiento de redes y repintado de líneas');

-- Mensaje de contacto de ejemplo
INSERT INTO mensajes (nombre, correo, asunto, mensaje) VALUES
('Laura Ortega', 'laura.ortega@correo.com', 'torneo',
 'Buenas tardes, quisiera información sobre el alquiler del complejo completo para un torneo empresarial de fútbol 7 en diciembre.');
