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
Formulario para agregar nuevos seguros de bus al sistema
=================================================================
*/

?>

<?php
if (!defined('VALIDAR_JWT_MANUAL')) define('VALIDAR_JWT_MANUAL', true);
require_once __DIR__ . '/../validar_jwt.php';
validarTokenJWT(['admin', 'conductor']);

include_once "../base_de_datos.php";
include_once "encab_seguro_bus.php";
?>
<main class="main-container">
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h1 class="h5 mb-0">Agregar Nuevo Seguro de Bus</h1>
                </div>
                <div class="card-body">
                    <form action="insertar_seguro_bus.php" method="POST">
                        <div class="row">
                            <!-- Columna 1 -->
                            <div class="col-md-6">
                                <!-- ID Bus -->
                                <?php
                                $sentencia = $base_de_datos->query("SELECT id_bus FROM tab_buses WHERE fec_delete IS NULL ORDER BY id_bus");
                                $buses = $sentencia->fetchAll(PDO::FETCH_OBJ);
                                ?>
                                <div class="form-group mb-3">
                                    <label for="id_bus" class="form-label">Bus (Matrícula)</label>
                                    <select name="id_bus" id="id_bus" class="form-select" required>
                                        <option value="" disabled selected>Seleccione bus</option>
                                        <?php foreach($buses as $bus): ?>
                                            <option value="<?php echo htmlspecialchars($bus->id_bus, ENT_QUOTES, 'UTF-8') ?>"><?php echo htmlspecialchars($bus->id_bus, ENT_QUOTES, 'UTF-8') ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <!-- SOAT Número: 17 caracteres alfanuméricos -->
                                <div class="form-group mb-3">
                                    <label for="soat_num" class="form-label">Número SOAT</label>
                                    <input required name="soat_num" type="text" id="soat_num" class="form-control" placeholder="Código alfanumérico de 17 dígitos" maxlength="17" pattern="[A-Za-z0-9]{17}" title="Debe tener exactamente 17 caracteres alfanuméricos" oninput="this.value = this.value.toUpperCase()">
                                </div>

                                <!-- SOAT Vencimiento: fecha futura -->
                                <div class="form-group mb-3">
                                    <label for="soat_venc" class="form-label">Fecha Vencimiento SOAT</label>
                                    <input required name="soat_venc" type="date" id="soat_venc" class="form-control" min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>">
                                </div>

                                <!-- SOAT Aseguradora: al menos 3 caracteres -->
                                <div class="form-group mb-3">
                                    <label for="soat_aseguradora" class="form-label">Aseguradora SOAT</label>
                                    <input required name="soat_aseguradora" type="text" id="soat_aseguradora" class="form-control" placeholder="Nombre de la aseguradora" minlength="3" title="Debe tener al menos 3 caracteres">
                                </div>

                                <!-- RCC Número: 12 caracteres alfanuméricos -->
                                <div class="form-group mb-3">
                                    <label for="rcc_num_poliza" class="form-label">Póliza RCC (Responsabilidad Civil Contractual)</label>
                                    <input required name="rcc_num_poliza" type="text" id="rcc_num_poliza" class="form-control" placeholder="Código alfanumérico de 12 dígitos" maxlength="12" pattern="[A-Za-z0-9]{12}" title="Debe tener exactamente 12 caracteres alfanuméricos" oninput="this.value = this.value.toUpperCase()">
                                </div>

                                <!-- RCC Vencimiento: fecha futura -->
                                <div class="form-group mb-3">
                                    <label for="rcc_venc" class="form-label">Fecha Vencimiento RCC</label>
                                    <input required name="rcc_venc" type="date" id="rcc_venc" class="form-control" min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>">
                                </div>
                            </div>

                            <!-- Columna 2 -->
                            <div class="col-md-6">
                                <!-- RCE Número: alfanumérico -->
                                <div class="form-group mb-3">
                                    <label for="rce_num_poliza" class="form-label">Póliza RCE (Responsabilidad Civil Extracontractual)</label>
                                    <input required name="rce_num_poliza" type="text" id="rce_num_poliza" class="form-control" placeholder="Código alfanumérico" pattern="[A-Za-z0-9]+" title="Solo caracteres alfanuméricos" oninput="this.value = this.value.toUpperCase()">
                                </div>

                                <!-- RCE Vencimiento: fecha futura -->
                                <div class="form-group mb-3">
                                    <label for="rce_venc" class="form-label">Fecha Vencimiento RCE</label>
                                    <input required name="rce_venc" type="date" id="rce_venc" class="form-control" min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>">
                                </div>

                                <!-- Exceso Número: 10-15 caracteres alfanuméricos -->
                                <div class="form-group mb-3">
                                    <label for="exceso_num_poliza" class="form-label">Póliza en Exceso</label>
                                    <input required name="exceso_num_poliza" type="text" id="exceso_num_poliza" class="form-control" placeholder="Código alfanumérico de 10-15 dígitos" minlength="10" maxlength="15" pattern="[A-Za-z0-9]{10,15}" title="Debe tener entre 10 y 15 caracteres alfanuméricos" oninput="this.value = this.value.toUpperCase()">
                                </div>

                                <!-- Exceso Vencimiento: fecha futura -->
                                <div class="form-group mb-3">
                                    <label for="exceso_vencimiento" class="form-label">Fecha Vencimiento Póliza Exceso</label>
                                    <input required name="exceso_vencimiento" type="date" id="exceso_vencimiento" class="form-control" min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>">
                                </div>

                                <!-- Exceso Valor Cobertura: decimal positivo -->
                                <div class="form-group mb-3">
                                    <label for="exceso_valor_cobertura" class="form-label">Valor de Cobertura en Exceso</label>
                                    <input required name="exceso_valor_cobertura" type="number" id="exceso_valor_cobertura" class="form-control" placeholder="Monto de cobertura" min="0.01" step="0.01" title="Debe ser un número decimal positivo">
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2 mt-4">
                            <a href="./listar_seguro_bus.php" class="btn btn-warning">
                                <i class="fas fa-arrow-left me-1"></i> Volver
                            </a>
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-save me-1"></i> Guardar
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>
<?php include_once "../pie.php"; ?>