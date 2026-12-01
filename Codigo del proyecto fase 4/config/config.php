<?php
/**
 * Ajustes generales del sistema: conexión, reglas del complejo y datos de contacto.
 *
 * Si cambias de máquina, revisa aquí los datos de MySQL. En una instalación
 * típica de XAMPP el usuario es root y no lleva contraseña.
 */

declare(strict_types=1);

// Aplicación
const APP_NOMBRE    = 'Birrias de One';
const APP_SUBTITULO = 'Reserva de Canchas e Instalaciones Deportivas';

// Base de datos
const DB_HOST    = '127.0.0.1';
const DB_PUERTO  = 3306;
const DB_NOMBRE  = 'birrias_de_one';
const DB_USUARIO = 'root';
const DB_CLAVE   = '';
const DB_CHARSET = 'utf8mb4';
// Panamá no aplica horario de verano, así que el desfase con UTC no cambia nunca.
const DB_ZONA_OFFSET = '-05:00';

// Reglas de negocio
const ZONA_HORARIA          = 'America/Panama';
const ABONO_PORCENTAJE      = 0.30;  // El abono mínimo es siempre el 30%
const RESERVA_TTL_MINUTOS   = 45;    // Minutos que espera la reserva antes de vencer
const CANCELACION_MIN_HORAS = 2;     // Con menos de esto ya no se cancela en línea
const HORA_APERTURA         = 6;     // Primer turno: 06:00
const HORA_CIERRE           = 22;    // El último turno empieza a las 21:00
const MAX_HORAS_POR_RESERVA = 4;     // Se pueden mezclar turnos seguidos o alternos

// Contacto
const YAPPY_NUMERO    = '6351-6012';
const YAPPY_TITULAR   = 'Birrias de One UTP';
const WHATSAPP_NUMERO = '50763516012';
const TELEFONO_TEXTO  = '(+507) 6351-6012';

// Registro
// Con este código una cuenta nueva sale como administrador. No se muestra en el sitio.
const CODIGO_ADMIN = 'UTP2026';
