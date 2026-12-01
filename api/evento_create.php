<?php
// POST evento_create.php · Crea un evento (resta o suma) para una persona de la pareja.
require __DIR__ . '/comun.php';
exigir_metodo('POST');
$pareja = exigir_pareja();
require __DIR__ . '/_evento_datos.php';

$st = $pdo->prepare('INSERT INTO eventos (usuario_id, registrado_por_id, predefinido_id, nombre, fecha, coste, efecto, anulado)
                     VALUES (:u, :r, :p, :n, :f, :c, :e, 0)');
$st->execute([
    'u' => $usuario_id, 'r' => $pareja[0], 'p' => $predefinido_id,
    'n' => $nombre, 'f' => $fecha, 'c' => $coste, 'e' => $efecto
]);
responder(['id' => (int)$pdo->lastInsertId()], 201);
