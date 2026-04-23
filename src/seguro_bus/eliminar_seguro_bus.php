<?php
header('Content-Type: text/html; charset=utf-8');

// === SEGURIDAD: Proteccion anti-scraping y CSRF ===
require_once __DIR__ . '/../../app/SecurityMiddleware.php';

SecurityMiddleware::protect([
    'csrf' => true,  // POST/PUT/DELETE requiere CSRF
    'rateLimit' => true,
    'origin' => true,
    'userAgent' => true,
    'securityHeaders' => true
]);
// === FIN SEGURIDAD ===

/*
CRUD con PostgreSQL y PHP
Elimina un seguro de bus por su ID
Autor: alexndrcastt
*/

if (!defined('VALIDAR_JWT_MANUAL')) define('VALIDAR_JWT_MANUAL', true);
require_once __DIR__ . '/../validar_jwt.php';
validarTokenJWT(['admin', 'conductor']);

if (!isset($_POST["id_control"])) {
    echo "No se especificó el seguro a eliminar";
    exit();
}

$id_control = (int) $_POST["id_control"];
if ($id_control <= 0) {
    header("Location: listar_seguro_bus.php?error_delete=1&msg=" . urlencode("id_control inválido"));
    exit();
}

include_once "../base_de_datos.php";

$sentencia = $base_de_datos->prepare("SELECT fun_softdelete_seguro_bus(?);");
$resultado = $sentencia->execute([$id_control]);

if ($resultado === true) {
    header("Location: listar_seguro_bus.php");
    exit();
} else {
    echo "Algo salió mal. Verifica que el seguro exista.";
    $error = $sentencia->errorInfo();
    echo "Error en la consulta: " . $error[2];
}
?>