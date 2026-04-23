<?php
header("Content-Type: application/json; charset=utf-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(204);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "DELETE") {
    http_response_code(405);
    echo json_encode(["success" => false, "error" => "Método no permitido"]);
    exit;
}

$rawBody = file_get_contents("php://input");
$data = json_decode($rawBody, true);

if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(["success" => false, "error" => "Solicitud inválida"]);
    exit;
}

$idBus = isset($data["id_bus"]) ? trim((string)$data["id_bus"]) : "";

if ($idBus === "") {
    http_response_code(400);
    echo json_encode(["success" => false, "error" => "id_bus es requerido"]);
    exit;
}

require_once __DIR__ . "/../base_de_datos.php";

try {
    // Verificar que el bus existe
    $stmt = $base_de_datos->prepare("SELECT id_bus FROM tab_buses WHERE id_bus = ? AND fec_delete IS NULL LIMIT 1");
    $stmt->execute([$idBus]);
    $bus = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$bus) {
        http_response_code(404);
        echo json_encode(["success" => false, "error" => "Bus no encontrado"]);
        exit;
    }

    // Eliminar ALL registros GPS del bus
    $deleteStmt = $base_de_datos->prepare('DELETE FROM tab_buses_estado WHERE id_bus = ?');
    $deleteStmt->execute([$idBus]);
    
    $rowsDeleted = $deleteStmt->rowCount();

    echo json_encode([
        'success' => true, 
        'message' => 'Ubicación del bus eliminada',
        'rows_deleted' => $rowsDeleted,
        'id_bus' => $idBus
    ]);
    
    error_log('GPS eliminado para bus ' . $idBus . ', filas eliminadas: ' . $rowsDeleted);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Error de base de datos']);
    error_log('Error en API gps limpiar: ' . $e->getMessage());
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Error del servidor']);
}
