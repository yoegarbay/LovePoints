<?php
// GET admin_usuarios_list.php · Todos los usuarios con su pareja (solo superadmin).
require __DIR__ . '/comun.php';
exigir_metodo('GET');
exigir_superadmin();

$st = $pdo->query('SELECT id, nombre, email, codigo, rol, activo FROM usuarios ORDER BY nombre');
$lista = [];
foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $u) {
    $otro = pareja_de((int)$u['id']);
    $u['pareja_nombre'] = $otro !== null ? usuario_por_id($otro)['nombre'] : null;
    $lista[] = numeros($u, ['id', 'activo']);
}
responder(['usuarios' => $lista]);
