<?php
// POST admin_usuario_create.php · Alta de usuario (solo superadmin).
require __DIR__ . '/comun.php';
exigir_metodo('POST');
exigir_superadmin();

$nombre = texto_obligatorio('nombre', 'El nombre es obligatorio.');
$email = trim($_POST['email'] ?? '');
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) error_api('El email no es válido.');
$password = password_valida($_POST['password'] ?? '');
$rol = $_POST['rol'] ?? 'usuario';
if (!in_array($rol, ['usuario', 'superadmin'], true)) error_api('Rol no válido.');
if (email_ocupado($email)) error_api('Ya existe una cuenta con ese email.', 409);

$st = $pdo->prepare('INSERT INTO usuarios (nombre, email, password_hash, codigo, rol, activo)
                     VALUES (:n, :e, :p, :c, :r, 1)');
$st->execute([
    'n' => $nombre, 'e' => $email, 'p' => password_hash($password, PASSWORD_DEFAULT),
    'c' => generar_codigo(), 'r' => $rol
]);
responder(['id' => (int)$pdo->lastInsertId()], 201);
