<?php
// POST register.php · Crea la cuenta, genera el código y deja la sesión iniciada.
require __DIR__ . '/comun.php';
exigir_metodo('POST');

$nombre = texto_obligatorio('nombre', 'El nombre es obligatorio.');
$email = trim($_POST['email'] ?? '');
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) error_api('El email no es válido.');
$password = password_valida($_POST['password'] ?? '');
$saldo = opcional('saldo_inicial');
if ($saldo !== null && !is_numeric($saldo)) error_api('El saldo inicial tiene que ser un número.');
if (email_ocupado($email)) error_api('Ya existe una cuenta con ese email.', 409);

$codigo = generar_codigo();
$st = $pdo->prepare('INSERT INTO usuarios (nombre, email, password_hash, codigo, rol, saldo_inicial, activo)
                     VALUES (:n, :e, :p, :c, \'usuario\', :s, 1)');
$st->execute([
    'n' => $nombre, 'e' => $email, 'p' => password_hash($password, PASSWORD_DEFAULT),
    'c' => $codigo, 's' => $saldo
]);

$_SESSION['usuario_id'] = (int)$pdo->lastInsertId();
responder(['codigo' => $codigo], 201);
