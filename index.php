<?php
$titulo = 'Bienvenido';
$pagina = 'inicio';
require __DIR__ . '/includes/header.php';

$habitaciones = db()->query("SELECT * FROM habitaciones WHERE estado='activa' ORDER BY precio_noche")->fetchAll();
$extras       = db()->query("SELECT * FROM servicios_extra ORDER BY id")->fetchAll();
$destacados   = db()->query("SELECT * FROM platos WHERE popular=1 ORDER BY id LIMIT 4")->fetchAll();
$desde        = $habitaciones ? min(array_column($habitaciones, 'precio_noche')) : 0;
?>

<!-- HERO / SLIDER -->
<section class="hero" id="inicio">
    <div class="slides">
        <div class="slide active" style="background-image:url('<?= img_url('paisaje1') ?>')"></div>
        <div class="slide" style="background-image:url('<?= img_url('fachada') ?>')"></div>
        <div class="slide" style="background-image:url('<?= img_url('piscina') ?>')"></div>
        <div class="slide" style="background-image:url('<?= img_url('paisaje2') ?>')"></div>
    </div>
    <div class="hero-overlay"></div>
    <div class="container hero-content">
        <p class="eyebrow">Bienvenidos a tu hotel Khipu a</p>
        <h1><?= e(HOTEL_NOMBRE) ?></h1>
        <p class="hero-lema"><?= e(HOTEL_LEMA) ?></p>
        <p class="hero-sub">Habitaciones desde <strong><?= money($desde) ?></strong> por noche · Restaurante · Bar · Spa</p>
        <div class="hero-actions">
            <?php if (esta_logueado()): ?>
                <a href="<?= url('dashboard.php') ?>" class="btn btn-gold btn-lg">Reservar ahora</a>
            <?php else: ?>
                <a href="<?= url('registro.php') ?>" class="btn btn-gold btn-lg">Crear cuenta y reservar</a>
                <a href="<?= url('login.php') ?>" class="btn btn-ghost btn-lg">Iniciar sesión</a>
            <?php endif; ?>
        </div>
    </div>
    <div class="slider-dots" id="sliderDots"></div>
</section>

<!-- BENEFICIOS -->
<section class="strip">
    <div class="container strip-grid">
        <div><span>🛏️</span><strong>8 habitaciones</strong><small>Simples, dobles, suites y familiares</small></div>
        <div><span>🍽️</span><strong>Restaurante gourmet</strong><small>Cocina andina y de autor</small></div>
        <div><span>🍸</span><strong>Bar y terraza</strong><small>Cócteles con vista a las montañas</small></div>
        <div><span>🧖</span><strong>Spa &amp; bienestar</strong><small>Relájate después de explorar</small></div>
    </div>
</section>

<!-- SOBRE NOSOTROS -->
<section class="section" id="nosotros">
    <div class="container about">
        <div class="about-img"><img src="<?= img_url('fachada') ?>" alt="Fachada del <?= e(HOTEL_NOMBRE) ?>" loading="lazy"></div>
        <div class="about-text">
            <p class="eyebrow dark">Nuestra historia</p>
            <h2>Un refugio entre montañas</h2>
            <p>En el <?= e(HOTEL_NOMBRE) ?> combinamos la calidez de la hospitalidad andina con el confort moderno. Cada habitación está pensada para que descanses, y cada rincón para que te lleves recuerdos inolvidables.</p>
            <p>Reserva tu estadía, disfruta de nuestro restaurante con platos de la región y termina el día con un cóctel en la terraza al atardecer.</p>
            <ul class="check-list">
                <li>Wi-Fi gratuito en todo el hotel</li>
                <li>Recepción 24 horas</li>
                <li>Cancelación gratuita desde tu panel</li>
            </ul>
        </div>
    </div>
</section>

<!-- HABITACIONES Y PRECIOS -->
<section class="section section-alt" id="habitaciones">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow dark">Alojamiento</p>
            <h2>Habitaciones y tarifas</h2>
            <p>Precios por noche, impuestos incluidos.</p>
        </div>
        <div class="card-grid">
            <?php foreach ($habitaciones as $h): ?>
            <article class="card room-card">
                <div class="card-img">
                    <img src="<?= img_url($h['imagen']) ?>" alt="<?= e($h['nombre']) ?>" loading="lazy">
                    <span class="tag"><?= e($h['tipo']) ?></span>
                </div>
                <div class="card-body">
                    <h3><?= e($h['nombre']) ?></h3>
                    <p class="muted"><?= e($h['descripcion']) ?></p>
                    <p class="meta">👥 Hasta <?= (int)$h['capacidad'] ?> huésped<?= $h['capacidad'] > 1 ? 'es' : '' ?></p>
                    <div class="card-foot">
                        <div class="price"><?= money($h['precio_noche']) ?><small>/ noche</small></div>
                        <?php if (esta_logueado()): ?>
                            <a class="btn btn-primary btn-sm" href="<?= url('reservar.php?habitacion=' . (int)$h['id']) ?>">Reservar</a>
                        <?php else: ?>
                            <a class="btn btn-primary btn-sm" href="<?= url('login.php') ?>">Inicia sesión</a>
                        <?php endif; ?>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- SERVICIOS -->
<section class="section" id="servicios">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow dark">Experiencias</p>
            <h2>Servicios del hotel</h2>
            <p>Reserva tu mesa en el restaurante o en el bar directamente desde tu cuenta.</p>
        </div>
        <div class="service-grid">
            <a class="service-card" href="<?= url('restaurante.php') ?>" style="background-image:url('<?= img_url('restaurante') ?>')">
                <div><h3>🍽️ Restaurante</h3><p>Cocina andina con insumos locales. Mira la carta completa y reserva tu mesa.</p><span class="link">Ver carta →</span></div>
            </a>
            <a class="service-card" href="<?= url('bar.php') ?>" style="background-image:url('<?= img_url('bar') ?>')">
                <div><h3>🍸 Bar &amp; Terraza</h3><p>Coctelería de autor, vinos y cervezas artesanales con la mejor vista.</p><span class="link">Reservar mesa →</span></div>
            </a>
            <a class="service-card" href="<?= url('index.php#extras') ?>" style="background-image:url('<?= img_url('spa') ?>')">
                <div><h3>🧖 Spa &amp; bienestar</h3><p>Sauna, hidromasaje y masajes para recargar energías.</p><span class="link">Ver extras →</span></div>
            </a>
        </div>

        <h3 class="sub-title" id="extras">Servicios adicionales para tu estadía</h3>
        <div class="extras-grid">
            <?php foreach ($extras as $x): ?>
                <div class="extra-item">
                    <div>
                        <strong><?= e($x['nombre']) ?></strong>
                        <small><?= e($x['descripcion']) ?></small>
                    </div>
                    <span class="price-tag"><?= money($x['precio']) ?><small><?= $x['tipo_cobro'] === 'por_noche' ? '/noche' : '' ?></small></span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- PLATOS DESTACADOS -->
<section class="section section-dark">
    <div class="container">
        <div class="section-head light">
            <p class="eyebrow">Sabores de la casa</p>
            <h2>Platos destacados</h2>
        </div>
        <div class="dish-grid">
            <?php foreach ($destacados as $d): ?>
            <div class="dish-card dark">
                <div class="dish-icon"><?= e($d['icono']) ?></div>
                <h4><?= e($d['nombre']) ?></h4>
                <p><?= e($d['descripcion']) ?></p>
                <strong><?= money($d['precio']) ?></strong>
            </div>
            <?php endforeach; ?>
        </div>
        <p class="center mt"><a class="btn btn-gold" href="<?= url(esta_logueado() ? 'restaurante.php' : 'login.php') ?>">Ver carta completa</a></p>
    </div>
</section>

<!-- GALERÍA -->
<section class="section" id="galeria">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow dark">Galería</p>
            <h2>Conoce el <?= e(HOTEL_NOMBRE) ?></h2>
        </div>
        <div class="gallery">
            <?php
            $galeria = [
                ['paisaje1','Amanecer en las montañas'], ['fachada','Fachada del hotel'], ['hab-suite','Suite Presidencial'],
                ['piscina','Piscina panorámica'], ['restaurante','Restaurante'], ['hab-doble','Habitación doble'],
                ['bar','Bar y terraza'], ['spa','Spa'], ['paisaje2','Noche estrellada'],
            ];
            foreach ($galeria as $g): ?>
                <figure><img src="<?= img_url($g[0]) ?>" alt="<?= e($g[1]) ?>" loading="lazy"><figcaption><?= e($g[1]) ?></figcaption></figure>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- TESTIMONIOS -->
<section class="section section-alt">
    <div class="container">
        <div class="section-head"><p class="eyebrow dark">Opiniones</p><h2>Lo que dicen nuestros huéspedes</h2></div>
        <div class="testimonials">
            <blockquote><p>“La vista desde la suite es increíble y el personal siempre atento. Volveremos.”</p><cite>— María L. ★★★★★</cite></blockquote>
            <blockquote><p>“El ají de gallina del restaurante es el mejor que he probado. Reservar fue muy fácil.”</p><cite>— Carlos R. ★★★★★</cite></blockquote>
            <blockquote><p>“Perfecto para ir en familia: habitaciones amplias y un bar con excelente ambiente.”</p><cite>— Andrea P. ★★★★☆</cite></blockquote>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
