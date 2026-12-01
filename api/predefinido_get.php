<?php
// GET predefinido_get.php?id= · Un predefinido propio.
require __DIR__ . '/comun.php';
exigir_metodo('GET');
[$yo] = exigir_pareja();

$st = $pdo->prepare('SELECT id, nombre, coste, efecto FROM predefinidos WHERE id = :id AND usuario_id = :u');
$st->execute(['id' => (int)($_GET['id'] ?? 0), 'u' => $yo]);
$p = $st->fetch(PDO::FETCH_ASSOC);
if (!$p) error_api('No encuentro ese predefinido.', 404);
responder(['predefinido' => numeros($p, ['id'], ['coste'])]);
