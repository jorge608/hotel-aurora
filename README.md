# Hotel Aurora – Sistema de reservas de hotel

Proyecto en **PHP + MySQL/MariaDB + HTML + CSS + JavaScript** (sin frameworks).

## Instalación (XAMPP o Laragon)

1. Copia la carpeta `hotel_aurora` en:
   - XAMPP: `C:\xampp\htdocs\`
   - Laragon: `C:\laragon\www\`
2. Inicia Apache y MySQL.
3. Abre **phpMyAdmin** → pestaña *Importar* → selecciona `database/schema.sql` → *Continuar*.
   (Crea la base `hotel_aurora`, las tablas y los datos de ejemplo.)
4. Revisa `config/database.php` (por defecto: usuario `root`, sin contraseña).
5. Abre `http://localhost/hotel_aurora/`

**Cuenta de prueba:** `cliente@hotelaurora.com` / `Demo1234`
(o crea tu propia cuenta desde *Registrarse*).

## Funciones

| Módulo | Descripción |
|---|---|
| Inicio (`index.php`) | Header con el nombre del hotel, slider de imágenes, habitaciones con precios, servicios, extras, platos destacados, galería y opiniones |
| Registro / Login / Logout | Contraseñas con `password_hash`, protección CSRF, sesión regenerada al entrar |
| Habitaciones (`dashboard.php`) | Búsqueda por fechas, huéspedes y tipo; muestra disponibles y ocupadas |
| Reservar (`reservar.php`) | Datos del titular, servicios extra, método de pago, solicitudes; **total calculado en vivo**; control de doble reserva con transacción |
| Restaurante (`restaurante.php`) | Carta **dinámica** (JS + `api/platos.php`): filtro por categoría, buscador y favoritos; reserva de mesa |
| Bar (`bar.php`) | Carta de bebidas con filtro y reserva de mesa (barra, terraza o salón privado) |
| Mis reservas (`mis_reservas.php`) | Historial de habitaciones, restaurante y bar, con cancelación |

## Estructura

```
hotel_aurora/
├── index.php  login.php  registro.php  logout.php
├── dashboard.php  reservar.php  mis_reservas.php
├── restaurante.php  bar.php
├── api/platos.php            ← JSON de la carta
├── config/database.php      ← conexión y nombre del hotel
├── database/schema.sql      ← tablas + datos de ejemplo
├── includes/                ← header, footer y funciones
└── assets/ css/ js/ img/
```

## Cambiar las imágenes por fotos reales

Las imágenes incluidas son ilustraciones SVG. Para usar fotos reales, copia tus archivos en
`assets/img/` con **el mismo nombre base** y extensión `.jpg`, `.png` o `.webp`
(tienen prioridad sobre el `.svg`):

`paisaje1`, `paisaje2`, `fachada`, `piscina`, `restaurante`, `bar`, `spa`,
`hab-simple`, `hab-doble`, `hab-suite`, `hab-familiar`

Ejemplo: `assets/img/fachada.jpg` reemplaza automáticamente a `fachada.svg`.

## Personalización rápida

- Nombre, lema y moneda: `config/database.php` (`HOTEL_NOMBRE`, `HOTEL_LEMA`, `MONEDA`).
- Habitaciones, precios, platos y extras: se editan en las tablas `habitaciones`, `servicios_extra`, `platos` y `bar_productos` desde phpMyAdmin.
- Colores: variables `:root` al inicio de `assets/css/style.css`.

## Notas

- El pago se simula (no se piden datos de tarjeta en línea): se elige el método y se paga en el hotel.
- Una habitación solo se puede cancelar antes de la fecha de entrada.
- Las fuentes (Poppins y Playfair Display) se cargan desde Google Fonts; sin internet se usan fuentes del sistema.
