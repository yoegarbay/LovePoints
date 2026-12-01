<?php
// POST evento_update.php · Edita un evento de la pareja (no anulado).
require __DIR__ . '/comun.php';
exigir_metodo('POST');
$pareja = exigir_pareja();

$id = (int)($_POST['id'] ?? 0);
$evento = evento_de_la_pareja($id, $pareja);
if ($evento['anulado'] === 1) error_api('Un evento anulado no se puede editar.', 409);
require __DIR__ . '/_evento_datos.php';

$st = $pdo->prepare('UPDATE eventos SET usuario_id = :u, predefinido_id = :p, nombre = :n, fecha = :f, coste = :c, efecto = :e
                     WHERE id = :id');
$st->execute([
    'u' => $usuario_id, 'p' => $predefinido_id, 'n' => $nombre,
    'f' => $fecha, 'c' => $coste, 'e' => $efecto, 'id' => $id
]);
responder();
