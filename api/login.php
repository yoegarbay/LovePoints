<?php
// POST login.php · Inicia sesión (clase User: getByEmail y verifyPassword).
require __DIR__ . '/comun.php';
exigir_metodo('POST');

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

$user = new User();
$u = $user->getByEmail($email);
if (!$u || !$user->verifyPassword($u, $password)) error_api('Email o contraseña incorrectos.', 401);
if ((int)$u['activo'] !== 1) error_api('Esta cuenta está dada de baja.', 403);

session_regenerate_id(true);
$_SESSION['usuario_id'] = (int)$u['id'];
responder(['tiene_pareja' => pareja_de((int)$u['id']) !== null]);
