<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

$hoy = date('Y-m-d');
$errores = [];
$f = ['fecha' => $hoy, 'hora' => '20:00', 'personas' => 2, 'notas' => ''];

// Horarios del restaurante: 07:00 a 22:30 cada 30 min
$horas = [];
for ($t = 7 * 60; $t <= 22 * 60 + 30; $t += 30) { $horas[] = sprintf('%02d:%02d', intdiv($t, 60), $t % 60); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $f['fecha']    = $_POST['fecha'] ?? '';
    $f['hora']     = $_POST['hora'] ?? '';
    $f['personas'] = (int)($_POST['personas'] ?? 0);
    $f['notas']    = trim($_POST['notas'] ?? '');

    if (!fecha_valida($f['fecha']) || $f['fecha'] < $hoy)           $errores[] = 'Selecciona una fecha válida (hoy o posterior).';
    if (!in_array($f['hora'], $horas, true))                         $errores[] = 'Selecciona un horario válido.';
    elseif ($f['fecha'] === $hoy && $f['hora'] <= date('H:i'))       $errores[] = 'El horario elegido ya pasó. Elige una hora posterior.';
    if ($f['personas'] < 1 || $f['personas'] > 12)                   $errores[] = 'Las mesas son para 1 a 12 personas.';
    if (mb_strlen($f['notas']) > 255)                                $errores[] = 'Las notas no pueden superar 255 caracteres.';

    if (!$errores) {
        $ins = db()->prepare('INSERT INTO reservas_restaurante (usuario_id, fecha, hora, personas, notas) VALUES (?,?,?,?,?)');
        $ins->execute([usuario()['id'], $f['fecha'], $f['hora'] . ':00', $f['personas'], $f['notas'] ?: null]);
        flash('ok', sprintf('¡Mesa reservada para %d persona(s) el %s a las %s!', $f['personas'], date('d/m/Y', strtotime($f['fecha'])), $f['hora']));
        redirect('mis_reservas.php');
    }
}

$titulo = 'Restaurante';
$pagina = 'restaurante';
require __DIR__ . '/includes/header.php';
?>
<section class="page-banner" style="background-image:linear-gradient(rgba(10,25,41,.45),rgba(10,25,41,.72)),url('<?= img_url('restaurante') ?>')">
    <div class="container"><h1>🍽️ Restaurante Aurora</h1><p>Cocina andina y de autor con ingredientes de la región. Abierto todos los días de 07:00 a 23:00.</p></div>
</section>

<main class="container page-pad">
    <section>
        <div class="menu-tools">
            <div class="tabs" id="platoTabs" role="tablist">
                <button class="tab active" data-cat="">Todo</button>
                <button class="tab" data-cat="Entradas">Entradas</button>
                <button class="tab" data-cat="Platos de fondo">Platos de fondo</button>
                <button class="tab" data-cat="Postres">Postres</button>
                <button class="tab" data-cat="Bebidas">Bebidas</button>
            </div>
            <div class="menu-filters">
                <input type="search" id="platoBuscar" placeholder="Buscar plato o ingrediente..." aria-label="Buscar en la carta">
                <label class="switch"><input type="checkbox" id="platoPopular"><span>⭐ Solo favoritos</span></label>
            </div>
        </div>
        <p class="muted" id="platoContador" aria-live="polite"></p>
        <div class="dish-grid" id="platoGrid" aria-busy="true">
            <div class="skeleton"></div><div class="skeleton"></div><div class="skeleton"></div><div class="skeleton"></div>
        </div>
        <noscript><div class="alert alert-error">Activa JavaScript para ver la carta dinámica.</div></noscript>
    </section>

    <section class="panel reserve-panel" id="reservar">
        <h2>Reserva tu mesa</h2>
        <?php if ($errores): ?>
            <div class="alert alert-error"><span><?php foreach ($errores as $er): ?><?= e($er) ?><br><?php endforeach; ?></span></div>
        <?php endif; ?>
        <form method="post" novalidate>
            <?= csrf_field() ?>
            <div class="grid-3">
                <label>Fecha <input type="date" name="fecha" value="<?= e($f['fecha']) ?>" min="<?= $hoy ?>" required></label>
                <label>Hora
                    <select name="hora"><?php foreach ($horas as $h): ?><option <?= $h === $f['hora'] ? 'selected' : '' ?>><?= $h ?></option><?php endforeach; ?></select>
                </label>
                <label>Personas
                    <select name="personas"><?php for ($i = 1; $i <= 12; $i++): ?><option value="<?= $i ?>" <?= $i === (int)$f['personas'] ? 'selected' : '' ?>><?= $i ?></option><?php endfor; ?></select>
                </label>
            </div>
            <label>Notas (alergias, cumpleaños, silla para niños...)
                <input type="text" name="notas" maxlength="255" value="<?= e($f['notas']) ?>">
            </label>
            <button class="btn btn-gold btn-lg" type="submit">Reservar mesa</button>
        </form>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
