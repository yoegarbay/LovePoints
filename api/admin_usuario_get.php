<?php
// GET admin_usuario_get.php?id= · Un usuario (solo superadmin).
require __DIR__ . '/comun.php';
exigir_metodo('GET');
exigir_superadmin();

$u = usuario_por_id((int)($_GET['id'] ?? 0));
if (!$u) error_api('No encuentro ese usuario.', 404);
responder(['usuario' => numeros($u, ['id', 'activo'], ['saldo_inicial'])]);
