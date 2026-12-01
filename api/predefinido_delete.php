<?php
// POST predefinido_delete.php · Borra un predefinido propio.
// Los eventos que lo usaban se quedan, pero sin predefinido_id.
require __DIR__ . '/comun.php';
exigir_metodo('POST');
[$yo] = exigir_pareja();

$id = (int)($_POST['id'] ?? 0);
$st = $pdo->prepare('SELECT COUNT(*) FROM predefinidos WHERE id = :id AND usuario_id = :u');
$st->execute(['id' => $id, 'u' => $yo]);
if ($st->fetchColumn() == 0) error_api('No encuentro ese predefinido.', 404);

$pdo->prepare('UPDATE eventos SET predefinido_id = NULL WHERE predefinido_id = :id')->execute(['id' => $id]);
$pdo->prepare('DELETE FROM predefinidos WHERE id = :id AND usuario_id = :u')->execute(['id' => $id, 'u' => $yo]);
responder();
