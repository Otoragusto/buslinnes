<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$rawBody = file_get_contents('php://input');
$data = json_decode($rawBody, true);

if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Solicitud inválida', 'message' => 'Se esperaba JSON válido en el cuerpo de la petición']);
    exit;
}

$idBus = isset($data['id_bus']) ? trim((string)$data['id_bus']) : '';
$imei = isset($data['imei']) ? trim((string)$data['imei']) : '';
$lat = isset($data['lat']) ? filter_var($data['lat'], FILTER_VALIDATE_FLOAT) : false;
$lng = isset($data['lng']) ? filter_var($data['lng'], FILTER_VALIDATE_FLOAT) : false;
$velocidad = isset($data['velocidad']) ? filter_var($data['velocidad'], FILTER_VALIDATE_FLOAT) : null;
$direccion = isset($data['direccion']) ? trim((string)$data['direccion']) : null;

if ($lat === false || $lng === false) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Coordenadas inválidas', 'message' => 'lat y lng son requeridos y deben ser valores numéricos']);
    exit;
}

if ($idBus === '' && $imei === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Identificador requerido', 'message' => 'Se requiere id_bus o imei']);
    exit;
}

require_once __DIR__ . '/../base_de_datos.php';

try {
    if ($imei !== '') {
        $stmt = $base_de_datos->prepare('SELECT id_bus FROM tab_dispositivos_gps WHERE imei = ? AND fec_delete IS NULL LIMIT 1');
        $stmt->execute([$imei]);
        $device = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($device && !empty($device['id_bus'])) {
            $idBus = $device['id_bus'];
        }
    }

    if ($idBus === '') {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Bus no encontrado', 'message' => 'No se encontró un bus asociado a ese IMEI o id_bus']);
        exit;
    }

    $stmt = $base_de_datos->prepare('SELECT id_bus FROM tab_buses WHERE id_bus = ? AND fec_delete IS NULL LIMIT 1');
    $stmt->execute([$idBus]);
    $bus = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$bus) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Bus inválido', 'message' => 'El bus solicitado no existe o fue eliminado']);
        exit;
    }

    $imeiFromRequest = ($imei !== '');

    // Si el GPS viene solo de id_bus (p. ej. móvil del conductor) y hay un dispositivo en el bus enviando
    // señal reciente, no sobrescribir: evita "saltos" entre GPS del móvil y el equipo instalado.
    if (!$imeiFromRequest) {
        $devStmt = $base_de_datos->prepare('
            SELECT MAX(ultimo_ping) AS last_ping
            FROM tab_dispositivos_gps
            WHERE id_bus = ? AND fec_delete IS NULL
        ');
        $devStmt->execute([$idBus]);
        $devRow = $devStmt->fetch(PDO::FETCH_ASSOC);
        if (!empty($devRow['last_ping'])) {
            $ts = @strtotime($devRow['last_ping']);
            if ($ts && (time() - $ts) < 60) {
                echo json_encode([
                    'success' => true,
                    'data' => [
                        'id_bus' => $idBus,
                        'lat' => $lat,
                        'lng' => $lng,
                        'skipped' => 'device_gps_preferred',
                        'message' => 'ubicación de teléfono no aplicada: dispositivo activo en el bus',
                    ],
                ]);
                exit;
            }
        }
    }

    $now = date('Y-m-d H:i:s');
    $usr = $imeiFromRequest ? 'gps-device' : 'conductor-movil';

    $updateStmt = $base_de_datos->prepare(
        'UPDATE tab_buses_estado SET lat = ?, lng = ?, velocidad = ?, direccion = ?, fecha = ?, usr_update = ? WHERE id_bus = ?'
    );
    $updateStmt->execute([$lat, $lng, $velocidad, $direccion, $now, $usr, $idBus]);

    if ($updateStmt->rowCount() === 0) {
        $insertStmt = $base_de_datos->prepare(
            'INSERT INTO tab_buses_estado (id_bus, lat, lng, velocidad, direccion, fecha, usr_insert) VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $insertStmt->execute([$idBus, $lat, $lng, $velocidad, $direccion, $now, $usr]);
    }

    if ($imei !== '') {
        $pingStmt = $base_de_datos->prepare('UPDATE tab_dispositivos_gps SET ultimo_ping = ? WHERE imei = ?');
        $pingStmt->execute([$now, $imei]);
    }

    echo json_encode(['success' => true, 'data' => ['id_bus' => $idBus, 'lat' => $lat, 'lng' => $lng, 'fecha' => $now]]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Error de base de datos', 'message' => 'No se pudo guardar la ubicación del bus']);
    error_log('Error en API gps guardar: ' . $e->getMessage());
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Error del servidor', 'message' => $e->getMessage()]);
}
