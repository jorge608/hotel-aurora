<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
$uid = usuario()['id'];
$hoy = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $tipo = $_POST['tipo'] ?? '';
    $rid  = (int)($_POST['id'] ?? 0);
    $pdo  = db();
    $ok = false;

    if ($tipo === 'habitacion') {
        $st = $pdo->prepare("UPDATE reservas SET estado='cancelada' WHERE id=? AND usuario_id=? AND estado='confirmada' AND fecha_entrada > CURDATE()");
        $st->execute([$rid, $uid]); $ok = $st->rowCount() > 0;
        $msgFail = 'Solo puedes cancelar reservas de habitación antes de la fecha de entrada.';
    } elseif ($tipo === 'bar') {
        $st = $pdo->prepare("UPDATE reservas_bar SET estado='cancelada' WHERE id=? AND usuario_id=? AND estado='confirmada'");
        $st->execute([$rid, $uid]); $ok = $st->rowCount() > 0; $msgFail = 'No se pudo cancelar la reserva.';
    } elseif ($tipo === 'restaurante') {
        $st = $pdo->prepare("UPDATE reservas_restaurante SET estado='cancelada' WHERE id=? AND usuario_id=? AND estado='confirmada'");
        $st->execute([$rid, $uid]); $ok = $st->rowCount() > 0; $msgFail = 'No se pudo cancelar la reserva.';
    } else { $msgFail = 'Solicitud inválida.'; }

    flash($ok ? 'ok' : 'error', $ok ? 'La reserva fue cancelada correctamente.' : $msgFail);
    redirect('mis_reservas.php');
}

$q = db()->prepare("SELECT r.*, h.nombre AS hab_nombre, h.numero, h.tipo, h.imagen
    FROM reservas r JOIN habitaciones h ON h.id = r.habitacion_id
    WHERE r.usuario_id = ? ORDER BY r.fecha_entrada DESC");
$q->execute([$uid]);
$reservas = $q->fetchAll();

$qx = db()->prepare("SELECT rs.reserva_id, s.nombre FROM reserva_servicios rs
    JOIN servicios_extra s ON s.id = rs.servicio_id JOIN reservas r ON r.id = rs.reserva_id WHERE r.usuario_id = ?");
$qx->execute([$uid]);
$extrasRes = [];
foreach ($qx->fetchAll() as $row) { $extrasRes[$row['reserva_id']][] = $row['nombre']; }

$qb = db()->prepare('SELECT * FROM reservas_bar WHERE usuario_id = ? ORDER BY fecha DESC, hora DESC');
$qb->execute([$uid]); $bar = $qb->fetchAll();
$qr = db()->prepare('SELECT * FROM reservas_restaurante WHERE usuario_id = ? ORDER BY fecha DESC, hora DESC');
$qr->execute([$uid]); $resto = $qr->fetchAll();

$titulo = 'Mis reservas';
$pagina = 'mis_reservas';
require __DIR__ . '/includes/header.php';
?>
<section class="page-banner small" style="background-image:linear-gradient(rgba(10,25,41,.7),rgba(10,25,41,.8)),url('<?= img_url('paisaje2') ?>')">
    <div class="container"><h1>Mis reservas</h1><p>Consulta y administra tus estadías, mesas de restaurante y bar.</p></div>
</section>

<main class="container page-pad">
    <h2 class="sub-title">🛏️ Habitaciones</h2>
    <?php if (!$reservas): ?>
        <div class="empty">Aún no tienes reservas de habitación. <a href="<?= url('dashboard.php') ?>">Ver habitaciones disponibles</a></div>
    <?php endif; ?>
    <div class="res-list">
        <?php foreach ($reservas as $r): ?>
        <article class="res-card <?= $r['estado'] === 'cancelada' ? 'cancelled' : '' ?>">
            <img src="<?= img_url($r['imagen']) ?>" alt="<?= e($r['hab_nombre']) ?>">
            <div class="res-info">
                <div class="res-top">
                    <h3><?= e($r['hab_nombre']) ?> <small class="muted">#<?= e($r['numero']) ?></small></h3>
                    <?= etiqueta_estado($r['estado']) ?>
                </div>
                <p class="muted">Código <strong>AUR-<?= sprintf('%06d', $r['id']) ?></strong> · <?= e($r['tipo']) ?></p>
                <p>📅 <?= date('d/m/Y', strtotime($r['fecha_entrada'])) ?> → <?= date('d/m/Y', strtotime($r['fecha_salida'])) ?>
                   (<?= (int)$r['noches'] ?> noche<?= $r['noches'] > 1 ? 's' : '' ?>) · 👥 <?= (int)$r['huespedes'] ?> huésped<?= $r['huespedes'] > 1 ? 'es' : '' ?></p>
                <?php if (!empty($extrasRes[$r['id']])): ?><p class="muted">Extras: <?= e(implode(', ', $extrasRes[$r['id']])) ?></p><?php endif; ?>
                <p>Pago: <?= e(ucfirst($r['metodo_pago'])) ?> · Habitación <?= money($r['precio_habitacion']) ?> + extras <?= money($r['precio_extras']) ?></p>
            </div>
            <div class="res-side">
                <div class="price"><?= money($r['precio_total']) ?></div>
                <?php if ($r['estado'] === 'confirmada' && $r['fecha_entrada'] > $hoy): ?>
                <form method="post" data-confirm="¿Seguro que deseas cancelar esta reserva?">
                    <?= csrf_field() ?><input type="hidden" name="tipo" value="habitacion"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                    <button class="btn btn-danger btn-sm">Cancelar</button>
                </form>
                <?php endif; ?>
            </div>
        </article>
        <?php endforeach; ?>
    </div>

    <h2 class="sub-title">🍽️ Restaurante</h2>
    <?php if (!$resto): ?><div class="empty">Sin reservas de restaurante. <a href="<?= url('restaurante.php') ?>">Reservar una mesa</a></div><?php else: ?>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Fecha</th><th>Hora</th><th>Personas</th><th>Notas</th><th>Estado</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($resto as $r): ?>
            <tr class="<?= $r['estado'] === 'cancelada' ? 'cancelled' : '' ?>">
                <td><?= date('d/m/Y', strtotime($r['fecha'])) ?></td><td><?= substr($r['hora'], 0, 5) ?></td><td><?= (int)$r['personas'] ?></td>
                <td><?= e($r['notas'] ?: '—') ?></td><td><?= etiqueta_estado($r['estado']) ?></td>
                <td><?php if ($r['estado'] === 'confirmada'): ?>
                    <form method="post" data-confirm="¿Cancelar esta reserva?"><?= csrf_field() ?><input type="hidden" name="tipo" value="restaurante"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-danger btn-sm">Cancelar</button></form>
                <?php endif; ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody></table></div>
    <?php endif; ?>

    <h2 class="sub-title">🍸 Bar</h2>
    <?php if (!$bar): ?><div class="empty">Sin reservas de bar. <a href="<?= url('bar.php') ?>">Reservar una mesa</a></div><?php else: ?>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Fecha</th><th>Hora</th><th>Personas</th><th>Zona</th><th>Ocasión</th><th>Estado</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($bar as $r): ?>
            <tr class="<?= $r['estado'] === 'cancelada' ? 'cancelled' : '' ?>">
                <td><?= date('d/m/Y', strtotime($r['fecha'])) ?></td><td><?= substr($r['hora'], 0, 5) ?></td><td><?= (int)$r['personas'] ?></td>
                <td><?= e($r['zona']) ?></td><td><?= e($r['ocasion'] ?: '—') ?></td><td><?= etiqueta_estado($r['estado']) ?></td>
                <td><?php if ($r['estado'] === 'confirmada'): ?>
                    <form method="post" data-confirm="¿Cancelar esta reserva?"><?= csrf_field() ?><input type="hidden" name="tipo" value="bar"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-danger btn-sm">Cancelar</button></form>
                <?php endif; ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody></table></div>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
