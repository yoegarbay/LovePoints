<?php
// POST recarga_delete.php · Borra una recarga de la pareja.
require __DIR__ . '/comun.php';
exigir_metodo('POST');
$pareja = exigir_pareja();

$st = $pdo->prepare('DELETE FROM recargas WHERE id = :id AND usuario_id IN (:a, :b)');
$st->execute(['id' => (int)($_POST['id'] ?? 0), 'a' => $pareja[0], 'b' => $pareja[1]]);
if ($st->rowCount() === 0) error_api('No encuentro esa recarga.', 404);
responder();
