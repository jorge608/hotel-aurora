<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

$hoy = date('Y-m-d');
$errores = [];
$f = ['fecha' => $hoy, 'hora' => '20:00', 'personas' => 2, 'zona' => 'Terraza', 'ocasion' => ''];
$zonas = ['Barra', 'Terraza', 'Salón privado'];

// Horarios del bar: 17:00 a 00:30
$horas = [];
for ($t = 17 * 60; $t <= 24 * 60 + 30; $t += 30) { $m = $t % (24 * 60); $horas[] = sprintf('%02d:%02d', intdiv($m, 60), $m % 60); }

$productos = db()->query("SELECT * FROM bar_productos ORDER BY FIELD(categoria,'Cocteles','Vinos','Cervezas','Sin alcohol'), nombre")->fetchAll();
$cats = array_values(array_unique(array_column($productos, 'categoria')));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $f['fecha']    = $_POST['fecha'] ?? '';
    $f['hora']     = $_POST['hora'] ?? '';
    $f['personas'] = (int)($_POST['personas'] ?? 0);
    $f['zona']     = $_POST['zona'] ?? '';
    $f['ocasion']  = trim($_POST['ocasion'] ?? '');

    if (!fecha_valida($f['fecha']) || $f['fecha'] < $hoy)  $errores[] = 'Selecciona una fecha válida (hoy o posterior).';
    if (!in_array($f['hora'], $horas, true))                $errores[] = 'Selecciona un horario válido.';
    elseif ($f['fecha'] === $hoy && $f['hora'] >= '17:00' && $f['hora'] <= date('H:i')) $errores[] = 'El horario elegido ya pasó. Elige una hora posterior.';
    if ($f['personas'] < 1 || $f['personas'] > 15)          $errores[] = 'Las reservas son para 1 a 15 personas.';
    if (!in_array($f['zona'], $zonas, true))                $errores[] = 'Selecciona una zona válida.';
    if (mb_strlen($f['ocasion']) > 120)                     $errores[] = 'La ocasión no puede superar 120 caracteres.';

    if (!$errores) {
        $ins = db()->prepare('INSERT INTO reservas_bar (usuario_id, fecha, hora, personas, zona, ocasion) VALUES (?,?,?,?,?,?)');
        $ins->execute([usuario()['id'], $f['fecha'], $f['hora'] . ':00', $f['personas'], $f['zona'], $f['ocasion'] ?: null]);
        flash('ok', sprintf('¡Reserva en el bar confirmada: %s a las %s en %s!', date('d/m/Y', strtotime($f['fecha'])), $f['hora'], $f['zona']));
        redirect('mis_reservas.php');
    }
}

$titulo = 'Bar';
$pagina = 'bar';
require __DIR__ . '/includes/header.php';
?>
<section class="page-banner" style="background-image:linear-gradient(rgba(10,25,41,.45),rgba(10,25,41,.72)),url('<?= img_url('bar') ?>')">
    <div class="container"><h1>🍸 Bar &amp; Terraza Aurora</h1><p>Coctelería de autor, vinos y cervezas artesanales. Abierto de 17:00 a 01:00.</p></div>
</section>

<main class="container page-pad">
    <div class="tabs" id="barTabs">
        <button class="tab active" data-cat="">Todo</button>
        <?php foreach ($cats as $c): ?><button class="tab" data-cat="<?= e($c) ?>"><?= e($c) ?></button><?php endforeach; ?>
    </div>
    <div class="dish-grid" id="barGrid">
        <?php foreach ($productos as $p): ?>
        <div class="dish-card" data-cat="<?= e($p['categoria']) ?>">
            <div class="dish-icon"><?= e($p['icono']) ?></div>
            <span class="tag-soft"><?= e($p['categoria']) ?></span>
            <h4><?= e($p['nombre']) ?></h4>
            <p><?= e($p['descripcion']) ?></p>
            <strong><?= money($p['precio']) ?></strong>
        </div>
        <?php endforeach; ?>
    </div>

    <section class="panel reserve-panel" id="reservar">
        <h2>Reserva tu mesa en el bar</h2>
        <?php if ($errores): ?>
            <div class="alert alert-error"><span><?php foreach ($errores as $er): ?><?= e($er) ?><br><?php endforeach; ?></span></div>
        <?php endif; ?>
        <form method="post" novalidate>
            <?= csrf_field() ?>
            <div class="grid-4">
                <label>Fecha <input type="date" name="fecha" value="<?= e($f['fecha']) ?>" min="<?= $hoy ?>" required></label>
                <label>Hora
                    <select name="hora"><?php foreach ($horas as $h): ?><option <?= $h === $f['hora'] ? 'selected' : '' ?>><?= $h ?></option><?php endforeach; ?></select>
                </label>
                <label>Personas
                    <select name="personas"><?php for ($i = 1; $i <= 15; $i++): ?><option value="<?= $i ?>" <?= $i === (int)$f['personas'] ? 'selected' : '' ?>><?= $i ?></option><?php endfor; ?></select>
                </label>
                <label>Zona
                    <select name="zona"><?php foreach ($zonas as $z): ?><option <?= $z === $f['zona'] ? 'selected' : '' ?>><?= e($z) ?></option><?php endforeach; ?></select>
                </label>
            </div>
            <label>Ocasión (opcional)
                <input type="text" name="ocasion" maxlength="120" value="<?= e($f['ocasion']) ?>" placeholder="Cumpleaños, aniversario, reunión de amigos...">
            </label>
            <button class="btn btn-gold btn-lg" type="submit">Reservar mesa</button>
        </form>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
