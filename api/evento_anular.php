<?php
// POST evento_anular.php · Anula un evento (se queda en el historial, pero no cuenta).
require __DIR__ . '/comun.php';
exigir_metodo('POST');
$pareja = exigir_pareja();

$id = (int)($_POST['id'] ?? 0);
evento_de_la_pareja($id, $pareja); // 404 si no es de la pareja
$pdo->prepare('UPDATE eventos SET anulado = 1 WHERE id = :id')->execute(['id' => $id]);
responder();
