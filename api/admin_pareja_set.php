<?php
// POST admin_pareja_set.php · Crea o corrige una pareja a mano (solo superadmin).
// Si alguno ya tenía pareja, esa pareja se deshace.
require __DIR__ . '/comun.php';
exigir_metodo('POST');
exigir_superadmin();

$a = (int)($_POST['usuario_1_id'] ?? 0);
$b = (int)($_POST['usuario_2_id'] ?? 0);
if ($a === $b) error_api('Tienen que ser dos personas distintas.');
foreach ([$a, $b] as $id) {
    $u = usuario_por_id($id);
    if (!$u) error_api('Alguno de los usuarios no existe.', 404);
    if ($u['rol'] === 'superadmin') error_api('Un superadmin no puede tener pareja.');
}

$st = $pdo->prepare('DELETE FROM parejas WHERE usuario_1_id IN (:a1, :b1) OR usuario_2_id IN (:a2, :b2)');
$st->execute(['a1' => $a, 'b1' => $b, 'a2' => $a, 'b2' => $b]);
$st = $pdo->prepare('INSERT INTO parejas (usuario_1_id, usuario_2_id) VALUES (:a, :b)');
$st->execute(['a' => $a, 'b' => $b]);
responder();
