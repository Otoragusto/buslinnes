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
*/
if (!defined('VALIDAR_JWT_MANUAL')) define('VALIDAR_JWT_MANUAL', true);
require_once __DIR__ . '/../validar_jwt.php';
validarTokenJWT(['admin']);

if (!isset($_GET["id_dispositivo"])) {
    echo "No se especificó el dispositivo GPS a editar";
    exit();
}

$id_dispositivo = (int) $_GET["id_dispositivo"];
if ($id_dispositivo <= 0) {
    echo "ID de dispositivo inválido.";
    exit();
}

include_once "../base_de_datos.php";

$sentencia = $base_de_datos->prepare("SELECT id_dispositivo, id_bus, imei, modelo, descripcion, ultimo_ping, usr_insert, fec_insert FROM tab_dispositivos_gps WHERE id_dispositivo = ?;");
$sentencia->execute([$id_dispositivo]);
$dispositivo = $sentencia->fetchObject();

if (!$dispositivo) {
    echo "¡No existe ningún dispositivo GPS con ese ID!";
    exit();
}

// Consultar lista de buses activos
$buses = $base_de_datos->query("SELECT id_bus FROM tab_buses WHERE fec_delete IS NULL ORDER BY id_bus;")->fetchAll(PDO::FETCH_OBJ);
?>

<?php include_once "encab_dispositivos_gps.php"; ?>
<main class="main-container">
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h1 class="h5 mb-0">Editar Dispositivo GPS</h1>
                </div>
                <div class="card-body">
                    <form action="update_dispositivos_gps.php" method="POST">
                        <input type="hidden" name="id_dispositivo" value="<?php echo (int) $dispositivo->id_dispositivo; ?>">
                        <input type="hidden" name="usr_insert" value="<?php echo htmlspecialchars($dispositivo->usr_insert, ENT_QUOTES, 'UTF-8'); ?>">
                        <input type="hidden" name="fec_insert" value="<?php echo date('Y-m-d H:i:s', strtotime($dispositivo->fec_insert)); ?>">

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label for="id_bus" class="form-label">Bus</label>
                                    <select name="id_bus" id="id_bus" class="form-select" required>
                                        <option value="" disabled>Seleccione bus</option>
                                        <?php foreach ($buses as $bus): ?>
                                            <option value="<?php echo htmlspecialchars($bus->id_bus, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $bus->id_bus === $dispositivo->id_bus ? 'selected' : ''; ?>><?php echo htmlspecialchars($bus->id_bus, ENT_QUOTES, 'UTF-8'); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="form-group mb-3">
                                    <label for="imei" class="form-label">IMEI</label>
                                    <input value="<?php echo htmlspecialchars($dispositivo->imei, ENT_QUOTES, 'UTF-8'); ?>" required name="imei" type="text" id="imei" class="form-control" pattern="[0-9]{15}" maxlength="15" title="El IMEI debe tener exactamente 15 dígitos">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label for="modelo" class="form-label">Modelo</label>
                                    <input value="<?php echo htmlspecialchars($dispositivo->modelo ?? '', ENT_QUOTES, 'UTF-8'); ?>" name="modelo" type="text" id="modelo" class="form-control" maxlength="100">
                                </div>

                                <div class="form-group mb-3">
                                    <label for="descripcion" class="form-label">Descripción</label>
                                    <textarea name="descripcion" id="descripcion" class="form-control" rows="3" maxlength="255"><?php echo htmlspecialchars($dispositivo->descripcion ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between mt-4">
                            <a href="listar_dispositivos_gps.php" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Cancelar
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Guardar Cambios
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include_once "../pie.php"; ?>

<script>
// Validación adicional del IMEI
document.getElementById('imei').addEventListener('input', function(e) {
    const imei = e.target.value;
    const imeiPattern = /^[0-9]{15}$/;

    if (imei.length === 15 && !imeiPattern.test(imei)) {
        e.target.setCustomValidity('El IMEI debe contener exactamente 15 dígitos numéricos');
    } else {
        e.target.setCustomValidity('');
    }
});
</script>