<?php
if (!function_exists('exigir_pareja')) exit; // no se puede abrir directamente
// Lee y valida los campos de un evento (lo usan evento_create y evento_update).
$pareja = $pareja ?? exigir_pareja();

$usuario_id = (int)($_POST['usuario_id'] ?? 0);
if (!in_array($usuario_id, $pareja, true)) error_api('Elige a una persona de la pareja.');
$nombre = texto_obligatorio('nombre', 'El nombre es obligatorio.');
$coste = numero_positivo('coste');
$fecha = fecha_valida($_POST['fecha'] ?? '');
$efecto = efecto_valido($_POST['efecto'] ?? '');

// predefinido_id: opcional, y tiene que ser del usuario con sesión
$predefinido_id = opcional('predefinido_id');
if ($predefinido_id !== null) {
    $st = $pdo->prepare('SELECT COUNT(*) FROM predefinidos WHERE id = :id AND usuario_id = :u');
    $st->execute(['id' => (int)$predefinido_id, 'u' => $pareja[0]]);
    $predefinido_id = $st->fetchColumn() > 0 ? (int)$predefinido_id : null;
}
