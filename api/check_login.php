<?php
// GET check_login.php · ¿Hay sesión? ¿Tiene pareja? Datos del usuario.
require __DIR__ . '/comun.php';
exigir_metodo('GET');

$u = !empty($_SESSION['usuario_id']) ? usuario_por_id((int)$_SESSION['usuario_id']) : null;

// Sin sesión, o el usuario ya no existe / está de baja
if (!$u || (int)$u['activo'] !== 1) {
    responder(['sesion' => false, 'tiene_pareja' => false, 'usuario' => null]);
}

responder([
    'sesion' => true,
    'tiene_pareja' => pareja_de((int)$u['id']) !== null,
    'usuario' => [
        'id' => (int)$u['id'], 'nombre' => $u['nombre'], 'email' => $u['email'],
        'codigo' => $u['codigo'], 'rol' => $u['rol']
    ]
]);
