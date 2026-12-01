<?php
// GET recargas_list.php · Recargas de las dos personas de la pareja.
require __DIR__ . '/comun.php';
exigir_metodo('GET');
$pareja = exigir_pareja();

$st = $pdo->prepare('SELECT r.id, r.usuario_id, u.nombre AS usuario_nombre, r.importe, r.fecha, r.motivo
                     FROM recargas r JOIN usuarios u ON u.id = r.usuario_id
                     WHERE r.usuario_id IN (:a, :b)
                     ORDER BY r.fecha DESC, r.id DESC');
$st->execute(['a' => $pareja[0], 'b' => $pareja[1]]);
$lista = array_map(fn($r) => numeros($r, ['id', 'usuario_id'], ['importe']), $st->fetchAll(PDO::FETCH_ASSOC));
responder(['recargas' => $lista]);
