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
Insertar nuevo registro GPS de bus
*/

if (!defined('VALIDAR_JWT_MANUAL')) define('VALIDAR_JWT_MANUAL', true);
require_once __DIR__ . '/../validar_jwt.php';
validarTokenJWT(['admin']);

$salirConError = static function (string $mensaje): void {
    echo htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8');
    exit();
};

$id_bus = isset($_POST['id_bus']) ? trim((string) $_POST['id_bus']) : ''; 
$imei = isset($_POST['imei']) ? trim((string) $_POST['imei']) : null;
$lat = isset($_POST['lat']) ? trim((string) $_POST['lat']) : '';
$lng = isset($_POST['lng']) ? trim((string) $_POST['lng']) : '';

// Limpiar string vacío de imei
if ($imei === '') {
    $imei = null;
}

if ($id_bus === '') {
    $salirConError('El campo Bus es obligatorio.');
}

if ($lat === '' || !is_numeric($lat)) {
    $salirConError('La latitud es obligatoria y debe ser numérica.');
}

if ($lng === '' || !is_numeric($lng)) {
    $salirConError('La longitud es obligatoria y debe ser numérica.');
}

// Convertir a números reales
$lat = (float) $lat;
$lng = (float) $lng;

// Validar rangos
if ($lat < -90 || $lat > 90) {
    $salirConError('La latitud debe estar entre -90 y 90. Valor actual: ' . $lat);
}

if ($lng < -180 || $lng > 180) {
    $salirConError('La longitud debe estar entre -180 y 180. Valor actual: ' . $lng);
}

include_once '../base_de_datos.php';

try {
    // Validar que el bus existe antes de intentar insertar
    $validaStmt = $base_de_datos->prepare('SELECT id_bus FROM tab_buses WHERE id_bus = ? AND fec_delete IS NULL LIMIT 1;');
    $validaStmt->execute([$id_bus]);
    $busExiste = $validaStmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$busExiste) {
        $salirConError('El bus "' . htmlspecialchars($id_bus, ENT_QUOTES, 'UTF-8') . '" no existe o fue eliminado.');
    }

    // Si se proporcionó IMEI, validar que existe
    if ($imei !== null && $imei !== '') {
        $imeiStmt = $base_de_datos->prepare('SELECT imei FROM tab_dispositivos_gps WHERE imei = ? AND fec_delete IS NULL LIMIT 1;');
        $imeiStmt->execute([$imei]);
        $imeiExiste = $imeiStmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$imeiExiste) {
            $salirConError('El IMEI "' . htmlspecialchars($imei, ENT_QUOTES, 'UTF-8') . '" no existe o fue eliminado.');
        }
    }

    // OPCIÓN 1: Intentar con la función
    $sentencia = $base_de_datos->prepare('SELECT fun_insert_gps_buses(?, ?, ?, ?);');
    $sentencia->execute([
        $id_bus,
        $lat,
        $lng,
        $imei
    ]);

    $insertado = $sentencia->fetchColumn();

    if ($insertado) {
        header('Location: listar_gps_buses.php?created=1');
        exit();
    }

    // Si la función retorna FALSE, intentar directamente INSERT
    error_log('Función fun_insert_gps_buses retornó FALSE. Intentando INSERT directo...');
    
    // OPCIÓN 2: INSERT directo a tab_gps_buses
    try {
        $directStmt = $base_de_datos->prepare('
            INSERT INTO tab_gps_buses (id_bus, imei, lat, lng, fecha, usr_insert, fec_insert)
            VALUES (?, ?, ?, ?, CURRENT_TIMESTAMP, ?, CURRENT_TIMESTAMP)
        ');
        
        $directStmt->execute([
            $id_bus,
            $imei,
            $lat,
            $lng,
            'admin'
        ]);
        
        if ($directStmt->rowCount() > 0) {
            error_log('INSERT directo exitoso para GPS bus ' . $id_bus);
            header('Location: listar_gps_buses.php?created=1');
            exit();
        } else {
            error_log('INSERT directo no afectó filas');
            $salirConError('El INSERT no afectó filas. Contacta a soporte.');
        }
    } catch (PDOException $e) {
        error_log('Error INSERT directo: ' . $e->getMessage());
        throw $e;
    }
    
} catch (PDOException $e) {
    // Capturar errores de base de datos
    $errorCode = $e->getCode();
    $errorMsg = $e->getMessage();
    
    error_log('Error PDO al insertar GPS: Código=' . $errorCode . ', Mensaje=' . $errorMsg);
    
    // Mapear errores comunes de PostgreSQL
    $mensajeAmigable = 'Error al insertar: ';
    switch ($errorCode) {
        case '23505':  // unique_violation
            $mensajeAmigable .= 'Este registro ya existe (violación de unicidad).';
            break;
        case '23503':  // foreign_key_violation
            $mensajeAmigable .= 'El bus o IMEI referenciado no existe (violación de clave foránea).';
            break;
        case '23502':  // not_null_violation
            $mensajeAmigable .= 'Faltan campos requeridos (violación NOT NULL).';
            break;
        case '23514':  // check_violation
            $mensajeAmigable .= 'Los valores no cumplen las restricciones (violación CHECK).';
            break;
        default:
            $mensajeAmigable .= htmlspecialchars($errorMsg, ENT_QUOTES, 'UTF-8');
    }
    
    $salirConError($mensajeAmigable);
} catch (Exception $e) {
    error_log('Error general al insertar GPS: ' . $e->getMessage());
    $salirConError('Error inesperado: ' . $e->getMessage());
}
