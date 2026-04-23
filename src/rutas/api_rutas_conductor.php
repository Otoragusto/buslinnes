<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../app/SecurityMiddleware.php';

SecurityMiddleware::protect([
    'csrf' => false,
    'rateLimit' => true,
    'origin' => true,
    'userAgent' => true,
    'securityHeaders' => true
]);

define('VALIDAR_JWT_MANUAL', true);
require_once __DIR__ . '/../validar_jwt.php';
validarTokenJWT(['admin', 'conductor']);

require_once __DIR__ . '/../base_de_datos.php';

function buildNotDeletedCondition(PDO $db, string $tableName, string $alias): string {
    if (hasColumn($db, $tableName, 'fec_delete')) {
        return " AND {$alias}.fec_delete IS NULL";
    }
    if (hasColumn($db, $tableName, 'usr_delete')) {
        return " AND {$alias}.usr_delete IS NULL";
    }
    return '';
}

function hasColumn(PDO $db, string $tableName, string $columnName): bool {
    try {
        $stmt = $db->prepare(
            "SELECT 1
             FROM information_schema.columns
             WHERE table_schema = 'public'
               AND table_name = :table_name
               AND column_name = :column_name
             LIMIT 1"
        );
        $stmt->execute([
            ':table_name' => $tableName,
            ':column_name' => $columnName
        ]);
        return (bool) $stmt->fetchColumn();
    } catch (Throwable $e) {
        return false;
    }
}

try {
    $idUsuario = isset($_GET['id_usuario']) ? trim((string) $_GET['id_usuario']) : '';
    $idConductor = isset($_GET['id_conductor']) ? trim((string) $_GET['id_conductor']) : '';
    $idObjetivo = $idUsuario !== '' ? $idUsuario : $idConductor;

    if ($idObjetivo === '') {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error' => 'Debes enviar id_usuario o id_conductor.',
            'data' => []
        ]);
        exit;
    }

    $idNumerico = (int) $idObjetivo;
    if ($idNumerico <= 0) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error' => 'id_usuario/id_conductor inválido.',
            'data' => []
        ]);
        exit;
    }

    // Obtener el bus del conductor
    $busNotDeleted = buildNotDeletedCondition($base_de_datos, 'tab_buses', 'b');
    $stmtBus = $base_de_datos->prepare("
        SELECT id_bus
        FROM tab_buses b
        WHERE b.id_usuario = :id_usuario
          {$busNotDeleted}
        LIMIT 1
    ");
    $stmtBus->execute([':id_usuario' => $idNumerico]);
    $bus = $stmtBus->fetch(PDO::FETCH_ASSOC);

    if (!$bus || empty($bus['id_bus'])) {
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'data' => [],
            'message' => 'No hay bus asignado a este conductor'
        ]);
        exit;
    }

    // Obtener TODAS las rutas asignadas a este bus (SIN LIMIT 1)
    $rutaBusNotDeleted = buildNotDeletedCondition($base_de_datos, 'tab_ruta_bus', 'rb');
    $rutasNotDeleted = buildNotDeletedCondition($base_de_datos, 'tab_rutas', 'r');
    
    $stmtRutas = $base_de_datos->prepare("
        SELECT
            r.id_ruta,
            r.nom_ruta,
            r.inicio_ruta,
            r.fin_ruta,
            r.hora_inicio,
            r.hora_final,
            r.longitud,
            r.val_pasaje,
            r.inicio_lat::float AS inicio_lat,
            r.inicio_lng::float AS inicio_lng,
            r.fin_lat::float AS fin_lat,
            r.fin_lng::float AS fin_lng
        FROM tab_ruta_bus rb
        INNER JOIN tab_rutas r ON r.id_ruta = rb.id_ruta
        WHERE rb.id_bus = :id_bus
          {$rutaBusNotDeleted}
          {$rutasNotDeleted}
        ORDER BY rb.id_ruta_bus DESC
    ");
    $stmtRutas->execute([':id_bus' => $bus['id_bus']]);
    $rutas = $stmtRutas->fetchAll(PDO::FETCH_ASSOC) ?: [];

    // Obtener waypoints para cada ruta
    $rutasConWaypoints = [];
    foreach ($rutas as $ruta) {
        $waypointsNotDeleted = buildNotDeletedCondition($base_de_datos, 'tab_ruta_waypoints', 'w');
        $stmtWp = $base_de_datos->prepare("
            SELECT id_waypoint, orden, lat, lng, nombre
            FROM tab_ruta_waypoints w
            WHERE id_ruta = :id_ruta
              {$waypointsNotDeleted}
            ORDER BY orden ASC
        ");
        $stmtWp->execute([':id_ruta' => $ruta['id_ruta']]);
        $waypoints = $stmtWp->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $ruta['waypoints'] = $waypoints;
        $ruta['bus_info'] = $bus;
        $rutasConWaypoints[] = $ruta;
    }

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'data' => $rutasConWaypoints,
        'count' => count($rutasConWaypoints)
    ]);

} catch (Throwable $e) {
    error_log('api_rutas_conductor.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Error interno del servidor.',
        'data' => []
    ]);
}
?>
