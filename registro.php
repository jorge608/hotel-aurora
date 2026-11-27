<?php
require_once __DIR__ . '/includes/functions.php';
solo_invitados();

$errores = [];
$d = ['nombre' => '', 'apellido' => '', 'email' => '', 'telefono' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($d as $k => $_) { $d[$k] = trim($_POST[$k] ?? ''); }
    $pass  = $_POST['password'] ?? '';
    $pass2 = $_POST['password2'] ?? '';

    if (mb_strlen($d['nombre']) < 2 || mb_strlen($d['nombre']) > 60)     $errores[] = 'El nombre debe tener entre 2 y 60 caracteres.';
    if (mb_strlen($d['apellido']) < 2 || mb_strlen($d['apellido']) > 60) $errores[] = 'El apellido debe tener entre 2 y 60 caracteres.';
    if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL))                  $errores[] = 'Ingresa un correo electrónico válido.';
    if ($d['telefono'] !== '' && !preg_match('/^[0-9+\-\s()]{6,25}$/', $d['telefono'])) $errores[] = 'El teléfono contiene caracteres no válidos.';
    if (strlen($pass) < 8 || !preg_match('/[A-Za-z]/', $pass) || !preg_match('/\d/', $pass)) $errores[] = 'La contraseña debe tener mínimo 8 caracteres, con letras y números.';
    if ($pass !== $pass2)                                                 $errores[] = 'Las contraseñas no coinciden.';

    if (!$errores) {
        $st = db()->prepare('SELECT id FROM usuarios WHERE email = ?');
        $st->execute([$d['email']]);
        if ($st->fetch()) {
            $errores[] = 'Ya existe una cuenta con ese correo. Prueba iniciando sesión.';
        } else {
            $ins = db()->prepare('INSERT INTO usuarios (nombre, apellido, email, telefono, password) VALUES (?,?,?,?,?)');
            $ins->execute([$d['nombre'], $d['apellido'], $d['email'], $d['telefono'] ?: null, password_hash($pass, PASSWORD_DEFAULT)]);
            session_regenerate_id(true);
            $_SESSION['usuario'] = ['id' => (int)db()->lastInsertId(), 'nombre' => $d['nombre'], 'apellido' => $d['apellido'],
                                    'email' => $d['email'], 'telefono' => $d['telefono'], 'rol' => 'cliente'];
            flash('ok', '¡Cuenta creada! Bienvenido al ' . HOTEL_NOMBRE . ', ' . $d['nombre'] . '.');
            redirect('dashboard.php');
        }
    }
}

$titulo = 'Crear cuenta';
$pagina = 'registro';
require __DIR__ . '/includes/header.php';
?>
<main class="auth-page" style="background-image:linear-gradient(rgba(10,25,41,.65),rgba(10,25,41,.75)),url('<?= img_url('fachada') ?>')">
    <div class="auth-card wide">
        <h1>Crear cuenta</h1>
        <p class="muted">Regístrate para reservar tu estadía y disfrutar de todos los servicios.</p>
        <?php if ($errores): ?>
            <div class="alert alert-error"><span><?php foreach ($errores as $er): ?><?= e($er) ?><br><?php endforeach; ?></span></div>
        <?php endif; ?>
        <form method="post" novalidate id="formRegistro">
            <?= csrf_field() ?>
            <div class="grid-2">
                <label>Nombre <input type="text" name="nombre" value="<?= e($d['nombre']) ?>" required></label>
                <label>Apellido <input type="text" name="apellido" value="<?= e($d['apellido']) ?>" required></label>
            </div>
            <div class="grid-2">
                <label>Correo electrónico <input type="email" name="email" value="<?= e($d['email']) ?>" required></label>
                <label>Teléfono (opcional) <input type="tel" name="telefono" value="<?= e($d['telefono']) ?>"></label>
            </div>
            <div class="grid-2">
                <label>Contraseña
                    <div class="pass-wrap">
                        <input type="password" name="password" id="pass" minlength="8" required>
                        <button type="button" class="pass-toggle" data-target="pass" aria-label="Mostrar contraseña">👁</button>
                    </div>
                    <small class="hint" id="passHint">Mínimo 8 caracteres, con letras y números.</small>
                </label>
                <label>Repite la contraseña
                    <div class="pass-wrap">
                        <input type="password" name="password2" id="pass2" required>
                        <button type="button" class="pass-toggle" data-target="pass2" aria-label="Mostrar contraseña">👁</button>
                    </div>
                </label>
            </div>
            <button class="btn btn-primary btn-block" type="submit">Registrarme</button>
        </form>
        <p class="auth-alt">¿Ya tienes cuenta? <a href="<?= url('login.php') ?>">Inicia sesión</a></p>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
