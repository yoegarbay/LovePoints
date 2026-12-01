<?php
// POST predefinido_update.php · Edita un predefinido propio.
require __DIR__ . '/comun.php';
exigir_metodo('POST');
[$yo] = exigir_pareja();

$id = (int)($_POST['id'] ?? 0);
$nombre = texto_obligatorio('nombre', 'El nombre es obligatorio.');
$coste = numero_positivo('coste');
$efecto = efecto_valido($_POST['efecto'] ?? '');

$st = $pdo->prepare('SELECT COUNT(*) FROM predefinidos WHERE id = :id AND usuario_id = :u');
$st->execute(['id' => $id, 'u' => $yo]);
if ($st->fetchColumn() == 0) error_api('No encuentro ese predefinido.', 404);

$st = $pdo->prepare('SELECT COUNT(*) FROM predefinidos WHERE usuario_id = :u AND nombre = :n AND id <> :id');
$st->execute(['u' => $yo, 'n' => $nombre, 'id' => $id]);
if ($st->fetchColumn() > 0) error_api('Ya tienes un predefinido con ese nombre.', 409);

$st = $pdo->prepare('UPDATE predefinidos SET nombre = :n, coste = :c, efecto = :e WHERE id = :id AND usuario_id = :u');
$st->execute(['n' => $nombre, 'c' => $coste, 'e' => $efecto, 'id' => $id, 'u' => $yo]);
responder();
