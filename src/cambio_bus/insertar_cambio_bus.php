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
==================================================================
Este archivo inserta los datos enviados a trav�s de forma_cambio_bus.php
Tabla: tab_cambio_bus
==================================================================
*/

// Validar que existan los campos requeridos
<<<<<<< HEAD
if (!isset($_POST["id_incidente"])       ||
=======
if (!isset($_POST["id_cambio_bus"])      ||
    !isset($_POST["id_incidente"])       ||
>>>>>>> 3f44c5bc5129637249cbc59fd8dbc98f1855907e
    !isset($_POST["id_bus"])             ||
    !isset($_POST["ubicacion_cambio"]))
{
    header('Location: forma_cambio_bus.php?error=1&msg=' . urlencode('Faltan campos obligatorios en el formulario'));
    exit();
}

$salirConError = static function (string $mensaje): void {
<<<<<<< HEAD
    header('Location: forma_cambio_bus.php?error=1&msg=' . urlencode($mensaje));
=======
    echo htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8');
>>>>>>> 3f44c5bc5129637249cbc59fd8dbc98f1855907e
    exit();
};

$validarEntero = static function ($valor, string $campo) use ($salirConError): int {
    $texto = trim((string) $valor);
    if (!preg_match('/^[0-9]+$/', $texto)) {
        $salirConError("El campo {$campo} debe ser un entero positivo.");
    }
    $numero = (int) $texto;
    if ($numero <= 0) {
        $salirConError("El campo {$campo} debe ser mayor a cero.");
    }
    return $numero;
};

<<<<<<< HEAD
$normalizarIdBus = static function ($valor) use ($salirConError) {
    $texto = strtoupper(trim((string) $valor));
    if ($texto === '') {
        $salirConError('El campo id_bus es obligatorio.');
    }

    // Compatibilidad: aceptar id numerico positivo o placa (AAA123 / AAA 123)
    if (preg_match('/^[0-9]+$/', $texto)) {
        $numero = (int) $texto;
        if ($numero <= 0) {
            $salirConError('El campo id_bus debe ser un entero positivo.');
        }
        return $numero;
    }

    $compacto = preg_replace('/\s+/', '', $texto);
    if (!preg_match('/^[A-Z]{3}[0-9]{3}$/', $compacto)) {
        $salirConError('El campo id_bus debe tener formato de placa valido (AAA123 o AAA 123).');
    }

    return $compacto;
};

=======
>>>>>>> 3f44c5bc5129637249cbc59fd8dbc98f1855907e
$validarTexto = static function ($valor, string $campo, int $min, int $max) use ($salirConError): string {
    $texto = trim((string) $valor);
    if (function_exists('mb_strlen')) {
        $longitud = mb_strlen($texto);
    } elseif (function_exists('iconv_strlen')) {
        $longitud = iconv_strlen($texto, 'UTF-8');
        if ($longitud === false) {
            $longitud = strlen($texto);
        }
    } else {
        $longitud = strlen($texto);
    }
    if ($longitud < $min || $longitud > $max) {
        $salirConError("El campo {$campo} debe tener entre {$min} y {$max} caracteres.");
    }
    return $texto;
};

include_once "../base_de_datos.php";

//Recoger valores del formulario
<<<<<<< HEAD
$id_incidente = $validarEntero($_POST["id_incidente"], 'id_incidente');
$id_bus = $normalizarIdBus($_POST["id_bus"]);
$ubicacion_cambio = $validarTexto($_POST["ubicacion_cambio"], 'ubicacion_cambio', 3, 255);

// Generar ID automatico para evitar colisiones por ingreso manual.
$sentenciaId = $base_de_datos->query("SELECT COALESCE(MAX(id_cambio_bus), 0) + 1 AS siguiente_id FROM tab_cambio_bus");
$id_cambio_bus = (int) ($sentenciaId->fetch(PDO::FETCH_OBJ)->siguiente_id ?? 0);
if ($id_cambio_bus <= 0) {
    $salirConError('No fue posible generar el id_cambio_bus automaticamente.');
}
=======
$id_cambio_bus = $validarEntero($_POST["id_cambio_bus"], 'id_cambio_bus');
$id_incidente = $validarEntero($_POST["id_incidente"], 'id_incidente');
$id_bus = $validarEntero($_POST["id_bus"], 'id_bus');
$ubicacion_cambio = $validarTexto($_POST["ubicacion_cambio"], 'ubicacion_cambio', 3, 255);
>>>>>>> 3f44c5bc5129637249cbc59fd8dbc98f1855907e

try {
    //Preparar llamada a la funci�n de PostgreSQL
    $sentencia = $base_de_datos->prepare("
        SELECT fun_insert_cambio_bus(?, ?, ?, ?);
    ");

    // Ejecutar con par�metros en el orden correcto
    $resultado = $sentencia->execute([
        $id_cambio_bus,
        $id_incidente,
        $id_bus,
        $ubicacion_cambio
    ]);
    
    if ($resultado) {
        header("Location: listar_cambio_bus.php?insertado=1");
        exit();
    } else {
        $errorInfo = $sentencia->errorInfo();
        throw new Exception("Error al insertar: " . $errorInfo[2]);
    }

} catch (Exception $e) {
    header('Location: forma_cambio_bus.php?error=1&msg=' . urlencode('No fue posible insertar el cambio de bus. Revisa los datos e intenta nuevamente.'));
    exit();
}



