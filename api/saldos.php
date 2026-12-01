<?php
// GET saldos.php · Saldo de cada persona: saldo inicial + recargas + efecto de los eventos no anulados.
require __DIR__ . '/comun.php';
exigir_metodo('GET');
$pareja = exigir_pareja();

$saldos = [];
foreach ($pareja as $id) {
    $u = usuario_por_id($id);
    $saldo = (float)($u['saldo_inicial'] ?? 0);

    $st = $pdo->prepare('SELECT COALESCE(SUM(importe), 0) FROM recargas WHERE usuario_id = :u');
    $st->execute(['u' => $id]);
    $saldo += (float)$st->fetchColumn();

    $st = $pdo->prepare('SELECT efecto, coste FROM eventos WHERE usuario_id = :u AND anulado = 0');
    $st->execute(['u' => $id]);
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $e) {
        $saldo += efecto_con_signo($e['efecto'], (float)$e['coste']);
    }

    $saldos[] = ['usuario_id' => $id, 'nombre' => $u['nombre'], 'saldo' => round($saldo, 2)];
}
responder(['saldos' => $saldos]);
