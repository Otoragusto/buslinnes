<?php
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
Archivo para procesar la restauración de seguros de bus
@alexndrcastt
*/

if (!defined('VALIDAR_JWT_MANUAL')) define('VALIDAR_JWT_MANUAL', true);
require_once __DIR__ . '/../validar_jwt.php';
validarTokenJWT(['admin', 'conductor']);

include_once "../base_de_datos.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_control'])) {
    $id_control_txt = trim((string) $_POST['id_control']);
    
    if (!preg_match('/^[0-9]+$/', $id_control_txt)) {
        header("Location: listar_seguro_bus.php?error_restore=1&msg=" . urlencode("id_control invalido"));
        exit();
    }
    $id_control = (int) $id_control_txt;

    if ($id_control <= 0) {
        header("Location: listar_seguro_bus.php?error_restore=1&msg=" . urlencode("id_control debe ser positivo"));
        exit();
    }

    $sentencia = $base_de_datos->prepare("SELECT fun_restore_seguro_bus(?);");
    $resultado = $sentencia->execute([$id_control]);
    
    if ($resultado) {
        header("Location: listar_seguro_bus.php?restaurado=1");
    } else {
        header("Location: listar_seguro_bus.php?error_restore=1");
    }
    exit();
}

header("Location: listar_seguro_bus.php");
