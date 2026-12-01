<?php
// GET pareja_estado.php · Datos de la otra persona de la pareja, o null.
require __DIR__ . '/comun.php';
exigir_metodo('GET');

$otro = pareja_de(exigir_sesion());
if ($otro === null) responder(['pareja' => null]);

$u = usuario_por_id($otro);
responder(['pareja' => ['id' => (int)$u['id'], 'nombre' => $u['nombre'], 'codigo' => $u['codigo']]]);
