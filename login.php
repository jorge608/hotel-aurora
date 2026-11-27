<?php
require_once __DIR__ . '/includes/functions.php';
solo_invitados();

$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $pass === '') {
        $error = 'Ingresa un correo y una contraseña válidos.';
    } else {
        $st = db()->prepare('SELECT * FROM usuarios WHERE email = ? LIMIT 1');
        $st->execute([$email]);
        $u = $st->fetch();
        if ($u && password_verify($pass, $u['password'])) {
            session_regenerate_id(true);
            $_SESSION['usuario'] = ['id' => (int)$u['id'], 'nombre' => $u['nombre'], 'apellido' => $u['apellido'],
                                    'email' => $u['email'], 'telefono' => $u['telefono'], 'rol' => $u['rol']];
            flash('ok', '¡Bienvenido de nuevo, ' . $u['nombre'] . '!');
            $destino = $_SESSION['volver'] ?? '';
            unset($_SESSION['volver']);
            if ($destino && strpos($destino, BASE_URL) === 0 && strpos($destino, '//') === false) {
                header('Location: ' . $destino); exit;
            }
            redirect('dashboard.php');
        }
        $error = 'Correo o contraseña incorrectos.';
    }
}

$titulo = 'Iniciar sesión';
$pagina = 'login';
require __DIR__ . '/includes/header.php';
?>
<main class="auth-page" style="background-image:linear-gradient(rgba(10,25,41,.65),rgba(10,25,41,.75)),url('<?= img_url('paisaje1') ?>')">
    <div class="auth-card">
        <h1>Iniciar sesión</h1>
        <p class="muted">Accede para reservar habitaciones, restaurante y bar.</p>
        <?php if ($error): ?><div class="alert alert-error"><span><?= e($error) ?></span></div><?php endif; ?>
        <form method="post" novalidate>
            <?= csrf_field() ?>
            <label>Correo electrónico
                <input type="email" name="email" value="<?= e($email) ?>" placeholder="tu@correo.com" required autofocus>
            </label>
            <label>Contraseña
                <div class="pass-wrap">
                    <input type="password" name="password" id="pass" placeholder="Tu contraseña" required>
                    <button type="button" class="pass-toggle" data-target="pass" aria-label="Mostrar contraseña">👁</button>
                </div>
            </label>
            <button class="btn btn-primary btn-block" type="submit">Entrar</button>
        </form>
        <p class="auth-alt">¿Aún no tienes cuenta? <a href="<?= url('registro.php') ?>">Regístrate</a></p>
        <p class="demo-box">Cuenta de prueba: <code>cliente@hotelaurora.com</code> / <code>Demo1234</code></p>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
