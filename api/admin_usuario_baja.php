<?php
// POST admin_usuario_baja.php · Baja lógica (activo = 0). Solo superadmin.
require __DIR__ . '/comun.php';
exigir_metodo('POST');
$yo = exigir_superadmin();

$id = (int)($_POST['id'] ?? 0);
$u = usuario_por_id($id);
if (!$u) error_api('No encuentro ese usuario.', 404);
if ($id === $yo) error_api('No puedes darte de baja a ti mismo.', 409);

$pdo->prepare('UPDATE usuarios SET activo = 0 WHERE id = :id')->execute(['id' => $id]);
responder();
