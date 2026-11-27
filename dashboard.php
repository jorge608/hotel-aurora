<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

$hoy     = date('Y-m-d');
$entrada = $_GET['entrada'] ?? $hoy;
$salida  = $_GET['salida']  ?? date('Y-m-d', strtotime('+1 day'));
$huesp   = max(1, min(8, (int)($_GET['huespedes'] ?? 1)));
$tipo    = $_GET['tipo'] ?? '';
$tipos   = ['Simple', 'Doble', 'Suite', 'Familiar'];
$error   = '';

if (!fecha_valida($entrada) || !fecha_valida($salida)) {
    $error = 'Las fechas ingresadas no son válidas.';
    $entrada = $hoy; $salida = date('Y-m-d', strtotime('+1 day'));
} elseif ($entrada < $hoy) {
    $error = 'La fecha de entrada no puede ser anterior a hoy.';
    $entrada = $hoy; $salida = max($salida, date('Y-m-d', strtotime('+1 day')));
} elseif ($salida <= $entrada) {
    $error = 'La fecha de salida debe ser posterior a la de entrada.';
    $salida = date('Y-m-d', strtotime($entrada . ' +1 day'));
}
if (!in_array($tipo, $tipos, true)) { $tipo = ''; }
$noches = calcular_noches($entrada, $salida);

$sql = "SELECT * FROM habitaciones WHERE estado='activa' AND capacidad >= ?";
$par = [$huesp];
if ($tipo !== '') { $sql .= ' AND tipo = ?'; $par[] = $tipo; }
$sql .= ' ORDER BY precio_noche';
$st = db()->prepare($sql);
$st->execute($par);
$habitaciones = $st->fetchAll();

$disponibles = 0;
foreach ($habitaciones as &$h) {
    $h['libre'] = habitacion_disponible((int)$h['id'], $entrada, $salida);
    if ($h['libre']) $disponibles++;
}
unset($h);

$prox = db()->prepare("SELECT COUNT(*) FROM reservas WHERE usuario_id=? AND estado='confirmada' AND fecha_salida >= CURDATE()");
$prox->execute([usuario()['id']]);
$proximas = (int)$prox->fetchColumn();

$titulo = 'Habitaciones disponibles';
$pagina = 'dashboard';
require __DIR__ . '/includes/header.php';
?>
<section class="page-banner" style="background-image:linear-gradient(rgba(10,25,41,.7),rgba(10,25,41,.8)),url('<?= img_url('paisaje1') ?>')">
    <div class="container">
        <h1>Hola, <?= e(usuario()['nombre']) ?> 👋</h1>
        <p>Elige tus fechas y encuentra la habitación perfecta. Tienes <strong><?= $proximas ?></strong> reserva<?= $proximas === 1 ? '' : 's' ?> próxima<?= $proximas === 1 ? '' : 's' ?>.</p>
        <div class="quick-links">
            <a href="<?= url('restaurante.php') ?>">🍽️ Restaurante</a>
            <a href="<?= url('bar.php') ?>">🍸 Bar</a>
            <a href="<?= url('mis_reservas.php') ?>">📋 Mis reservas</a>
        </div>
    </div>
</section>

<main class="container page-pad">
    <form class="search-bar" method="get" id="formBusqueda">
        <label>Entrada <input type="date" name="entrada" id="entrada" value="<?= e($entrada) ?>" min="<?= $hoy ?>" required></label>
        <label>Salida <input type="date" name="salida" id="salida" value="<?= e($salida) ?>" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" required></label>
        <label>Huéspedes
            <select name="huespedes">
                <?php for ($i = 1; $i <= 5; $i++): ?><option value="<?= $i ?>" <?= $i === $huesp ? 'selected' : '' ?>><?= $i ?></option><?php endfor; ?>
            </select>
        </label>
        <label>Tipo
            <select name="tipo">
                <option value="">Todos</option>
                <?php foreach ($tipos as $t): ?><option <?= $t === $tipo ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
            </select>
        </label>
        <button class="btn btn-primary" type="submit">Buscar</button>
    </form>

    <?php if ($error): ?><div class="alert alert-error"><span><?= e($error) ?></span></div><?php endif; ?>

    <div class="results-head">
        <h2><?= $disponibles ?> habitaci<?= $disponibles === 1 ? 'ón disponible' : 'ones disponibles' ?></h2>
        <p class="muted"><?= date('d/m/Y', strtotime($entrada)) ?> → <?= date('d/m/Y', strtotime($salida)) ?> · <?= $noches ?> noche<?= $noches === 1 ? '' : 's' ?></p>
    </div>

    <?php if (!$habitaciones): ?>
        <div class="empty">No hay habitaciones que cumplan con esos filtros. Prueba con otro tipo o menos huéspedes.</div>
    <?php endif; ?>

    <div class="card-grid">
        <?php foreach ($habitaciones as $h): ?>
        <article class="card room-card <?= $h['libre'] ? '' : 'unavailable' ?>">
            <div class="card-img">
                <img src="<?= img_url($h['imagen']) ?>" alt="<?= e($h['nombre']) ?>" loading="lazy">
                <span class="tag"><?= e($h['tipo']) ?></span>
                <span class="status <?= $h['libre'] ? 'ok' : 'no' ?>"><?= $h['libre'] ? 'Disponible' : 'No disponible' ?></span>
            </div>
            <div class="card-body">
                <h3><?= e($h['nombre']) ?> <small class="muted">#<?= e($h['numero']) ?></small></h3>
                <p class="muted"><?= e($h['descripcion']) ?></p>
                <ul class="chips">
                    <?php foreach (array_slice(explode(',', $h['comodidades']), 0, 4) as $c): ?><li><?= e(trim($c)) ?></li><?php endforeach; ?>
                </ul>
                <p class="meta">👥 Hasta <?= (int)$h['capacidad'] ?> huésped<?= $h['capacidad'] > 1 ? 'es' : '' ?></p>
                <div class="card-foot">
                    <div>
                        <div class="price"><?= money($h['precio_noche']) ?><small>/ noche</small></div>
                        <small class="muted">Total <?= $noches ?> noche<?= $noches === 1 ? '' : 's' ?>: <strong><?= money($h['precio_noche'] * $noches) ?></strong></small>
                    </div>
                    <?php if ($h['libre']): ?>
                        <a class="btn btn-primary btn-sm" href="<?= url('reservar.php?' . http_build_query(['habitacion' => $h['id'], 'entrada' => $entrada, 'salida' => $salida, 'huespedes' => $huesp])) ?>">Reservar</a>
                    <?php else: ?>
                        <span class="btn btn-disabled btn-sm">Ocupada</span>
                    <?php endif; ?>
                </div>
            </div>
        </article>
        <?php endforeach; ?>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
