<?php
// POST register.php · Crea la cuenta (clase User: hash y código único ABC1234)
// y deja la sesión iniciada.
require __DIR__ . '/comun.php';
exigir_metodo('POST');

$nombre = texto_obligatorio('nombre', 'El nombre es obligatorio.');
$email = trim($_POST['email'] ?? '');
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) error_api('El email no es válido.');
$password = password_valida($_POST['password'] ?? '');
$saldo = opcional('saldo_inicial');
if ($saldo !== null && !is_numeric($saldo)) error_api('El saldo inicial tiene que ser un número.');

$user = new User();
if ($user->getByEmail($email)) error_api('Ya existe una cuenta con ese email.', 409);

$nuevo = $user->create($nombre, $email, $password);   // ['id' => ..., 'codigo' => ...]
if ($saldo !== null) $user->update($nuevo['id'], ['saldo_inicial' => $saldo]);

$_SESSION['usuario_id'] = $nuevo['id'];
responder(['codigo' => $nuevo['codigo']], 201);
