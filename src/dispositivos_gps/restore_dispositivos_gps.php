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
Archivo para procesar la restauración de dispositivos GPS
@alexndrcastt
*/

if (!defined('VALIDAR_JWT_MANUAL')) define('VALIDAR_JWT_MANUAL', true);
require_once __DIR__ . '/../validar_jwt.php';
validarTokenJWT(['admin']);

include_once "../base_de_datos.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_dispositivo'])) {
    $id_dispositivo = (int) $_POST['id_dispositivo'];
    if ($id_dispositivo <= 0) {
        header("Location: listar_dispositivos_gps.php?error_restore=1&msg=" . urlencode("ID de dispositivo inválido"));
        exit();
    }

    $sentencia = $base_de_datos->prepare("SELECT fun_restore_dispositivos_gps(?);");
    $resultado = $sentencia->execute([$id_dispositivo]);

    if ($resultado) {
        header("Location: listar_dispositivos_gps.php?restaurado=1");
    } else {
        header("Location: listar_dispositivos_gps.php?error_restore=1");
    }
    exit();
}

header("Location: listar_dispositivos_gps.php");
