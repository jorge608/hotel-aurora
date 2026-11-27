<?php
// Devuelve la carta del restaurante en JSON (con filtros opcionales).
require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json; charset=utf-8');

$cats = ['Entradas', 'Platos de fondo', 'Postres', 'Bebidas'];
$sql  = 'SELECT id, nombre, categoria, descripcion, precio, icono, popular FROM platos WHERE 1=1';
$par  = [];

$cat = $_GET['categoria'] ?? '';
if ($cat !== '' && in_array($cat, $cats, true)) { $sql .= ' AND categoria = ?'; $par[] = $cat; }

$q = trim($_GET['q'] ?? '');
if ($q !== '') {
    $like = '%' . str_replace(['%', '_'], ['\%', '\_'], mb_substr($q, 0, 50)) . '%';
    $sql .= ' AND (nombre LIKE ? OR descripcion LIKE ?)';
    array_push($par, $like, $like);
}
if (($_GET['popular'] ?? '') === '1') { $sql .= ' AND popular = 1'; }

$sql .= " ORDER BY FIELD(categoria,'Entradas','Platos de fondo','Postres','Bebidas'), nombre";
$st = db()->prepare($sql);
$st->execute($par);
$platos = array_map(function ($p) {
    $p['precio'] = (float)$p['precio']; $p['popular'] = (bool)$p['popular']; $p['id'] = (int)$p['id']; return $p;
}, $st->fetchAll());

echo json_encode(['categorias' => $cats, 'total' => count($platos), 'platos' => $platos], JSON_UNESCAPED_UNICODE);
