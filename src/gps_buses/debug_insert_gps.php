<?php
header('Content-Type: text/html; charset=utf-8');

// === SEGURIDAD: Proteccion anti-scraping y CSRF ===
require_once __DIR__ . '/../../app/SecurityMiddleware.php';

SecurityMiddleware::protect([
    'csrf' => false,
    'rateLimit' => true,
    'origin' => true,
    'userAgent' => true,
    'securityHeaders' => true
]);
// === FIN SEGURIDAD ===

if (!defined('VALIDAR_JWT_MANUAL')) define('VALIDAR_JWT_MANUAL', true);
require_once __DIR__ . '/../validar_jwt.php';
validarTokenJWT(['admin']);

include_once '../base_de_datos.php';

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Debug - Insertar GPS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-4">
<div class="container-fluid">
    <h1 class="mb-4">🔧 Debug - Insertar Registro GPS</h1>
    
    <?php if ($_SERVER['REQUEST_METHOD'] === 'POST'): ?>
        <div class="alert alert-info">
            <h4>Datos Enviados:</h4>
            <pre><?php 
                $id_bus = trim((string) ($_POST['id_bus'] ?? ''));
                $lat = trim((string) ($_POST['lat'] ?? ''));
                $lng = trim((string) ($_POST['lng'] ?? ''));
                $imei = trim((string) ($_POST['imei'] ?? ''));
                
                echo "id_bus: " . htmlspecialchars($id_bus) . "\n";
                echo "lat: " . htmlspecialchars($lat) . "\n";
                echo "lng: " . htmlspecialchars($lng) . "\n";
                echo "imei: " . htmlspecialchars($imei ?: '(vacío)') . "\n";
            ?></pre>
        </div>
        
        <div class="card mt-3">
            <div class="card-header bg-warning">
                <h5>Validaciones Previas</h5>
            </div>
            <div class="card-body">
                <?php
                // Convertir a float
                $lat_float = (float) $lat;
                $lng_float = (float) $lng;
                $imei_clean = $imei ? $imei : null;
                
                echo "<strong>✓ Valores convertidos:</strong><br>";
                echo "lat (float): $lat_float<br>";
                echo "lng (float): $lng_float<br>";
                echo "imei (null si vacío): " . ($imei_clean ?: 'NULL') . "<br><br>";
                
                // Validar bus
                echo "<strong>✓ Validando Bus:</strong><br>";
                $busStmt = $base_de_datos->prepare('SELECT id_bus, tipo_bus FROM tab_buses WHERE id_bus = ? AND fec_delete IS NULL LIMIT 1;');
                $busStmt->execute([$id_bus]);
                $busData = $busStmt->fetch(PDO::FETCH_ASSOC);
                
                if ($busData) {
                    echo "✅ Bus EXISTE: " . htmlspecialchars($busData['id_bus']) . " (Tipo: {$busData['tipo_bus']})<br>";
                } else {
                    echo "❌ Bus NO EXISTE<br>";
                }
                echo "<br>";
                
                // Validar rangos
                echo "<strong>✓ Validando Rangos:</strong><br>";
                if ($lat_float < -90 || $lat_float > 90) {
                    echo "❌ Latitud fuera de rango: $lat_float<br>";
                } else {
                    echo "✅ Latitud en rango: $lat_float<br>";
                }
                
                if ($lng_float < -180 || $lng_float > 180) {
                    echo "❌ Longitud fuera de rango: $lng_float<br>";
                } else {
                    echo "✅ Longitud en rango: $lng_float<br>";
                }
                echo "<br>";
                
                // Validar IMEI si existe
                if ($imei_clean) {
                    echo "<strong>✓ Validando IMEI:</strong><br>";
                    $imeiStmt = $base_de_datos->prepare('SELECT imei FROM tab_dispositivos_gps WHERE imei = ? AND fec_delete IS NULL LIMIT 1;');
                    $imeiStmt->execute([$imei_clean]);
                    $imeiData = $imeiStmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($imeiData) {
                        echo "✅ IMEI EXISTE: " . htmlspecialchars($imeiData['imei']) . "<br>";
                    } else {
                        echo "❌ IMEI NO EXISTE<br>";
                    }
                    echo "<br>";
                }
                ?>
            </div>
        </div>
        
        <div class="card mt-3">
            <div class="card-header bg-info text-white">
                <h5>Intentando Insertar...</h5>
            </div>
            <div class="card-body">
                <?php
                try {
                    if (!$busData) {
                        echo '<div class="alert alert-danger">❌ No se puede insertar: el bus no existe</div>';
                    } else {
                        // Intentar insertar
                        $insertStmt = $base_de_datos->prepare('SELECT fun_insert_gps_buses(?, ?, ?, ?);');
                        $insertStmt->execute([
                            $id_bus,
                            $lat_float,
                            $lng_float,
                            $imei_clean
                        ]);
                        
                        $resultado = $insertStmt->fetchColumn();
                        
                        if ($resultado) {
                            echo '<div class="alert alert-success">✅ ¡Registro insertado exitosamente!</div>';
                        } else {
                            echo '<div class="alert alert-danger">❌ La función retornó FALSE - No se insertó</div>';
                        }
                    }
                } catch (PDOException $e) {
                    echo '<div class="alert alert-danger">';
                    echo '<strong>Error PDO:</strong><br>';
                    echo htmlspecialchars($e->getMessage());
                    echo '</div>';
                } catch (Exception $e) {
                    echo '<div class="alert alert-danger">';
                    echo '<strong>Error General:</strong><br>';
                    echo htmlspecialchars($e->getMessage());
                    echo '</div>';
                }
                ?>
            </div>
        </div>
        
        <a href="debug_insert_gps.php" class="btn btn-secondary mt-3">Volver al Formulario</a>
        
    <?php else: ?>
        
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5>Formulario de Test</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label for="id_bus" class="form-label">Bus *</label>
                                <select name="id_bus" id="id_bus" class="form-select" required>
                                    <option value="">-- Selecciona un bus --</option>
                                    <?php
                                    $buses = $base_de_datos->query('SELECT id_bus FROM tab_buses WHERE fec_delete IS NULL ORDER BY id_bus')->fetchAll(PDO::FETCH_OBJ);
                                    foreach ($buses as $bus) {
                                        echo '<option value="' . htmlspecialchars($bus->id_bus) . '">' . htmlspecialchars($bus->id_bus) . '</option>';
                                    }
                                    ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label for="imei" class="form-label">IMEI (Opcional)</label>
                                <select name="imei" id="imei" class="form-select">
                                    <option value="">-- Sin IMEI --</option>
                                    <?php
                                    $imeis = $base_de_datos->query('SELECT DISTINCT imei FROM tab_dispositivos_gps WHERE fec_delete IS NULL AND imei IS NOT NULL ORDER BY imei')->fetchAll(PDO::FETCH_OBJ);
                                    foreach ($imeis as $item) {
                                        echo '<option value="' . htmlspecialchars($item->imei) . '">' . htmlspecialchars($item->imei) . '</option>';
                                    }
                                    ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label for="lat" class="form-label">Latitud *</label>
                                <input type="number" name="lat" id="lat" step="0.0000001" class="form-control" 
                                       placeholder="Ej. 4.710989" required value="4.710989">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label for="lng" class="form-label">Longitud *</label>
                                <input type="number" name="lng" id="lng" step="0.0000001" class="form-control" 
                                       placeholder="Ej. -74.072092" required value="-74.072092">
                            </div>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-bug me-2"></i>Test Insertar
                    </button>
                    <a href="listar_gps_buses.php" class="btn btn-secondary">Volver</a>
                </form>
            </div>
        </div>
        
    <?php endif; ?>
    
</div>
</body>
</html>
