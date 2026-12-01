<?php
// POST recarga_create.php · Suma puntos a una persona de la pareja.
require __DIR__ . '/comun.php';
exigir_metodo('POST');
$pareja = exigir_pareja();

$usuario_id = (int)($_POST['usuario_id'] ?? 0);
if (!in_array($usuario_id, $pareja, true)) error_api('Elige a una persona de la pareja.');
$importe = numero_positivo('importe');
$fecha = fecha_valida($_POST['fecha'] ?? '');
$motivo = opcional('motivo');

$st = $pdo->prepare('INSERT INTO recargas (usuario_id, importe, fecha, motivo) VALUES (:u, :i, :f, :m)');
$st->execute(['u' => $usuario_id, 'i' => $importe, 'f' => $fecha, 'm' => $motivo]);
responder(['id' => (int)$pdo->lastInsertId()], 201);
