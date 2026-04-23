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
CRUD con PostgreSQL y PHP
@Carlos Eduardo Perez Rueda
2023

Adaptado por
@alexndrcastt
2025
=================================================================
Este archivo actualiza los datos del formulario de seguros de bus
=================================================================
*/

if (!defined('VALIDAR_JWT_MANUAL')) define('VALIDAR_JWT_MANUAL', true);
require_once __DIR__ . '/../validar_jwt.php';
validarTokenJWT(['admin', 'conductor']);

#Salir si alguno de los datos no está presente
if (!isset($_POST["id_control"]) || 
    !isset($_POST["id_bus"]) || 
    !isset($_POST["soat_num"]) || 
    !isset($_POST["soat_venc"]) || 
    !isset($_POST["soat_aseguradora"]) || 
    !isset($_POST["rcc_num_poliza"]) || 
    !isset($_POST["rcc_venc"]) || 
    !isset($_POST["rce_num_poliza"]) || 
    !isset($_POST["rce_venc"]) || 
    !isset($_POST["exceso_num_poliza"]) || 
    !isset($_POST["exceso_vencimiento"]) || 
    !isset($_POST["exceso_valor_cobertura"])) 
{
    echo "Faltan campos obligatorios en el formulario";
    exit();
}

$salirConError = static function (string $mensaje): void {
    echo htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8');
    exit();
};

$validarEntero = static function ($valor, string $campo, int $min, int $max) use ($salirConError): int {
    $texto = trim((string) $valor);
    if (!preg_match('/^[0-9]+$/', $texto)) {
        $salirConError("El campo {$campo} debe ser un entero positivo.");
    }
    $numero = (int) $texto;
    if ($numero < $min || $numero > $max) {
        $salirConError("El campo {$campo} esta fuera del rango permitido.");
    }
    return $numero;
};

$normalizarPlacaBus = static function ($valor) use ($salirConError): string {
    $texto = strtoupper(trim((string) $valor));
    $compacto = preg_replace('/\s+/', '', $texto);
    if (!preg_match('/^[A-Z]{3}[0-9]{3}$/', $compacto)) {
        $salirConError('El id_bus debe tener formato AAA 123.');
    }
    return $compacto;
};

$validarAlfanumerico = static function ($valor, string $campo, int $longitud) use ($salirConError): string {
    $texto = strtoupper(trim((string) $valor));
    if (strlen($texto) !== $longitud) {
        $salirConError("El campo {$campo} debe tener exactamente {$longitud} caracteres.");
    }
    if (!preg_match('/^[A-Z0-9]+$/', $texto)) {
        $salirConError("El campo {$campo} debe contener solo letras y números.");
    }
    return $texto;
};

$validarAlfanumericoFlexible = static function ($valor, string $campo, int $min = 1, int $max = 255) use ($salirConError): string {
    $texto = strtoupper(trim((string) $valor));
    $longitud = strlen($texto);
    if ($longitud < $min || $longitud > $max) {
        $salirConError("El campo {$campo} debe tener entre {$min} y {$max} caracteres.");
    }
    if (!preg_match('/^[A-Z0-9]+$/', $texto)) {
        $salirConError("El campo {$campo} debe contener solo letras y números.");
    }
    return $texto;
};

$validarFechaFutura = static function ($valor, string $campo) use ($salirConError): string {
    $fecha = trim((string) $valor);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
        $salirConError("El campo {$campo} debe estar en formato YYYY-MM-DD.");
    }
    if (strtotime($fecha) <= strtotime('today')) {
        $salirConError("El campo {$campo} debe ser una fecha futura.");
    }
    return $fecha;
};

$validarDecimalPositivo = static function ($valor, string $campo) use ($salirConError): float {
    $texto = trim((string) $valor);
    if (!preg_match('/^\d+(\.\d{1,2})?$/', $texto)) {
        $salirConError("El campo {$campo} debe ser un número positivo con máximo 2 decimales.");
    }
    $numero = (float) $texto;
    if ($numero <= 0) {
        $salirConError("El campo {$campo} debe ser mayor a 0.");
    }
    return $numero;
};

$validarTexto = static function ($valor, string $campo, int $min = 3) use ($salirConError): string {
    $texto = trim((string) $valor);
    if (strlen($texto) < $min) {
        $salirConError("El campo {$campo} debe tener al menos {$min} caracteres.");
    }
    return $texto;
};

#Si todo va bien, se ejecuta esta parte del código...

include_once "../base_de_datos.php";

$id_control = $validarEntero($_POST["id_control"], "id_control", 1, 2147483647);
$id_bus = $normalizarPlacaBus($_POST["id_bus"]);
$soat_num = $validarAlfanumerico($_POST["soat_num"], "soat_num", 17);
$soat_venc = $validarFechaFutura($_POST["soat_venc"], "soat_venc");
$soat_aseguradora = $validarTexto($_POST["soat_aseguradora"], "soat_aseguradora", 3);
$rcc_num_poliza = $validarAlfanumerico($_POST["rcc_num_poliza"], "rcc_num_poliza", 12);
$rcc_venc = $validarFechaFutura($_POST["rcc_venc"], "rcc_venc");
$rce_num_poliza = $validarAlfanumericoFlexible($_POST["rce_num_poliza"], "rce_num_poliza", 1, 255);
$rce_venc = $validarFechaFutura($_POST["rce_venc"], "rce_venc");
$exceso_num_poliza = $validarAlfanumerico($_POST["exceso_num_poliza"], "exceso_num_poliza", 10) || 
                     $validarAlfanumerico($_POST["exceso_num_poliza"], "exceso_num_poliza", 11) || 
                     $validarAlfanumerico($_POST["exceso_num_poliza"], "exceso_num_poliza", 12) || 
                     $validarAlfanumerico($_POST["exceso_num_poliza"], "exceso_num_poliza", 13) || 
                     $validarAlfanumerico($_POST["exceso_num_poliza"], "exceso_num_poliza", 14) || 
                     $validarAlfanumerico($_POST["exceso_num_poliza"], "exceso_num_poliza", 15);

// Validar exceso_num_poliza con rango 10-15
$exceso_texto = strtoupper(trim((string) $_POST["exceso_num_poliza"]));
$exceso_long = strlen($exceso_texto);
if ($exceso_long < 10 || $exceso_long > 15) {
    $salirConError("El campo exceso_num_poliza debe tener entre 10 y 15 caracteres.");
}
if (!preg_match('/^[A-Z0-9]+$/', $exceso_texto)) {
    $salirConError("El campo exceso_num_poliza debe contener solo letras y números.");
}
$exceso_num_poliza = $exceso_texto;

$exceso_vencimiento = $validarFechaFutura($_POST["exceso_vencimiento"], "exceso_vencimiento");
$exceso_valor_cobertura = $validarDecimalPositivo($_POST["exceso_valor_cobertura"], "exceso_valor_cobertura");

$sentencia = $base_de_datos->prepare("SELECT fun_update_seguro_bus(?,?,?,?,?,?,?,?,?,?,?,?);");
$sentencia->execute([
    $id_control,
    $id_bus,
    $soat_num,
    $soat_venc,
    $soat_aseguradora,
    $rcc_num_poliza,
    $rcc_venc,
    $rce_num_poliza,
    $rce_venc,
    $exceso_num_poliza,
    $exceso_vencimiento,
    $exceso_valor_cobertura
]);

$resultado = $sentencia->fetchColumn();
$ok = $resultado === true || $resultado === 1 || $resultado === '1' || $resultado === 't' || $resultado === 'true';

if ($ok) {
    header("Location: listar_seguro_bus.php");
} else {
    echo "Algo salió mal. Por favor verifica que el seguro exista y que los datos sean validos.";
}
