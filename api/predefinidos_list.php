<?php
// GET predefinidos_list.php · Predefinidos del usuario con sesión.
require __DIR__ . '/comun.php';
exigir_metodo('GET');
[$yo] = exigir_pareja();

$st = $pdo->prepare('SELECT id, nombre, coste, efecto FROM predefinidos WHERE usuario_id = :u ORDER BY nombre');
$st->execute(['u' => $yo]);
$lista = array_map(fn($p) => numeros($p, ['id'], ['coste']), $st->fetchAll(PDO::FETCH_ASSOC));
responder(['predefinidos' => $lista]);
