<?php
/**
 * comun.php · Funciones que usan todos los endpoints de /api.
 * Contrato: docs/CONTRATO-API.md
 *  - POST como formulario ($_POST), GET con parámetros ($_GET).
 *  - Respuesta JSON: { ok: true, ... } o { ok: false, error: "..." } + código HTTP.
 */

session_start();
header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/../config/database.php';
/** @var PDO $pdo */
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

/** Responde { ok: true, ...datos } y termina. */
function responder(array $datos = [], int $codigo = 200): void {
    http_response_code($codigo);
    echo json_encode(['ok' => true] + $datos, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Responde { ok: false, error } y termina. */
function error_api(string $mensaje, int $codigo = 400): void {
    http_response_code($codigo);
    echo json_encode(['ok' => false, 'error' => $mensaje], JSON_UNESCAPED_UNICODE);
    exit;
}

/** Comprueba el método HTTP (GET o POST). */
function exigir_metodo(string $metodo): void {
    if ($_SERVER['REQUEST_METHOD'] !== $metodo) error_api('Método no permitido.', 405);
}

/** Id del usuario con sesión; si no hay sesión, error 401. */
function exigir_sesion(): int {
    if (empty($_SESSION['usuario_id'])) error_api('Tienes que iniciar sesión.', 401);
    return (int)$_SESSION['usuario_id'];
}

/** Datos públicos de un usuario (sin la contraseña), o null. */
function usuario_por_id(int $id): ?array {
    global $pdo;
    $st = $pdo->prepare('SELECT id, nombre, email, codigo, rol, saldo_inicial, activo FROM usuarios WHERE id = :id');
    $st->execute(['id' => $id]);
    $u = $st->fetch(PDO::FETCH_ASSOC);
    return $u ?: null;
}

/** Id de la pareja de un usuario, o null si no tiene. */
function pareja_de(int $id): ?int {
    global $pdo;
    $st = $pdo->prepare('SELECT usuario_1_id, usuario_2_id FROM parejas WHERE usuario_1_id = :a OR usuario_2_id = :b');
    $st->execute(['a' => $id, 'b' => $id]);
    $p = $st->fetch(PDO::FETCH_ASSOC);
    if (!$p) return null;
    return (int)$p['usuario_1_id'] === $id ? (int)$p['usuario_2_id'] : (int)$p['usuario_1_id'];
}

/** Exige sesión y pareja. Devuelve [yo, mi pareja]. */
function exigir_pareja(): array {
    $yo = exigir_sesion();
    $otro = pareja_de($yo);
    if ($otro === null) error_api('Primero tienes que vincular a tu pareja.', 403);
    return [$yo, $otro];
}

/** Exige sesión de superadmin. */
function exigir_superadmin(): int {
    $yo = exigir_sesion();
    $u = usuario_por_id($yo);
    if (!$u || $u['rol'] !== 'superadmin') error_api('Solo el administrador puede hacer esto.', 403);
    return $yo;
}

/** Texto obligatorio de $_POST (sin espacios a los lados). */
function texto_obligatorio(string $campo, string $mensaje): string {
    $v = trim($_POST[$campo] ?? '');
    if ($v === '') error_api($mensaje);
    return $v;
}

/** Número mayor que 0 de $_POST. */
function numero_positivo(string $campo): float {
    $v = $_POST[$campo] ?? '';
    if (!is_numeric($v) || (float)$v <= 0) error_api('Los puntos tienen que ser un número mayor que 0.');
    return round((float)$v, 2);
}

/** Fecha AAAA-MM-DD válida. */
function fecha_valida(string $v): string {
    $d = DateTime::createFromFormat('Y-m-d', $v);
    if (!$d || $d->format('Y-m-d') !== $v) error_api('La fecha no es válida.');
    return $v;
}

/** efecto: solo "resta" o "suma". */
function efecto_valido(string $v): string {
    if (!in_array($v, ['resta', 'suma'], true)) error_api('El efecto tiene que ser «resta» o «suma».');
    return $v;
}

/** Contraseña: mínimo 4 caracteres y 1 mayúscula. */
function password_valida(string $v): string {
    if (strlen($v) < 4 || !preg_match('/[A-Z]/', $v)) {
        error_api('La contraseña necesita mínimo 4 caracteres y 1 mayúscula.');
    }
    return $v;
}

/** Campo opcional: "" -> null. */
function opcional(string $campo): ?string {
    $v = trim($_POST[$campo] ?? '');
    return $v === '' ? null : $v;
}

/**
 * EFECTO DE UN EVENTO (única función con esta lógica):
 * "suma" añade los puntos a la persona; "resta" se los quita.
 */
function efecto_con_signo(string $efecto, float $coste): float {
    return $efecto === 'suma' ? $coste : -$coste;
}

/** Genera un código único: 3 letras mayúsculas + 4 dígitos (p. ej. ABC1234). */
function generar_codigo(): string {
    global $pdo;
    $letras = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    do {
        $codigo = '';
        for ($i = 0; $i < 3; $i++) $codigo .= $letras[random_int(0, 25)];
        $codigo .= str_pad((string)random_int(0, 9999), 4, '0', STR_PAD_LEFT);
        $st = $pdo->prepare('SELECT COUNT(*) FROM usuarios WHERE codigo = :c');
        $st->execute(['c' => $codigo]);
    } while ($st->fetchColumn() > 0); // si ya existe, se repite
    return $codigo;
}

/** ¿Existe ya ese email? (opcionalmente sin contar a un usuario) */
function email_ocupado(string $email, int $excepto = 0): bool {
    global $pdo;
    $st = $pdo->prepare('SELECT COUNT(*) FROM usuarios WHERE email = :e AND id <> :id');
    $st->execute(['e' => $email, 'id' => $excepto]);
    return $st->fetchColumn() > 0;
}

/** Convierte los números de una fila a int/float para el JSON. */
function numeros(array $fila, array $enteros = [], array $decimales = []): array {
    foreach ($enteros as $c) if (array_key_exists($c, $fila) && $fila[$c] !== null) $fila[$c] = (int)$fila[$c];
    foreach ($decimales as $c) if (array_key_exists($c, $fila) && $fila[$c] !== null) $fila[$c] = (float)$fila[$c];
    return $fila;
}

/** Evento de la pareja por id (con usuario_nombre), o error 404. */
function evento_de_la_pareja(int $id, array $pareja): array {
    global $pdo;
    $st = $pdo->prepare('SELECT e.id, e.usuario_id, u.nombre AS usuario_nombre, e.registrado_por_id, e.predefinido_id,
                                e.nombre, e.fecha, e.coste, e.efecto, e.anulado
                         FROM eventos e JOIN usuarios u ON u.id = e.usuario_id
                         WHERE e.id = :id AND e.usuario_id IN (:a, :b)');
    $st->execute(['id' => $id, 'a' => $pareja[0], 'b' => $pareja[1]]);
    $e = $st->fetch(PDO::FETCH_ASSOC);
    if (!$e) error_api('No encuentro ese evento.', 404);
    return numeros($e, ['id', 'usuario_id', 'registrado_por_id', 'predefinido_id', 'anulado'], ['coste']);
}
