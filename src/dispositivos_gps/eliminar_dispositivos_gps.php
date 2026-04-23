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
Elimina un dispositivo GPS por su ID
Autor: alexndrcastt
*/

if (!defined('VALIDAR_JWT_MANUAL')) define('VALIDAR_JWT_MANUAL', true);
require_once __DIR__ . '/../validar_jwt.php';
validarTokenJWT(['admin']);

if (!isset($_POST["id_dispositivo"])) {
    echo "No se especificó el dispositivo GPS a eliminar";
    exit();
}

$id_dispositivo = (int) $_POST["id_dispositivo"];
if ($id_dispositivo <= 0) {
    header("Location: listar_dispositivos_gps.php?error_delete=1&msg=" . urlencode("ID de dispositivo inválido"));
    exit();
}

include_once "../base_de_datos.php";

try {
    $sentencia = $base_de_datos->prepare("UPDATE tab_dispositivos_gps SET usr_delete = ?, fec_delete = CURRENT_TIMESTAMP WHERE id_dispositivo = ? AND fec_delete IS NULL;");
    $resultado = $sentencia->execute([$_SESSION['usuario'] ?? 'admin', $id_dispositivo]);

    if ($resultado && $sentencia->rowCount() > 0) {
        header("Location: listar_dispositivos_gps.php");
        exit();
    } else {
        echo "Algo salió mal. Verifica que el dispositivo GPS exista y no haya sido eliminado anteriormente.";
    }
} catch (Exception $e) {
    echo "Error al eliminar el dispositivo GPS: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
}
?>