<?php
// GET saldos.php · Saldo de cada persona (briefing, regla 3):
// saldo inicial + recargas − eventos suyos que restan + eventos de su pareja que suman.
require __DIR__ . '/comun.php';
exigir_metodo('GET');
$pareja = exigir_pareja();

// Eventos no anulados de los dos (los de uno pueden sumar al otro)
$st = $pdo->prepare('SELECT usuario_id, coste, efecto, anulado FROM eventos WHERE usuario_id IN (:a, :b) AND anulado = 0');
$st->execute(['a' => $pareja[0], 'b' => $pareja[1]]);
$eventos = $st->fetchAll(PDO::FETCH_ASSOC);

$saldos = [];
foreach ($pareja as $id) {
    $u = usuario_por_id($id);
    $saldo = (float)($u['saldo_inicial'] ?? 0);

    $st = $pdo->prepare('SELECT COALESCE(SUM(importe), 0) FROM recargas WHERE usuario_id = :u');
    $st->execute(['u' => $id]);
    $saldo += (float)$st->fetchColumn();

    foreach ($eventos as $e) {
        $saldo += Evento::aplicarEfecto($e, $id, $id === $pareja[0] ? $pareja[1] : $pareja[0]);
    }

    $saldos[] = ['usuario_id' => $id, 'nombre' => $u['nombre'], 'saldo' => round($saldo, 2)];
}
responder(['saldos' => $saldos]);
