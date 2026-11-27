<footer class="site-footer" id="contacto">
    <div class="container footer-grid">
        <div>
            <h3 class="footer-brand">✦ <?= e(HOTEL_NOMBRE) ?></h3>
            <p><?= e(HOTEL_LEMA) ?>. Hospitalidad, confort y sabores locales en el corazón de los Andes.</p>
        </div>
        <div>
            <h4>Contacto</h4>
            <ul>
                <li>📍 Av. Los Incas 123, Cusco, Perú</li>
                <li>📞 +51 84 123 456</li>
                <li>✉️ reservas@hotelaurora.com</li>
            </ul>
        </div>
        <div>
            <h4>Horarios</h4>
            <ul>
                <li>Check-in: 14:00</li>
                <li>Check-out: 12:00</li>
                <li>Restaurante: 07:00 - 23:00</li>
                <li>Bar: 17:00 - 01:00</li>
            </ul>
        </div>
    </div>
    <div class="footer-bottom">&copy; <?= date('Y') ?> <?= e(HOTEL_NOMBRE) ?>. Todos los derechos reservados.</div>
</footer>
<script>window.APP = { base: "<?= e(BASE_URL) ?>", moneda: "<?= e(MONEDA) ?>" };</script>
<script src="<?= url('assets/js/main.js') ?>"></script>
</body>
</html>
