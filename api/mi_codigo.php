<?php
// GET mi_codigo.php · Código del usuario con sesión.
require __DIR__ . '/comun.php';
exigir_metodo('GET');

$u = usuario_por_id(exigir_sesion());
if (!$u) error_api('Usuario no encontrado.', 404);
responder(['codigo' => $u['codigo']]);
