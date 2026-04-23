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
autor: alexndrcastt
==================================================================
Este archivo inserta los datos enviados a través de forma_dispositivos_gps.php
==================================================================
*/
if (!defined('VALIDAR_JWT_MANUAL')) define('VALIDAR_JWT_MANUAL', true);
require_once __DIR__ . '/../validar_jwt.php';
validarTokenJWT(['admin']);

if (!isset($_POST["id_bus"]) ||
    !isset($_POST["imei"]))
{
    echo "Faltan campos obligatorios en el formulario";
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

include_once "../base_de_datos.php";

// Recoger todos los valores del formulario
$id_bus = trim((string) $_POST["id_bus"]);
$imei = $validarIMEI($_POST["imei"]);
$modelo = isset($_POST["modelo"]) ? trim((string) $_POST["modelo"]) : null;
$descripcion = isset($_POST["descripcion"]) ? trim((string) $_POST["descripcion"]) : null;

try {
    // Preparar la llamada a la función de PostgreSQL
    $sentencia = $base_de_datos->prepare("INSERT INTO tab_dispositivos_gps (id_bus, imei, modelo, descripcion, usr_insert, fec_insert) VALUES (?, ?, ?, ?, ?, CURRENT_TIMESTAMP);");

    // Ejecutar con todos los parámetros en el orden correcto
    $resultado = $sentencia->execute([
        $id_bus,
        $imei,
        $modelo,
        $descripcion,
        $_SESSION['usuario'] ?? 'admin'
    ]);

    if ($resultado) {
        header('Location: listar_dispositivos_gps.php?created=1');
        exit();
    } else {
        echo "Error al registrar el dispositivo GPS.";
    }

} catch (Exception $e) {
    // Manejar errores de base de datos
    if (strpos($e->getMessage(), 'duplicate key') !== false) {
        echo "Error: Ya existe un dispositivo GPS con ese IMEI.";
    } elseif (strpos($e->getMessage(), 'foreign key') !== false) {
        echo "Error: El bus seleccionado no existe.";
    } else {
        echo "Error al registrar el dispositivo GPS: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
    }
}
?>