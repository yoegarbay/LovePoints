<?php
// POST predefinido_create.php · Crea un predefinido (nombre único por usuario).
require __DIR__ . '/comun.php';
exigir_metodo('POST');
[$yo] = exigir_pareja();

$nombre = texto_obligatorio('nombre', 'El nombre es obligatorio.');
$coste = numero_positivo('coste');
$efecto = efecto_valido($_POST['efecto'] ?? '');

$st = $pdo->prepare('SELECT COUNT(*) FROM predefinidos WHERE usuario_id = :u AND nombre = :n');
$st->execute(['u' => $yo, 'n' => $nombre]);
if ($st->fetchColumn() > 0) error_api('Ya tienes un predefinido con ese nombre.', 409);

$st = $pdo->prepare('INSERT INTO predefinidos (usuario_id, nombre, coste, efecto) VALUES (:u, :n, :c, :e)');
$st->execute(['u' => $yo, 'n' => $nombre, 'c' => $coste, 'e' => $efecto]);
responder(['id' => (int)$pdo->lastInsertId()], 201);
