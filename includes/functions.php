<?php
require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

/* ---------- Respaldo si la extensión mbstring no está activa ---------- */
if (!function_exists('mb_strlen')) {
    function mb_strlen($s, $enc = null) { return preg_match_all('/./us', (string)$s); }
}
if (!function_exists('mb_substr')) {
    function mb_substr($s, $start, $len = null, $enc = null) {
        preg_match_all('/./us', (string)$s, $m);
        return implode('', array_slice($m[0], $start, $len));
    }
}

/* ---------- Utilidades generales ---------- */
function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function url(string $path = ''): string { return BASE_URL . '/' . ltrim($path, '/'); }
function redirect(string $path): void { header('Location: ' . url($path)); exit; }
function money($n): string { return MONEDA . ' ' . number_format((float)$n, 2); }

/** Devuelve la imagen real (.jpg/.jpeg/.png/.webp) si existe en assets/img; si no, la ilustración .svg incluida. */
function img_url(string $base): string
{
    foreach (['jpg', 'jpeg', 'png', 'webp', 'svg'] as $ext) {
        if (is_file(__DIR__ . "/../assets/img/$base.$ext")) {
            return url("assets/img/$base.$ext");
        }
    }
    return url('assets/img/paisaje1.svg');
}

/* ---------- Mensajes flash ---------- */
function flash(string $tipo, string $mensaje): void { $_SESSION['flash'][] = ['tipo' => $tipo, 'msg' => $mensaje]; }
function get_flashes(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }

/* ---------- CSRF ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); }
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check(): void
{
    $ok = isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']);
    if (!$ok) { http_response_code(419); die('Sesión expirada o petición inválida. Vuelve atrás y recarga la página.'); }
}

/* ---------- Autenticación ---------- */
function esta_logueado(): bool { return !empty($_SESSION['usuario']); }
function usuario(): ?array { return $_SESSION['usuario'] ?? null; }
function require_login(): void
{
    if (!esta_logueado()) {
        flash('error', 'Inicia sesión para continuar.');
        $_SESSION['volver'] = $_SERVER['REQUEST_URI'] ?? '';
        redirect('login.php');
    }
}
function solo_invitados(): void { if (esta_logueado()) { redirect('dashboard.php'); } }

/* ---------- Reglas de negocio ---------- */
function fecha_valida(?string $f): bool
{
    if (!$f) return false;
    $d = DateTime::createFromFormat('Y-m-d', $f);
    return $d && $d->format('Y-m-d') === $f;
}
function calcular_noches(string $entrada, string $salida): int
{
    return (int)(new DateTime($entrada))->diff(new DateTime($salida))->format('%r%a');
}
function habitacion_disponible(int $habitacionId, string $entrada, string $salida): bool
{
    $st = db()->prepare("SELECT COUNT(*) FROM reservas
        WHERE habitacion_id = ? AND estado = 'confirmada' AND fecha_entrada < ? AND fecha_salida > ?");
    $st->execute([$habitacionId, $salida, $entrada]);
    return (int)$st->fetchColumn() === 0;
}
function etiqueta_estado(string $estado): string
{
    return '<span class="badge badge-' . e($estado) . '">' . ucfirst(e($estado)) . '</span>';
}
