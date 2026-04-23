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

if (!defined('VALIDAR_JWT_MANUAL')) define('VALIDAR_JWT_MANUAL', true);
require_once __DIR__ . '/../validar_jwt.php';
validarTokenJWT(['admin', 'conductor', 'pasajero']);

require_once __DIR__ . '/../base_de_datos.php';

try {
    $routeId = isset($_GET['id_ruta']) ? (int)$_GET['id_ruta'] : null;

    // Ruta: si se filtra por id_ruta, el JOIN asegura qué ruta se muestra (evita LIMIT 1 no determinista).
    // Buses: se listan con estado GPS válido; no se exigen solo los que tengan dispositivo (el rastreo puede ser
    //     por equipo instalado, por la app del conductor, u otro origen que escriba en tab_buses_estado).
    if ($routeId) {
        $query = "
        SELECT DISTINCT ON (s.id_bus)
            s.id_bus,
            s.lat,
            s.lng,
            s.velocidad,
            s.direccion,
            s.fecha,
            b.id_usuario,
            b.gps,
            b.ind_estado_buses,
            b.tipo_bus,
            ?::integer AS id_ruta
        FROM tab_buses_estado s
        JOIN tab_buses b ON b.id_bus = s.id_bus AND b.fec_delete IS NULL
        JOIN tab_ruta_bus rb
          ON rb.id_bus = b.id_bus
         AND rb.fec_delete IS NULL
         AND rb.id_ruta = ?
        WHERE b.gps IS NOT NULL
          AND TRIM(CAST(b.gps AS TEXT)) <> ''
          AND s.lat IS NOT NULL
          AND s.lng IS NOT NULL
          AND b.ind_estado_buses = 'A'
        ORDER BY s.id_bus, s.fecha DESC
    ";
        $params = [$routeId, $routeId];
    } else {
        $query = "
        SELECT DISTINCT ON (s.id_bus)
            s.id_bus,
            s.lat,
            s.lng,
            s.velocidad,
            s.direccion,
            s.fecha,
            b.id_usuario,
            b.gps,
            b.ind_estado_buses,
            b.tipo_bus,
            (
                SELECT MIN(rb2.id_ruta)
                FROM tab_ruta_bus rb2
                WHERE rb2.id_bus = b.id_bus
                  AND rb2.fec_delete IS NULL
            ) AS id_ruta
        FROM tab_buses_estado s
        JOIN tab_buses b ON b.id_bus = s.id_bus AND b.fec_delete IS NULL
        WHERE b.gps IS NOT NULL
          AND TRIM(CAST(b.gps AS TEXT)) <> ''
          AND s.lat IS NOT NULL
          AND s.lng IS NOT NULL
          AND b.ind_estado_buses = 'A'
        ORDER BY s.id_bus, s.fecha DESC
    ";
        $params = [];
    }

    $stmt = $base_de_datos->prepare($query);
    $stmt->execute($params);
    $busStates = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'data' => $busStates
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Error de base de datos',
        'message' => 'No se pudieron obtener los estados de los buses'
    ]);
    error_log('Error en API gps estados: ' . $e->getMessage());
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Error del servidor',
        'message' => $e->getMessage()
    ]);
}
