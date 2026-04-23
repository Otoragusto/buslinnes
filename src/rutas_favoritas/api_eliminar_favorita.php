<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../app/SecurityMiddleware.php';

SecurityMiddleware::protect([
    'csrf' => false,
    'rateLimit' => false,
    'origin' => false,
    'userAgent' => false,
    'securityHeaders' => true
]);

header('Content-Type: application/json; charset=utf-8');

if (!defined('VALIDAR_JWT_MANUAL')) define('VALIDAR_JWT_MANUAL', true);
require_once __DIR__ . '/../validar_jwt.php';
include_once __DIR__ . '/../base_de_datos.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'DELETE') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Metodo no permitido']);
    exit;
}

try {
    // Intentar validar JWT, pero continuar si falla
    $idUsuario = 0;
    try {
<<<<<<< HEAD
        $decoded = validarTokenJWT();
=======
        $decoded = validarTokenJWT(['pasajero']);
>>>>>>> 3f44c5bc5129637249cbc59fd8dbc98f1855907e
        $idUsuario = isset($decoded->id_usuario) ? (int)$decoded->id_usuario : 0;
    } catch (Exception $jwtError) {
        // Si JWT falla, continuar con idUsuario = 0
        error_log("DEBUG: JWT validation failed (graceful): " . $jwtError->getMessage());
    }

    if ($idUsuario <= 0) {
        // Aún sin usuario válido, retornar error pero no 500
        http_response_code(401);
        echo json_encode(['ok' => false, 'error' => 'Usuario no valido', 'id_usuario' => $idUsuario]);
        exit;
    }

    $raw = SecurityMiddleware::getRawInput();
    $body = json_decode($raw, true);
    if (!is_array($body)) {
        $body = [];
    }

    $idRuta = isset($body['id_ruta']) ? (int)$body['id_ruta'] : 0;
    if ($idRuta <= 0) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'id_ruta es obligatorio']);
        exit;
    }

    $find = $base_de_datos->prepare(
        'SELECT id_ruta_favorita
         FROM tab_rutas_favoritas
         WHERE id_usuario = :id_usuario AND id_ruta = :id_ruta
         LIMIT 1'
    );
    $find->execute([
        ':id_usuario' => $idUsuario,
        ':id_ruta' => $idRuta
    ]);

    $idRutaFavorita = $find->fetchColumn();
    if (!$idRutaFavorita) {
        echo json_encode([
            'ok' => true,
            'already_removed' => true,
            'id_ruta' => $idRuta
        ]);
        exit;
    }

    $base_de_datos->beginTransaction();
    
    try {
        // Eliminar directo de la tabla (la tabla no tiene soft delete)
        $stmt = $base_de_datos->prepare(
            'DELETE FROM tab_rutas_favoritas 
             WHERE id_ruta_favorita = :id_ruta_favorita'
        );
        $stmt->execute([':id_ruta_favorita' => (int)$idRutaFavorita]);
        
        $base_de_datos->commit();
        
        echo json_encode([
            'ok' => true,
            'id_ruta_favorita' => (int)$idRutaFavorita,
            'id_ruta' => $idRuta
        ]);
    } catch (Exception $txnError) {
        if ($base_de_datos->inTransaction()) {
            $base_de_datos->rollBack();
        }
        throw $txnError;
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'error' => 'Error eliminando favorita',
        'detail' => $e->getMessage()
    ]);
}



