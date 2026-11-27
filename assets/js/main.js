/* Hotel Aurora - interacciones del cliente */
(function () {
    'use strict';
    const $  = (s, c = document) => c.querySelector(s);
    const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));
    const money = n => (window.APP ? APP.moneda : 'S/') + ' ' + Number(n).toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const addDays = (iso, n) => { const d = new Date(iso + 'T00:00:00'); d.setDate(d.getDate() + n); return d.toISOString().slice(0, 10); };

    /* ---------- Header ---------- */
    const header = $('#header');
    const onScroll = () => header && header.classList.toggle('scrolled', window.scrollY > 40);
    onScroll(); window.addEventListener('scroll', onScroll, { passive: true });

    const toggle = $('#navToggle'), nav = $('#mainNav');
    if (toggle && nav) {
        toggle.addEventListener('click', () => {
            const open = nav.classList.toggle('open');
            toggle.setAttribute('aria-expanded', open);
        });
        $$('a', nav).forEach(a => a.addEventListener('click', () => nav.classList.remove('open')));
    }

    /* ---------- Alertas ---------- */
    $$('.alert-close').forEach(b => b.addEventListener('click', () => b.closest('.alert').remove()));
    setTimeout(() => $$('.flash-wrap .alert-ok').forEach(a => a.remove()), 7000);

    /* ---------- Mostrar/ocultar contraseña ---------- */
    $$('.pass-toggle').forEach(btn => btn.addEventListener('click', () => {
        const input = document.getElementById(btn.dataset.target);
        if (input) input.type = input.type === 'password' ? 'text' : 'password';
    }));

    /* ---------- Confirmaciones ---------- */
    $$('form[data-confirm]').forEach(f => f.addEventListener('submit', e => {
        if (!confirm(f.dataset.confirm)) e.preventDefault();
    }));

    /* ---------- Slider del inicio ---------- */
    const slides = $$('.hero .slide'), dotsBox = $('#sliderDots');
    if (slides.length > 1 && dotsBox) {
        let i = 0, timer;
        const dots = slides.map((_, n) => {
            const d = document.createElement('button');
            d.setAttribute('aria-label', 'Imagen ' + (n + 1));
            d.addEventListener('click', () => { go(n); restart(); });
            dotsBox.appendChild(d); return d;
        });
        const go = n => {
            slides[i].classList.remove('active'); dots[i].classList.remove('active');
            i = (n + slides.length) % slides.length;
            slides[i].classList.add('active'); dots[i].classList.add('active');
        };
        const restart = () => { clearInterval(timer); timer = setInterval(() => go(i + 1), 5500); };
        dots[0].classList.add('active'); restart();
    }

    /* ---------- Fechas enlazadas (entrada -> salida) ---------- */
    const ent = $('#entrada'), sal = $('#salida');
    if (ent && sal) {
        const sync = () => {
            if (!ent.value) return;
            const min = addDays(ent.value, 1);
            sal.min = min;
            if (!sal.value || sal.value < min) sal.value = min;
        };
        ent.addEventListener('change', () => { sync(); recalc(); });
        sal.addEventListener('change', recalc);
        sync();
    }

    /* ---------- Resumen de reserva en vivo ---------- */
    const formRes = $('#formReserva');
    function recalc() {
        if (!formRes || !ent || !sal) return;
        const precio = parseFloat(formRes.dataset.precio);
        const noches = Math.round((new Date(sal.value) - new Date(ent.value)) / 86400000);
        const valido = Number.isFinite(noches) && noches > 0;
        let extras = 0;
        if (valido) {
            $$('input[name="extras[]"]:checked', formRes).forEach(c => {
                const p = parseFloat(c.dataset.precio);
                extras += c.dataset.cobro === 'por_noche' ? p * noches : p;
            });
        }
        const hab = valido ? precio * noches : 0;
        $('#sumNoches').textContent = valido ? noches : '—';
        $('#sumHab').textContent    = valido ? money(hab) : '—';
        $('#sumExtras').textContent = valido ? money(extras) : '—';
        $('#sumTotal').textContent  = valido ? money(hab + extras) : '—';
    }
    if (formRes) {
        formRes.addEventListener('change', recalc);
        recalc();
    }

    /* ---------- Registro: coincidencia de contraseñas ---------- */
    const p1 = $('#pass'), p2 = $('#pass2'), hint = $('#passHint');
    if (p1 && p2 && hint) {
        const check = () => {
            const fuerte = p1.value.length >= 8 && /[A-Za-z]/.test(p1.value) && /\d/.test(p1.value);
            hint.textContent = fuerte ? '✓ Contraseña válida' : 'Mínimo 8 caracteres, con letras y números.';
            hint.style.color = fuerte ? '#2e7d32' : '';
            p2.setCustomValidity(p2.value && p1.value !== p2.value ? 'Las contraseñas no coinciden' : '');
            p2.style.borderColor = p2.value && p1.value !== p2.value ? '#c62828' : '';
        };
        p1.addEventListener('input', check); p2.addEventListener('input', check);
    }

    /* ---------- Bar: filtro por categoría ---------- */
    const barTabs = $('#barTabs');
    if (barTabs) {
        barTabs.addEventListener('click', e => {
            const t = e.target.closest('.tab'); if (!t) return;
            $$('.tab', barTabs).forEach(x => x.classList.toggle('active', x === t));
            $$('#barGrid .dish-card').forEach(c => { c.hidden = t.dataset.cat !== '' && c.dataset.cat !== t.dataset.cat; });
        });
    }

    /* ---------- Restaurante: carta dinámica (fetch a api/platos.php) ---------- */
    const grid = $('#platoGrid');
    if (grid) {
        const tabs = $('#platoTabs'), buscar = $('#platoBuscar'), pop = $('#platoPopular'), cont = $('#platoContador');
        let cat = '', ctrl, deb;

        const render = data => {
            grid.setAttribute('aria-busy', 'false');
            cont.textContent = data.total + (data.total === 1 ? ' plato encontrado' : ' platos encontrados');
            if (!data.platos.length) { grid.innerHTML = '<div class="empty">No encontramos platos con esos criterios.</div>'; return; }
            let html = '', actual = '';
            data.platos.forEach(p => {
                if (!cat && p.categoria !== actual) { actual = p.categoria; html += '<h3 class="dish-cat">' + esc(actual) + '</h3>'; }
                html += '<div class="dish-card">' +
                    (p.popular ? '<span class="star" title="Favorito de la casa">⭐ Favorito</span>' : '') +
                    '<div class="dish-icon">' + esc(p.icono) + '</div>' +
                    '<h4>' + esc(p.nombre) + '</h4><p>' + esc(p.descripcion) + '</p>' +
                    '<strong>' + money(p.precio) + '</strong></div>';
            });
            grid.innerHTML = html;
        };

        const cargar = () => {
            if (ctrl) ctrl.abort(); ctrl = new AbortController();
            const qs = new URLSearchParams({ categoria: cat, q: buscar.value.trim(), popular: pop.checked ? '1' : '0' });
            grid.setAttribute('aria-busy', 'true');
            fetch(APP.base + '/api/platos.php?' + qs, { signal: ctrl.signal })
                .then(r => { if (!r.ok) throw new Error(); return r.json(); })
                .then(render)
                .catch(err => { if (err.name !== 'AbortError') grid.innerHTML = '<div class="empty">No se pudo cargar la carta. Intenta nuevamente.</div>'; });
        };

        tabs.addEventListener('click', e => {
            const t = e.target.closest('.tab'); if (!t) return;
            $$('.tab', tabs).forEach(x => x.classList.toggle('active', x === t));
            cat = t.dataset.cat; cargar();
        });
        buscar.addEventListener('input', () => { clearTimeout(deb); deb = setTimeout(cargar, 250); });
        pop.addEventListener('change', cargar);
        cargar();
    }
})();
