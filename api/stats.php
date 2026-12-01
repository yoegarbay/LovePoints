<?php
// GET stats.php?granularidad=mes|trimestre|año&desde=&hasta=
// Puntos netos de cada persona por periodo (misma regla que el saldo, sin anulados):
// − eventos suyos que restan + eventos de su pareja que suman.
require __DIR__ . '/comun.php';
exigir_metodo('GET');
$pareja = exigir_pareja();

$gran = $_GET['granularidad'] ?? 'mes';
if (!in_array($gran, ['mes', 'trimestre', 'año'], true)) error_api('La granularidad tiene que ser mes, trimestre o año.');

$sql = 'SELECT usuario_id, fecha, coste, efecto, anulado FROM eventos WHERE usuario_id IN (:a, :b) AND anulado = 0';
$p = ['a' => $pareja[0], 'b' => $pareja[1]];
if (!empty($_GET['desde'])) { $sql .= ' AND fecha >= :desde'; $p['desde'] = fecha_valida($_GET['desde']); }
if (!empty($_GET['hasta'])) { $sql .= ' AND DATE(fecha) <= :hasta'; $p['hasta'] = fecha_valida($_GET['hasta']); }
$st = $pdo->prepare($sql);
$st->execute($p);

// Etiqueta del periodo: 2026-11 · 2026-T4 · 2026
$periodo = function (string $fecha) use ($gran): string {
    $a = substr($fecha, 0, 4);
    $m = (int)substr($fecha, 5, 2);
    if ($gran === 'año') return $a;
    if ($gran === 'trimestre') return $a . '-T' . (intdiv($m - 1, 3) + 1);
    return substr($fecha, 0, 7);
};

$totales = []; // [periodo][usuario_id] => puntos
foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $e) {
    $clave = $periodo(substr($e['fecha'], 0, 10));
    foreach ($pareja as $i => $id) {
        $otro = $pareja[1 - $i];
        $totales[$clave][$id] = ($totales[$clave][$id] ?? 0) + Evento::aplicarEfecto($e, $id, $otro);
    }
}
ksort($totales);
$periodos = array_map('strval', array_keys($totales)); // "2026" como texto, no número

$series = [];
foreach ($pareja as $id) {
    $series[] = [
        'usuario_id' => $id,
        'nombre' => usuario_por_id($id)['nombre'],
        'valores' => array_map(fn($k) => round($totales[$k][$id] ?? 0, 2), $periodos)
    ];
}
responder(['periodos' => $periodos, 'series' => $series]);
