<?php
require_once __DIR__ . '/functions.php';
$titulo  = $titulo  ?? HOTEL_NOMBRE;
$pagina  = $pagina  ?? '';
$logueado = esta_logueado();
$navUsuario = usuario();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titulo) ?> | <?= e(HOTEL_NOMBRE) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>
<body class="<?= e($pagina) ?>">
<header class="site-header" id="header">
    <div class="container header-inner">
        <a class="brand" href="<?= url('index.php') ?>">
            <span class="brand-mark">✦</span>
            <span class="brand-name"><?= e(HOTEL_NOMBRE) ?></span>
        </a>
        <button class="nav-toggle" id="navToggle" aria-label="Abrir menú" aria-expanded="false"><span></span><span></span><span></span></button>
        <nav class="main-nav" id="mainNav">
            <a href="<?= url('index.php') ?>" class="<?= $pagina === 'inicio' ? 'active' : '' ?>">Inicio</a>
            <?php if ($logueado): ?>
                <a href="<?= url('dashboard.php') ?>" class="<?= $pagina === 'dashboard' ? 'active' : '' ?>">Habitaciones</a>
                <a href="<?= url('restaurante.php') ?>" class="<?= $pagina === 'restaurante' ? 'active' : '' ?>">Restaurante</a>
                <a href="<?= url('bar.php') ?>" class="<?= $pagina === 'bar' ? 'active' : '' ?>">Bar</a>
                <a href="<?= url('mis_reservas.php') ?>" class="<?= $pagina === 'mis_reservas' ? 'active' : '' ?>">Mis reservas</a>
                <span class="nav-user">Hola, <?= e($navUsuario['nombre']) ?></span>
                <a href="<?= url('logout.php') ?>" class="btn btn-outline btn-sm">Salir</a>
            <?php else: ?>
                <a href="<?= url('index.php#habitaciones') ?>">Habitaciones</a>
                <a href="<?= url('index.php#servicios') ?>">Servicios</a>
                <a href="<?= url('index.php#galeria') ?>">Galería</a>
                <a href="<?= url('login.php') ?>" class="<?= $pagina === 'login' ? 'active' : '' ?>">Iniciar sesión</a>
                <a href="<?= url('registro.php') ?>" class="btn btn-gold btn-sm">Registrarse</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<?php $flashes = get_flashes(); if ($flashes): ?>
<div class="flash-wrap container">
    <?php foreach ($flashes as $flashItem): ?>
        <div class="alert alert-<?= e($flashItem['tipo']) ?>" role="alert">
            <span><?= e($flashItem['msg']) ?></span>
            <button class="alert-close" aria-label="Cerrar">&times;</button>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
