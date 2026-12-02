<?php
/**
 * Cierra la sesión y devuelve al inicio.
 */

require_once __DIR__ . '/config/helpers.php';

cerrar_sesion_usuario();
session_start();
flash('info', 'Tu sesión se cerró correctamente.');
redirigir('index.php');
