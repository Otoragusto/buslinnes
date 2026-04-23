<?php
header('Content-Type: text/html; charset=utf-8');

// === SEGURIDAD: Proteccion anti-scraping y CSRF ===
require_once __DIR__ . '/../../app/SecurityMiddleware.php';

SecurityMiddleware::protect([
    'csrf' => true,
    'rateLimit' => true,
    'origin' => true,
    'userAgent' => true,
    'securityHeaders' => true
]);
// === FIN SEGURIDAD ===

/*
CRUD con PostgreSQL y PHP
Autor: alexndrcastt
Actualizar registro GPS de bus
*/

if (!defined('VALIDAR_JWT_MANUAL')) define('VALIDAR_JWT_MANUAL', true);
require_once __DIR__ . '/../validar_jwt.php';
validarTokenJWT(['admin']);

if (!isset($_POST['id_gps_registro'])) {
    echo 'No se especificó el registro GPS a actualizar';
    exit();
}

$id_gps_registro = (int) $_POST['id_gps_registro'];
if ($id_gps_registro <= 0) {
    echo 'ID de registro GPS inválido';
    exit();
}

$salirConError = static function (string $mensaje): void {
    echo htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8');
    exit();
};

$id_bus = trim((string) ($_POST['id_bus'] ?? ''));
$imei = trim((string) ($_POST['imei'] ?? ''));
$lat = trim((string) ($_POST['lat'] ?? ''));
$lng = trim((string) ($_POST['lng'] ?? ''));
$fecha = trim((string) ($_POST['fecha'] ?? ''));

if ($id_bus === '') {
    $salirConError('El bus es obligatorio.');
}

if ($imei === '') {
    $salirConError('El IMEI es obligatorio.');
}

if (!preg_match('/^[0-9]{1,32}$/', $id_bus)) {
    $salirConError('ID de bus inválido.');
}

if (!preg_match('/^[0-9]{1,32}$/', $imei)) {
    $salirConError('El IMEI sólo puede contener dígitos numéricos.');
}

if (!is_numeric($lat) || !is_numeric($lng)) {
    $salirConError('Latitud o longitud inválida.');
}

$fechaDateTime = date('Y-m-d H:i:s', strtotime($fecha));
if (!$fechaDateTime) {
    $salirConError('Fecha inválida.');
}

include_once '../base_de_datos.php';

try {
    $sentencia = $base_de_datos->prepare('UPDATE tab_gps_buses SET id_bus = ?, imei = ?, lat = ?, lng = ?, fecha = ?, usr_update = ?, fec_update = CURRENT_TIMESTAMP WHERE id_gps_registro = ? AND fec_delete IS NULL;');
    $resultado = $sentencia->execute([
        $id_bus,
        $imei,
        $lat,
        $lng,
        $fechaDateTime,
        $_SESSION['usuario'] ?? 'admin',
        $id_gps_registro
    ]);

    if ($resultado && $sentencia->rowCount() > 0) {
        header('Location: listar_gps_buses.php');
        exit();
    }

    echo 'Algo salió mal. Verifica que el registro GPS exista y no esté eliminado.';
} catch (Exception $e) {
    if (strpos($e->getMessage(), 'foreign key') !== false) {
        echo 'Error: El bus seleccionado no existe.';
    } else {
        echo 'Error al actualizar el registro GPS: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
    }
}
?>