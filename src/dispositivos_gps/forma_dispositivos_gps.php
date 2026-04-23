<?php
// === Configurar encoding UTF-8 ===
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
@Carlos Eduardo Perez Rueda
2023

Adaptado por
@alexndrcastt
2025
=================================================================
Formulario para agregar nuevos dispositivos GPS al sistema
=================================================================
*/

?>

<?php
if (!defined('VALIDAR_JWT_MANUAL')) define('VALIDAR_JWT_MANUAL', true);
require_once __DIR__ . '/../validar_jwt.php';
validarTokenJWT(['admin']);

include_once "../base_de_datos.php";
include_once "encab_dispositivos_gps.php";
?>
<main class="main-container">
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h1 class="h5 mb-0">Agregar Nuevo Dispositivo GPS</h1>
                </div>
                <div class="card-body">
                    <form action="insertar_dispositivos_gps.php" method="POST">
                        <div class="row">
                            <!-- Columna 1 -->
                            <div class="col-md-6">
                                <?php
                                $sentencia = $base_de_datos->query("SELECT id_bus FROM tab_buses WHERE fec_delete IS NULL ORDER BY id_bus");
                                $buses = $sentencia->fetchAll(PDO::FETCH_OBJ);
                                ?>
                                <div class="form-group mb-3">
                                    <label for="id_bus" class="form-label">ID Bus</label>
                                    <select name="id_bus" id="id_bus" class="form-select" required>
                                        <option value="" disabled selected>Seleccione bus</option>
                                        <?php foreach($buses as $bus): ?>
                                            <option value="<?php echo htmlspecialchars($bus->id_bus, ENT_QUOTES, 'UTF-8') ?>"><?php echo htmlspecialchars($bus->id_bus, ENT_QUOTES, 'UTF-8') ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="form-group mb-3">
                                    <label for="imei" class="form-label">IMEI</label>
                                    <input required name="imei" type="text" id="imei" class="form-control" placeholder="Número IMEI del dispositivo" pattern="[0-9]{15}" maxlength="15" title="El IMEI debe tener exactamente 15 dígitos">
                                </div>

                            </div>
                            <!-- Columna 2 -->
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label for="modelo" class="form-label">Modelo</label>
                                    <input name="modelo" type="text" id="modelo" class="form-control" placeholder="Modelo del dispositivo GPS" maxlength="100">
                                </div>

                                <div class="form-group mb-3">
                                    <label for="descripcion" class="form-label">Descripción</label>
                                    <textarea name="descripcion" id="descripcion" class="form-control" rows="3" placeholder="Descripción del dispositivo GPS" maxlength="255"></textarea>
                                </div>

                            </div>
                        </div>

                        <div class="d-flex justify-content-between mt-4">
                            <a href="listar_dispositivos_gps.php" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Cancelar
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Guardar Dispositivo GPS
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