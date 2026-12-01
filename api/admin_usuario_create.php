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

$user = new User();
$nuevo = $user->create($nombre, $email, $password);   // hash y código ABC1234
if ($rol !== 'usuario') $user->update($nuevo['id'], ['rol' => $rol]);
responder(['id' => $nuevo['id']], 201);
