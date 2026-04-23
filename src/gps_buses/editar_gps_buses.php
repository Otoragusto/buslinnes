<?php
header('Content-Type: text/html; charset=utf-8');

// === SEGURIDAD: Proteccion anti-scraping y CSRF ===
require_once __DIR__ . '/../../app/SecurityMiddleware.php';

SecurityMiddleware::protect([
    'csrf' => false,  // GET no requiere CSRF
    'rateLimit' => true,
    'origin' => true,
    'userAgent' => true,
    'securityHeaders' => true
]);
// === FIN SEGURIDAD ===

/*
CRUD con PostgreSQL y PHP
Autor: alexndrcastt
Editar registro GPS de bus
*/

if (!defined('VALIDAR_JWT_MANUAL')) define('VALIDAR_JWT_MANUAL', true);
require_once __DIR__ . '/../validar_jwt.php';
validarTokenJWT(['admin']);

if (!isset($_GET['id_gps_registro'])) {
    echo 'No se especificó el registro GPS a editar';
    exit();
}

$id_gps_registro = (int) $_GET['id_gps_registro'];
if ($id_gps_registro <= 0) {
    echo 'ID de registro GPS inválido';
    exit();
}

include_once '../base_de_datos.php';

$sentencia = $base_de_datos->prepare('SELECT id_gps_registro, id_bus, imei, lat, lng, fecha, usr_insert, fec_delete FROM tab_gps_buses WHERE id_gps_registro = ? AND fec_delete IS NULL LIMIT 1;');
$sentencia->execute([$id_gps_registro]);
$registro = $sentencia->fetchObject();

if (!$registro) {
    echo 'No existe ningún registro GPS con ese ID';
    exit();
}

$buses = $base_de_datos->query("SELECT id_bus FROM tab_buses WHERE fec_delete IS NULL ORDER BY id_bus;")->fetchAll(PDO::FETCH_OBJ);
?>

<?php include_once 'encab_gps_buses.php'; ?>
<main class="main-container">
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h1 class="h5 mb-0">Editar Registro GPS de Bus</h1>
                </div>
                <div class="card-body">
                    <form action="update_gps_buses.php" method="POST">
                        <input type="hidden" name="id_gps_registro" value="<?php echo (int) $registro->id_gps_registro; ?>">

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label for="id_bus" class="form-label">Bus</label>
                                    <select name="id_bus" id="id_bus" class="form-select" required>
                                        <option value="" disabled>Seleccione bus</option>
                                        <?php foreach ($buses as $bus): ?>
                                            <option value="<?php echo htmlspecialchars($bus->id_bus, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $bus->id_bus === $registro->id_bus ? 'selected' : ''; ?>><?php echo htmlspecialchars($bus->id_bus, ENT_QUOTES, 'UTF-8'); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="form-group mb-3">
                                    <label for="imei" class="form-label">IMEI</label>
                                    <input type="text" name="imei" id="imei" class="form-control" value="<?php echo htmlspecialchars($registro->imei ?? '', ENT_QUOTES, 'UTF-8'); ?>" maxlength="32" required>
                                </div>

                                <div class="form-group mb-3">
                                    <label for="lat" class="form-label">Latitud</label>
                                    <input type="number" step="0.0000001" name="lat" id="lat" class="form-control" value="<?php echo htmlspecialchars($registro->lat, ENT_QUOTES, 'UTF-8'); ?>" required>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label for="lng" class="form-label">Longitud</label>
                                    <input type="number" step="0.0000001" name="lng" id="lng" class="form-control" value="<?php echo htmlspecialchars($registro->lng, ENT_QUOTES, 'UTF-8'); ?>" required>
                                </div>

                                <div class="form-group mb-3">
                                    <label for="fecha" class="form-label">Fecha</label>
                                    <input type="datetime-local" name="fecha" id="fecha" class="form-control" value="<?php echo date('Y-m-d\TH:i', strtotime($registro->fecha)); ?>" required>
                                </div>

                                <div class="form-group mb-3">
                                    <label class="form-label">Registrado por</label>
                                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($registro->usr_insert, ENT_QUOTES, 'UTF-8'); ?>" disabled>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2 mt-4">
                            <a href="listar_gps_buses.php" class="btn btn-secondary">
                                <i class="fas fa-arrow-left me-1"></i> Volver
                            </a>
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-save me-1"></i> Guardar cambios
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include_once '../pie.php'; ?>