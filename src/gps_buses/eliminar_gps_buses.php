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
Elimina un registro GPS de bus por su ID
Autor: alexndrcastt
*/

if (!defined('VALIDAR_JWT_MANUAL')) define('VALIDAR_JWT_MANUAL', true);
require_once __DIR__ . '/../validar_jwt.php';
validarTokenJWT(['admin']);

if (!isset($_POST['id_gps_registro'])) {
    echo 'No se especificó el registro GPS a eliminar';
    exit();
}

$id_gps_registro = (int) $_POST['id_gps_registro'];
if ($id_gps_registro <= 0) {
    header('Location: listar_gps_buses.php?error_delete=1&msg=' . urlencode('ID de registro GPS inválido'));
    exit();
}

include_once '../base_de_datos.php';

$sentencia = $base_de_datos->prepare('SELECT fun_softdelete_gps_buses(?);');
$resultado = $sentencia->execute([$id_gps_registro]);

if ($resultado) {
    header('Location: listar_gps_buses.php?deleted=1');
    exit();
}

$errorInfo = $sentencia->errorInfo();
echo 'Algo salió mal. Verifica que el registro GPS exista y no esté ya eliminado.';
echo '<br>Error: ' . htmlspecialchars($errorInfo[2] ?? 'Desconocido', ENT_QUOTES, 'UTF-8');
