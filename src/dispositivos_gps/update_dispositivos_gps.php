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
Autor: alexndrcastt
*/
if (!defined('VALIDAR_JWT_MANUAL')) define('VALIDAR_JWT_MANUAL', true);
require_once __DIR__ . '/../validar_jwt.php';
validarTokenJWT(['admin']);

if (!isset($_POST["id_dispositivo"])) {
    echo "No se especificó el dispositivo GPS a actualizar";
    exit();
}

$id_dispositivo = (int) $_POST["id_dispositivo"];
if ($id_dispositivo <= 0) {
    echo "ID de dispositivo inválido.";
    exit();
}

$salirConError = static function (string $mensaje): void {
    echo htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8');
    exit();
};

$validarIMEI = static function ($valor) use ($salirConError): string {
    $texto = trim((string) $valor);
    if (!preg_match('/^[0-9]{15}$/', $texto)) {
        $salirConError('El IMEI debe contener exactamente 15 dígitos numéricos.');
    }
    return $texto;
};

$id_bus = trim((string) $_POST["id_bus"]);
$imei = $validarIMEI($_POST["imei"]);
$modelo = isset($_POST["modelo"]) ? trim((string) $_POST["modelo"]) : null;
$descripcion = isset($_POST["descripcion"]) ? trim((string) $_POST["descripcion"]) : null;

include_once "../base_de_datos.php";

try {
    $sentencia = $base_de_datos->prepare("UPDATE tab_dispositivos_gps SET id_bus = ?, imei = ?, modelo = ?, descripcion = ?, usr_update = ?, fec_update = CURRENT_TIMESTAMP WHERE id_dispositivo = ? AND fec_delete IS NULL;");
    $resultado = $sentencia->execute([
        $id_bus,
        $imei,
        $modelo,
        $descripcion,
        $_SESSION['usuario'] ?? 'admin',
        $id_dispositivo
    ]);

    if ($resultado && $sentencia->rowCount() > 0) {
        header("Location: listar_dispositivos_gps.php");
        exit();
    } else {
        echo "Algo salió mal. Verifica que el dispositivo GPS exista y no esté eliminado.";
    }
} catch (Exception $e) {
    if (strpos($e->getMessage(), 'duplicate key') !== false) {
        echo "Error: Ya existe un dispositivo GPS con ese IMEI.";
    } elseif (strpos($e->getMessage(), 'foreign key') !== false) {
        echo "Error: El bus seleccionado no existe.";
    } else {
        echo "Error al actualizar el dispositivo GPS: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
    }
}
?>