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
Este archivo inserta los datos enviados para seguros de bus
==================================================================
*/
if (!defined('VALIDAR_JWT_MANUAL')) define('VALIDAR_JWT_MANUAL', true);
require_once __DIR__ . '/../validar_jwt.php';
validarTokenJWT(['admin', 'conductor']);

$required_fields = [
    'id_bus', 'soat_num', 'soat_venc', 'soat_aseguradora',
    'rcc_num_poliza', 'rcc_venc', 'rce_num_poliza', 'rce_venc',
    'exceso_num_poliza', 'exceso_vencimiento', 'exceso_valor_cobertura'
];

foreach ($required_fields as $field) {
    if (!isset($_POST[$field])) {
        echo "Falta el campo obligatorio: $field";
        exit();
    }
}

$salirConError = static function (string $mensaje): void {
    echo htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8');
    exit();
};

$validarAlfanumerico = static function ($valor, string $campo, int $min = 1, int $max = null) use ($salirConError): string {
    $texto = trim((string) $valor);
    if (strlen($texto) < $min || ($max !== null && strlen($texto) > $max)) {
        $range = $max !== null ? "entre $min y $max" : "al menos $min";
        $salirConError("El campo {$campo} debe tener $range caracteres.");
    }
    if (!preg_match('/^[A-Za-z0-9]+$/', $texto)) {
        $salirConError("El campo {$campo} debe contener solo caracteres alfanuméricos.");
    }
    return $texto;
};

$validarFechaFutura = static function ($valor, string $campo) use ($salirConError): string {
    $texto = trim((string) $valor);
    $fecha = DateTime::createFromFormat('Y-m-d', $texto);
    if (!$fecha || $fecha->format('Y-m-d') !== $texto) {
        $salirConError("El campo {$campo} debe ser una fecha válida en formato YYYY-MM-DD.");
    }
    $hoy = new DateTime('today');
    if ($fecha <= $hoy) {
        $salirConError("El campo {$campo} debe ser una fecha futura.");
    }
    return $texto;
};

$validarDecimalPositivo = static function ($valor, string $campo) use ($salirConError): float {
    $numero = (float) $valor;
    if (!is_numeric($valor) || $numero <= 0) {
        $salirConError("El campo {$campo} debe ser un número decimal positivo.");
    }
    return $numero;
};

$normalizarPlacaBus = static function ($valor) use ($salirConError): string {
    $texto = strtoupper(trim((string) $valor));
    $compacto = preg_replace('/\s+/', '', $texto);
    if (!preg_match('/^[A-Z]{3}[0-9]{3}$/', $compacto)) {
        $salirConError('El id_bus debe tener formato AAA123.');
    }
    return $compacto;
};

include_once "../base_de_datos.php";

// Recoger y validar todos los valores del formulario
$id_bus = $normalizarPlacaBus($_POST["id_bus"]);
$checkSeguroBus = $base_de_datos->prepare("SELECT 1 FROM tab_seguros_bus WHERE id_bus = ? LIMIT 1;");
$checkSeguroBus->execute([$id_bus]);
if ($checkSeguroBus->fetchColumn()) {
    $salirConError('El bus ya tiene un seguro registrado. Verifica el id_bus e intenta nuevamente.');
}

$soat_num = $validarAlfanumerico($_POST["soat_num"], "soat_num", 17, 17);
$soat_venc = $validarFechaFutura($_POST["soat_venc"], "soat_venc");
$soat_aseguradora = trim((string) $_POST["soat_aseguradora"]);
if (strlen($soat_aseguradora) < 3) {
    $salirConError('La aseguradora del SOAT debe tener al menos 3 caracteres.');
}
$rcc_num_poliza = $validarAlfanumerico($_POST["rcc_num_poliza"], "rcc_num_poliza", 12, 12);
$rcc_venc = $validarFechaFutura($_POST["rcc_venc"], "rcc_venc");
$rce_num_poliza = $validarAlfanumerico($_POST["rce_num_poliza"], "rce_num_poliza");
$rce_venc = $validarFechaFutura($_POST["rce_venc"], "rce_venc");
$exceso_num_poliza = $validarAlfanumerico($_POST["exceso_num_poliza"], "exceso_num_poliza", 10, 15);
$exceso_vencimiento = $validarFechaFutura($_POST["exceso_vencimiento"], "exceso_vencimiento");
$exceso_valor_cobertura = $validarDecimalPositivo($_POST["exceso_valor_cobertura"], "exceso_valor_cobertura");

try {
    // Preparar la llamada a la función de PostgreSQL
    $sentencia = $base_de_datos->prepare("SELECT fun_insert_seguro_bus(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?);");
    // Ejecutar con todos los parámetros en el orden correcto
    $sentencia->execute([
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
        // Éxito: redirigir al listado con mensaje
        header("Location: listar_seguro_bus.php?insertado=1");
        exit();
    } else {
        throw new Exception("No fue posible insertar el seguro del bus. Verifica datos/reglas de la funcion y que fun_insert_seguro_bus este actualizada en la base de datos.");
    }
} catch (Exception $e) {
    // Mostrar el error directamente en pantalla para depuración
    echo "<div style='color: red; font-weight: bold; margin: 2em;'>";
    echo "Error al insertar el seguro del bus: " . htmlspecialchars($e->getMessage());
    echo "</div>";
    exit();
}