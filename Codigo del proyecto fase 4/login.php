<?php
/**
 * Entrada al sitio y registro de cuentas. Las claves se guardan con
 * password_hash() y se comprueban con password_verify().
 */

require_once __DIR__ . '/config/helpers.php';

$pdo = conexion();
expirar_pendientes($pdo);

/**
 * Descarta destinos externos para no permitir redirecciones abiertas.
 * La consulta de la URL sí se acepta: la selección de turnos viaja ahí
 * (por ejemplo horas=08:00) y se perdería si se rechazaran los dos puntos.
 */
function destino_seguro(?string $destino): string
{
    $destino = ltrim(trim((string) $destino), '/');

    if ($destino === ''
        || str_starts_with($destino, '//')
        || preg_match('#^[a-z][a-z0-9+.\-]*:#i', $destino)) {
        return '';
    }

    // Solo páginas del propio sitio.
    if (!preg_match('#^[a-z0-9_-]+\.php(\?|\#|$)#i', $destino)) {
        return '';
    }

    return $destino;
}

$destino = destino_seguro($_POST['destino'] ?? $_GET['destino'] ?? '');
$tab = 'login';
$errorLogin = '';
$errorRegistro = '';
$valoresRegistro = ['nombre' => '', 'correo' => '', 'telefono' => ''];

if (usuario_actual() !== null && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir(es_admin() ? 'admin.php' : 'reservas.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigir_csrf();
    $accion = $_POST['accion'] ?? '';

    // Entrar
    if ($accion === 'login') {
        $correo   = strtolower(trim((string) ($_POST['correo'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');

        $consulta = $pdo->prepare('SELECT * FROM usuarios WHERE correo = :correo LIMIT 1');
        $consulta->execute([':correo' => $correo]);
        $usuario = $consulta->fetch();

        if (!$usuario || !password_verify($password, $usuario['password_hash'])) {
            $errorLogin = 'Correo o contraseña incorrectos. Verifica tus datos e inténtalo de nuevo.';
        } elseif ((int) $usuario['activo'] !== 1) {
            $errorLogin = 'Tu cuenta está desactivada. Contacta a la administración del complejo.';
        } else {
            iniciar_sesion_usuario($usuario);
            flash('ok', 'Bienvenido de nuevo, ' . $usuario['nombre'] . '.');
            if ($destino !== '') {
                redirigir($destino);
            }
            redirigir($usuario['rol'] === 'admin' ? 'admin.php' : 'reservas.php');
        }
    }

    // Registrarse
    if ($accion === 'registro') {
        $tab = 'registro';
        $valoresRegistro = [
            'nombre'   => trim((string) ($_POST['nombre'] ?? '')),
            'correo'   => strtolower(trim((string) ($_POST['correo'] ?? ''))),
            'telefono' => trim((string) ($_POST['telefono'] ?? '')),
        ];
        $password = (string) ($_POST['password'] ?? '');
        $codigo   = trim((string) ($_POST['codigo'] ?? ''));

        if (mb_strlen($valoresRegistro['nombre']) < 3) {
            $errorRegistro = 'Escribe tu nombre completo (mínimo 3 caracteres).';
        } elseif (!filter_var($valoresRegistro['correo'], FILTER_VALIDATE_EMAIL)) {
            $errorRegistro = 'El correo electrónico no tiene un formato válido.';
        } elseif (mb_strlen($valoresRegistro['telefono']) < 7) {
            $errorRegistro = 'Indica un teléfono móvil válido para contactarte.';
        } elseif (mb_strlen($password) < 7) {
            $errorRegistro = 'La contraseña debe tener más de 6 caracteres.';
        } else {
            // Un correo no puede quedar en dos cuentas.
            $existe = $pdo->prepare('SELECT COUNT(*) FROM usuarios WHERE correo = :correo');
            $existe->execute([':correo' => $valoresRegistro['correo']]);
            $yaRegistrado = (int) $existe->fetchColumn() > 0;

            if ($yaRegistrado) {
                $errorRegistro = 'Ya existe una cuenta registrada con ese correo electrónico.';
            } else {
                $rol = $codigo !== '' && hash_equals(CODIGO_ADMIN, $codigo) ? 'admin' : 'cliente';
                $insertar = $pdo->prepare(
                    'INSERT INTO usuarios (nombre, correo, telefono, password_hash, rol)
                     VALUES (:nombre, :correo, :telefono, :clave, :rol)'
                );
                $insertar->execute([
                    ':nombre'   => $valoresRegistro['nombre'],
                    ':correo'   => $valoresRegistro['correo'],
                    ':telefono' => $valoresRegistro['telefono'],
                    ':clave'    => password_hash($password, PASSWORD_DEFAULT),
                    ':rol'      => $rol,
                ]);

                $nuevo = $pdo->prepare('SELECT * FROM usuarios WHERE id = :id');
                $nuevo->execute([':id' => (int) $pdo->lastInsertId()]);
                iniciar_sesion_usuario($nuevo->fetch());

                flash('ok', 'Cuenta creada correctamente. Ya puedes apartar tus turnos.');
                redirigir($destino !== '' ? $destino : 'reservas.php');
            }
        }
    }
}

$titulo = 'Acceso a la Plataforma - Birrias de One';
require __DIR__ . '/includes/header.php';
?>

<main id="contenido" class="pagina-auth">
  <div class="auth-envoltura">

    <a href="index.php" class="logo-marca auth-logo">
      <span class="logo-icono">
        <img src="img/iconos/iconologomarca.svg" alt="Birrias de One" width="26" height="26">
      </span>
      <span>Birrias de One</span>
    </a>

    <div class="login-card">
      <input type="radio" name="auth-tab" id="tab-radio-login" class="auth-radio" <?= $tab === 'login' ? 'checked' : '' ?>>
      <input type="radio" name="auth-tab" id="tab-radio-registro" class="auth-radio" <?= $tab === 'registro' ? 'checked' : '' ?>>

      <div class="auth-tab-labels">
        <label for="tab-radio-login" class="tab-label">Iniciar Sesión</label>
        <label for="tab-radio-registro" class="tab-label">Registrarse</label>
      </div>

      <!-- Iniciar sesión -->
      <form id="form-login" class="auth-form-panel login-panel modal-cuerpo" action="login.php" method="POST">
        <?= csrf_campo() ?>
        <input type="hidden" name="accion" value="login">
        <input type="hidden" name="destino" value="<?= e($destino) ?>">

        <?php if ($errorLogin !== ''): ?>
          <div class="alerta-sistema alerta-error" style="margin-bottom:0;"><?= e($errorLogin) ?></div>
        <?php endif; ?>

        <div>
          <label for="login-correo" class="form-label">Correo electrónico</label>
          <input type="email" id="login-correo" name="correo" required placeholder="ejemplo@correo.com"
                 autocomplete="email" class="form-control" value="<?= e($_POST['correo'] ?? '') ?>">
        </div>

        <div>
          <label for="login-password" class="form-label">Contraseña</label>
          <input type="password" id="login-password" name="password" required placeholder="••••••••"
                 autocomplete="current-password" class="form-control">
        </div>

        <button type="submit" class="btn-primario btn-ancho">Entrar a la plataforma</button>

      </form>

      <!-- Registro -->
      <form id="form-registro" class="auth-form-panel registro-panel modal-cuerpo" action="login.php" method="POST" style="display:none;">
        <?= csrf_campo() ?>
        <input type="hidden" name="accion" value="registro">
        <input type="hidden" name="destino" value="<?= e($destino) ?>">

        <?php if ($errorRegistro !== ''): ?>
          <div class="alerta-sistema alerta-error" style="margin-bottom:0;"><?= e($errorRegistro) ?></div>
        <?php endif; ?>

        <div>
          <label for="reg-nombre" class="form-label">Nombre completo</label>
          <input type="text" id="reg-nombre" name="nombre" required placeholder="Juan Pérez"
                 autocomplete="name" class="form-control form-control-sm" value="<?= e($valoresRegistro['nombre']) ?>">
        </div>

        <div>
          <label for="reg-correo" class="form-label">Correo electrónico</label>
          <input type="email" id="reg-correo" name="correo" required placeholder="juan@correo.com"
                 autocomplete="email" class="form-control form-control-sm" value="<?= e($valoresRegistro['correo']) ?>">
        </div>

        <div>
          <label for="reg-telefono" class="form-label">Teléfono móvil</label>
          <input type="tel" id="reg-telefono" name="telefono" required placeholder="6351-6012"
                 autocomplete="tel" class="form-control form-control-sm" value="<?= e($valoresRegistro['telefono']) ?>">
        </div>

        <div>
          <label for="reg-password" class="form-label">Contraseña</label>
          <input type="password" id="reg-password" name="password" required placeholder="Mínimo 7 caracteres"
                 autocomplete="new-password" minlength="7" class="form-control form-control-sm">
        </div>

        <div class="login-corp-box">
          <label for="reg-codigo-corporativo" class="form-label">Código Corporativo (Opcional - Empleados)</label>
          <input type="text" id="reg-codigo-corporativo" name="codigo" placeholder="Ingresa código si eres administrador"
                 spellcheck="false" class="form-control form-control-sm">
        </div>

        <button type="submit" class="btn-primario btn-ancho">Crear cuenta</button>
      </form>

      <div style="text-align:center; margin-top:20px; font-size:0.85rem;">
        <a href="index.php" class="enlace-suave">Volver a la página principal</a>
      </div>
    </div>

    <p class="auth-legal">
      Al ingresar aceptas el reglamento del complejo: abono del 30% obligatorio y cancelación
      únicamente con más de <?= CANCELACION_MIN_HORAS ?> horas de anticipación.
    </p>
  </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
