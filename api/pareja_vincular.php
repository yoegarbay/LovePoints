<?php
// POST pareja_vincular.php · Vincula con la persona de ese código. Los dos deben estar sin pareja.
require __DIR__ . '/comun.php';
exigir_metodo('POST');
$yo = exigir_sesion();

$codigo = strtoupper(trim($_POST['codigo'] ?? ''));
if (!preg_match('/^[A-Z]{3}[0-9]{4}$/', $codigo)) error_api('El código son 3 letras y 4 números, por ejemplo ABC1234.');

$st = $pdo->prepare('SELECT id FROM usuarios WHERE codigo = :c AND activo = 1');
$st->execute(['c' => $codigo]);
$otro = $st->fetchColumn();

if (!$otro) error_api('No hay nadie con ese código.', 404);
$otro = (int)$otro;
if ($otro === $yo) error_api('Ese es tu propio código: pide el de tu pareja.');
if (pareja_de($yo) !== null) error_api('Ya tienes pareja vinculada.', 409);
if (pareja_de($otro) !== null) error_api('Esa persona ya tiene pareja.', 409);

$st = $pdo->prepare('INSERT INTO parejas (usuario_1_id, usuario_2_id) VALUES (:a, :b)');
$st->execute(['a' => $yo, 'b' => $otro]);
responder();
