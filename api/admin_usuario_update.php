<?php
// POST admin_usuario_update.php · Edita un usuario (solo superadmin). password vacía = no cambiarla.
require __DIR__ . '/comun.php';
exigir_metodo('POST');
exigir_superadmin();

$id = (int)($_POST['id'] ?? 0);
if (!usuario_por_id($id)) error_api('No encuentro ese usuario.', 404);
$nombre = texto_obligatorio('nombre', 'El nombre es obligatorio.');
$email = trim($_POST['email'] ?? '');
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) error_api('El email no es válido.');
$rol = $_POST['rol'] ?? 'usuario';
if (!in_array($rol, ['usuario', 'superadmin'], true)) error_api('Rol no válido.');
if (email_ocupado($email, $id)) error_api('Ya existe otra cuenta con ese email.', 409);

$st = $pdo->prepare('UPDATE usuarios SET nombre = :n, email = :e, rol = :r WHERE id = :id');
$st->execute(['n' => $nombre, 'e' => $email, 'r' => $rol, 'id' => $id]);

$password = $_POST['password'] ?? '';
if ($password !== '') {
    $st = $pdo->prepare('UPDATE usuarios SET password_hash = :p WHERE id = :id');
    $st->execute(['p' => password_hash(password_valida($password), PASSWORD_DEFAULT), 'id' => $id]);
}
responder();
