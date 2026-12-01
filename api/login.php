<?php
// POST login.php · Inicia sesión.
require __DIR__ . '/comun.php';
exigir_metodo('POST');

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

$st = $pdo->prepare('SELECT id, password_hash, activo FROM usuarios WHERE email = :e');
$st->execute(['e' => $email]);
$u = $st->fetch(PDO::FETCH_ASSOC);

if (!$u || !password_verify($password, $u['password_hash'])) error_api('Email o contraseña incorrectos.', 401);
if ((int)$u['activo'] !== 1) error_api('Esta cuenta está dada de baja.', 403);

session_regenerate_id(true);
$_SESSION['usuario_id'] = (int)$u['id'];
responder(['tiene_pareja' => pareja_de((int)$u['id']) !== null]);
