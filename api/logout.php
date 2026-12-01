<?php
// POST logout.php · Cierra la sesión.
require __DIR__ . '/comun.php';
exigir_metodo('POST');

$_SESSION = [];
session_destroy();
responder();
