<?php
// GET eventos_list.php · Eventos de la pareja con filtros:
// usuario, efecto, desde, hasta, nombre, anulado (sin él: solo no anulados; anulado=1: todos).
require __DIR__ . '/comun.php';
exigir_metodo('GET');
$pareja = exigir_pareja();

$sql = 'SELECT e.id, e.usuario_id, u.nombre AS usuario_nombre, e.registrado_por_id, e.predefinido_id,
               e.nombre, e.fecha, e.coste, e.efecto, e.anulado
        FROM eventos e JOIN usuarios u ON u.id = e.usuario_id
        WHERE e.usuario_id IN (:a, :b)';
$p = ['a' => $pareja[0], 'b' => $pareja[1]];

if (!empty($_GET['usuario'])) { $sql .= ' AND e.usuario_id = :usuario'; $p['usuario'] = (int)$_GET['usuario']; }
if (!empty($_GET['efecto']))  { $sql .= ' AND e.efecto = :efecto';      $p['efecto'] = efecto_valido($_GET['efecto']); }
if (!empty($_GET['desde']))   { $sql .= ' AND e.fecha >= :desde';       $p['desde'] = fecha_valida($_GET['desde']); }
if (!empty($_GET['hasta']))   { $sql .= ' AND DATE(e.fecha) <= :hasta';       $p['hasta'] = fecha_valida($_GET['hasta']); }
if (!empty($_GET['nombre']))  { $sql .= ' AND e.nombre LIKE :nombre';   $p['nombre'] = '%' . $_GET['nombre'] . '%'; }
if (($_GET['anulado'] ?? '') !== '1') { $sql .= ' AND e.anulado = 0'; }
$sql .= ' ORDER BY e.fecha DESC, e.id DESC';

$st = $pdo->prepare($sql);
$st->execute($p);
$lista = array_map(
    fn($e) => numeros($e, ['id', 'usuario_id', 'registrado_por_id', 'predefinido_id', 'anulado'], ['coste']),
    $st->fetchAll(PDO::FETCH_ASSOC)
);
responder(['eventos' => $lista]);
