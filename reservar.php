<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

$hoy = date('Y-m-d');
$id  = (int)($_GET['habitacion'] ?? $_POST['habitacion_id'] ?? 0);

$st = db()->prepare("SELECT * FROM habitaciones WHERE id = ? AND estado = 'activa'");
$st->execute([$id]);
$hab = $st->fetch();
if (!$hab) { flash('error', 'La habitación seleccionada no existe.'); redirect('dashboard.php'); }

$extras = db()->query('SELECT * FROM servicios_extra ORDER BY id')->fetchAll();
$extrasPorId = array_column($extras, null, 'id');

$f = [
    'entrada'    => $_GET['entrada'] ?? $hoy,
    'salida'     => $_GET['salida']  ?? date('Y-m-d', strtotime('+1 day')),
    'huespedes'  => max(1, min((int)$hab['capacidad'], (int)($_GET['huespedes'] ?? 1))),
    'documento'  => '',
    'telefono'   => usuario()['telefono'] ?? '',
    'metodo_pago'=> 'tarjeta',
    'solicitudes'=> '',
    'extras'     => [],
];
$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $f['entrada']     = $_POST['entrada'] ?? '';
    $f['salida']      = $_POST['salida'] ?? '';
    $f['huespedes']   = (int)($_POST['huespedes'] ?? 0);
    $f['documento']   = trim($_POST['documento'] ?? '');
    $f['telefono']    = trim($_POST['telefono'] ?? '');
    $f['metodo_pago'] = $_POST['metodo_pago'] ?? '';
    $f['solicitudes'] = trim($_POST['solicitudes'] ?? '');
    $f['extras']      = array_values(array_unique(array_map('intval', (array)($_POST['extras'] ?? []))));

    if (!fecha_valida($f['entrada']) || !fecha_valida($f['salida'])) {
        $errores[] = 'Las fechas no son válidas.';
    } else {
        if ($f['entrada'] < $hoy)            $errores[] = 'La fecha de entrada no puede ser anterior a hoy.';
        if ($f['salida'] <= $f['entrada'])   $errores[] = 'La salida debe ser posterior a la entrada.';
        elseif (calcular_noches($f['entrada'], $f['salida']) > 30) $errores[] = 'La estadía máxima es de 30 noches.';
    }
    if ($f['huespedes'] < 1 || $f['huespedes'] > $hab['capacidad']) $errores[] = 'Esta habitación admite hasta ' . $hab['capacidad'] . ' huésped(es).';
    if (!preg_match('/^[A-Za-z0-9\-]{6,20}$/', $f['documento']))      $errores[] = 'Ingresa un documento de identidad válido (6 a 20 caracteres).';
    if (!preg_match('/^[0-9+\-\s()]{6,25}$/', $f['telefono']))        $errores[] = 'Ingresa un teléfono de contacto válido.';
    if (!in_array($f['metodo_pago'], ['tarjeta', 'efectivo', 'transferencia'], true)) $errores[] = 'Selecciona un método de pago.';
    if (mb_strlen($f['solicitudes']) > 500)                            $errores[] = 'Las solicitudes especiales no pueden superar 500 caracteres.';
    foreach ($f['extras'] as $eid) { if (!isset($extrasPorId[$eid])) { $errores[] = 'Servicio adicional inválido.'; break; } }

    if (!$errores) {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            // Bloquea la habitación para evitar reservas simultáneas sobre las mismas fechas
            $lock = $pdo->prepare('SELECT id FROM habitaciones WHERE id = ? FOR UPDATE');
            $lock->execute([$id]);

            if (!habitacion_disponible($id, $f['entrada'], $f['salida'])) {
                $pdo->rollBack();
                $errores[] = 'Lo sentimos, la habitación ya no está disponible en esas fechas. Prueba con otras.';
            } else {
                $noches = calcular_noches($f['entrada'], $f['salida']);
                $precioHab = $noches * (float)$hab['precio_noche'];
                $precioExtras = 0.0;
                $detalle = [];
                foreach ($f['extras'] as $eid) {
                    $x = $extrasPorId[$eid];
                    $monto = $x['tipo_cobro'] === 'por_noche' ? $noches * (float)$x['precio'] : (float)$x['precio'];
                    $precioExtras += $monto;
                    $detalle[$eid] = $monto;
                }
                $total = $precioHab + $precioExtras;

                $ins = $pdo->prepare('INSERT INTO reservas
                    (usuario_id, habitacion_id, fecha_entrada, fecha_salida, huespedes, noches, documento, telefono, metodo_pago, solicitudes, precio_habitacion, precio_extras, precio_total)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)');
                $ins->execute([usuario()['id'], $id, $f['entrada'], $f['salida'], $f['huespedes'], $noches, $f['documento'],
                               $f['telefono'], $f['metodo_pago'], $f['solicitudes'] ?: null, $precioHab, $precioExtras, $total]);
                $rid = (int)$pdo->lastInsertId();

                $insX = $pdo->prepare('INSERT INTO reserva_servicios (reserva_id, servicio_id, precio_aplicado) VALUES (?,?,?)');
                foreach ($detalle as $eid => $monto) { $insX->execute([$rid, $eid, $monto]); }
                $pdo->commit();

                flash('ok', sprintf('¡Reserva confirmada! Código AUR-%06d · Total %s', $rid, money($total)));
                redirect('mis_reservas.php');
            }
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errores[] = 'No se pudo completar la reserva. Inténtalo nuevamente.';
        }
    }
}

$titulo = 'Reservar ' . $hab['nombre'];
$pagina = 'dashboard';
require __DIR__ . '/includes/header.php';
?>
<section class="page-banner small" style="background-image:linear-gradient(rgba(10,25,41,.7),rgba(10,25,41,.8)),url('<?= img_url($hab['imagen']) ?>')">
    <div class="container"><h1>Finalizar reserva</h1><p><?= e($hab['nombre']) ?> · Habitación <?= e($hab['numero']) ?></p></div>
</section>

<main class="container page-pad booking-layout">
    <form method="post" class="panel" id="formReserva" novalidate
          data-precio="<?= e($hab['precio_noche']) ?>" data-capacidad="<?= (int)$hab['capacidad'] ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="habitacion_id" value="<?= (int)$hab['id'] ?>">

        <?php if ($errores): ?>
            <div class="alert alert-error"><span><?php foreach ($errores as $er): ?><?= e($er) ?><br><?php endforeach; ?></span></div>
        <?php endif; ?>

        <h2>1. Fechas y huéspedes</h2>
        <div class="grid-3">
            <label>Entrada <input type="date" name="entrada" id="entrada" value="<?= e($f['entrada']) ?>" min="<?= $hoy ?>" required></label>
            <label>Salida <input type="date" name="salida" id="salida" value="<?= e($f['salida']) ?>" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" required></label>
            <label>Huéspedes
                <select name="huespedes" id="huespedes">
                    <?php for ($i = 1; $i <= $hab['capacidad']; $i++): ?><option value="<?= $i ?>" <?= $i === (int)$f['huespedes'] ? 'selected' : '' ?>><?= $i ?></option><?php endfor; ?>
                </select>
            </label>
        </div>

        <h2>2. Datos del titular</h2>
        <div class="grid-2">
            <label>Nombre completo <input type="text" value="<?= e(usuario()['nombre'] . ' ' . usuario()['apellido']) ?>" disabled></label>
            <label>Correo <input type="email" value="<?= e(usuario()['email']) ?>" disabled></label>
            <label>Documento de identidad (DNI / Pasaporte) <input type="text" name="documento" value="<?= e($f['documento']) ?>" maxlength="20" required></label>
            <label>Teléfono de contacto <input type="tel" name="telefono" value="<?= e($f['telefono']) ?>" required></label>
        </div>

        <h2>3. Servicios adicionales</h2>
        <div class="extras-select">
            <?php foreach ($extras as $x): ?>
            <label class="check-card">
                <input type="checkbox" name="extras[]" value="<?= (int)$x['id'] ?>"
                       data-precio="<?= e($x['precio']) ?>" data-cobro="<?= e($x['tipo_cobro']) ?>"
                       <?= in_array((int)$x['id'], $f['extras'], true) ? 'checked' : '' ?>>
                <span>
                    <strong><?= e($x['nombre']) ?></strong>
                    <small><?= e($x['descripcion']) ?></small>
                </span>
                <em><?= money($x['precio']) ?><?= $x['tipo_cobro'] === 'por_noche' ? '<small>/noche</small>' : '' ?></em>
            </label>
            <?php endforeach; ?>
        </div>

        <h2>4. Pago y solicitudes</h2>
        <div class="radio-row">
            <?php foreach (['tarjeta' => '💳 Tarjeta (en el hotel)', 'efectivo' => '💵 Efectivo (en el hotel)', 'transferencia' => '🏦 Transferencia'] as $v => $l): ?>
                <label class="radio-pill"><input type="radio" name="metodo_pago" value="<?= $v ?>" <?= $f['metodo_pago'] === $v ? 'checked' : '' ?>><span><?= $l ?></span></label>
            <?php endforeach; ?>
        </div>
        <p class="hint">No se solicitan datos de tarjeta en línea: el pago se realiza al momento del check-in.</p>
        <label>Solicitudes especiales (opcional)
            <textarea name="solicitudes" rows="3" maxlength="500" placeholder="Ej.: cuna para bebé, llegada tardía, piso alto..."><?= e($f['solicitudes']) ?></textarea>
        </label>

        <button class="btn btn-gold btn-lg btn-block" type="submit">Confirmar reserva</button>
    </form>

    <aside class="summary panel">
        <img src="<?= img_url($hab['imagen']) ?>" alt="<?= e($hab['nombre']) ?>">
        <h3><?= e($hab['nombre']) ?></h3>
        <p class="muted"><?= e($hab['tipo']) ?> · hasta <?= (int)$hab['capacidad'] ?> huéspedes</p>
        <dl class="sum-list">
            <div><dt>Tarifa por noche</dt><dd><?= money($hab['precio_noche']) ?></dd></div>
            <div><dt>Noches</dt><dd id="sumNoches">1</dd></div>
            <div><dt>Subtotal habitación</dt><dd id="sumHab">—</dd></div>
            <div><dt>Servicios adicionales</dt><dd id="sumExtras">—</dd></div>
            <div class="total"><dt>Total a pagar</dt><dd id="sumTotal">—</dd></div>
        </dl>
        <a class="btn btn-outline btn-block" href="<?= url('dashboard.php') ?>">← Elegir otra habitación</a>
    </aside>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
