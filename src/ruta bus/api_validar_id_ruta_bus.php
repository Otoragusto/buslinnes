<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$raw = isset($_GET['id_ruta_bus']) ? trim((string) $_GET['id_ruta_bus']) : '';
if ($raw === '' || !preg_match('/^[0-9]+$/', $raw)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'id_invalido']);
    exit;
}

$id = (int) $raw;

include_once __DIR__ . '/../base_de_datos.php';

$existe = false;
try {
    // Preferir versiones con fec_delete; fallback si la columna no existe.
    try {
        $stmt = $base_de_datos->prepare("SELECT 1 FROM tab_ruta_bus WHERE id_ruta_bus = ? AND fec_delete IS NULL LIMIT 1;");
        $stmt->execute([$id]);
        $existe = (bool) $stmt->fetchColumn();
    } catch (PDOException $e) {
        $stmt = $base_de_datos->prepare("SELECT 1 FROM tab_ruta_bus WHERE id_ruta_bus = ? LIMIT 1;");
        $stmt->execute([$id]);
        $existe = (bool) $stmt->fetchColumn();
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'db_error']);
    exit;
}

echo json_encode(['ok' => true, 'exists' => $existe]);
exit;

