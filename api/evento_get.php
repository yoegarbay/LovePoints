<?php
// GET evento_get.php?id= · Un evento de la pareja.
require __DIR__ . '/comun.php';
exigir_metodo('GET');
$pareja = exigir_pareja();

responder(['evento' => evento_de_la_pareja((int)($_GET['id'] ?? 0), $pareja)]);
