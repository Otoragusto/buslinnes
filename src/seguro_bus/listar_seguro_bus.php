<?php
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


/* autor: alexndrcastt */

// Validar JWT antes de mostrar contenido
define('VALIDAR_JWT_MANUAL', true);
require_once __DIR__ . '/../validar_jwt.php';
validarTokenJWT(['admin', 'conductor', 'pasajero']); // Permitir todos los roles para ver seguros

include_once "../base_de_datos.php";

$sentencia = $base_de_datos->query("
    SELECT id_control, id_bus, soat_num, soat_venc, soat_aseguradora, rcc_num_poliza, rcc_venc, rce_num_poliza, rce_venc, exceso_num_poliza, exceso_vencimiento, exceso_valor_cobertura, fec_insert, usr_insert, usr_delete, fec_delete
    FROM tab_seguro_bus
    ORDER BY fec_insert DESC
");
$seguros = $sentencia->fetchAll(PDO::FETCH_OBJ);

// Contar seguros eliminados
$segurosEliminados = array_filter($seguros, function($seguro) {
    return !empty($seguro->fec_delete);
});
?>

<?php include_once "encab_seguro_bus.php"; ?>
<main class="main-container">
<div class="row">
    <div class="col-12">
        <!-- Encabezado principal ajustado para mantener jerarquía clara (nivel H1) -->
        <h1>Seguros de Bus Registrados</h1>
        
        <div class="d-flex gap-3 mb-4">
            <span class="badge bg-primary p-2">Total: <?php echo count($seguros); ?> seguros</span>
            <!-- Botón accesible en lugar de span para permitir foco y activación por teclado -->
            <button type="button" class="badge bg-danger p-2" id="btnEliminados" style="cursor:pointer;" aria-haspopup="dialog" aria-controls="modalEliminados">Eliminados: <?php echo count($segurosEliminados); ?></button>
        </div>
        
        <!-- Modal flotante para seguros eliminados -->
        <div class="modal fade" id="modalEliminados" tabindex="-1" aria-labelledby="modalEliminadosLabel" aria-hidden="true">
          <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                            <div class="modal-header bg-danger text-white">
                                <!-- Ajuste de jerarquía: usar H2 con clase para mantener estilo visual -->
                                <h2 class="modal-title h5" id="modalEliminadosLabel">Seguros Eliminados</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
              </div>
              <div class="modal-body">
                <?php if (count($segurosEliminados) === 0): ?>
                  <div class="alert alert-info">No hay seguros eliminados.</div>
                <?php else: ?>
                  <div class="table-responsive">
                                        <!-- Tabla con caption descriptivo y encabezados con scope -->
                                        <table class="table table-bordered" aria-labelledby="modalEliminadosLabel">
                                            <caption style="position:absolute; width:1px; height:1px; padding:0; margin:-1px; overflow:hidden; clip:rect(0,0,0,0); border:0;">Listado de seguros eliminados</caption>
                      <thead class="table-danger">
                        <tr>
                                                    <th scope="col">ID Control</th>
                                                    <th scope="col">Bus</th>
                                                    <th scope="col">SOAT Num</th>
                                                    <th scope="col">SOAT Venc</th>
                                                    <th scope="col">Aseguradora</th>
                                                    <th scope="col">Eliminado por</th>
                                                    <th scope="col">Fecha</th>
                                                    <th scope="col">Acciones</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php foreach ($segurosEliminados as $seguro): ?>
                                                    <tr>
                                                        <td data-label="ID Control"><?php echo $seguro->id_control; ?></td>
                                                        <td data-label="Bus"><?php echo $seguro->id_bus; ?></td>
                                                        <td data-label="SOAT Num"><?php echo htmlspecialchars($seguro->soat_num); ?></td>
                                                        <td data-label="SOAT Venc"><?php echo date('d/m/Y', strtotime($seguro->soat_venc)); ?></td>
                                                        <td data-label="Aseguradora"><?php echo htmlspecialchars($seguro->soat_aseguradora); ?></td>
                                                        <td data-label="Eliminado por"><?php echo htmlspecialchars($seguro->usr_delete); ?></td>
                                                        <td data-label="Fecha"><?php echo date('d/m/Y H:i', strtotime($seguro->fec_delete)); ?></td>
                                                        <td data-label="Acciones">
                              <form method="POST" action="restore_seguro_bus.php" onsubmit="return confirm('¿Restaurar este seguro?');" style="display:inline-block;">
                                                                <input type="hidden" name="id_control" value="<?php echo htmlspecialchars((string) $seguro->id_control, ENT_QUOTES, 'UTF-8'); ?>">
                                                                <button type="submit" class="btn btn-sm btn-restore" aria-label="Restaurar seguro <?php echo $seguro->id_control; ?>">
                                                                    <i class="fas fa-trash-restore" aria-hidden="true"></i> Restaurar
                                </button>
                              </form>
                            </td>
                          </tr>
                        <?php endforeach; ?>
                      </tbody>
                    </table>
                  </div>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>

        <div class="desktop-view">
            <div class="table-responsive">
                <!-- Tabla principal con caption y encabezados con scope -->
                <table class="table table-hover" aria-describedby="tablaSegurosCaption">
                    <caption id="tablaSegurosCaption" style="position:absolute; width:1px; height:1px; padding:0; margin:-1px; overflow:hidden; clip:rect(0,0,0,0); border:0;">Listado de seguros registrados</caption>
                    <thead class="table-primary">
                        <tr>
                            <th scope="col">ID Control</th>
                            <th scope="col">Bus</th>
                            <th scope="col">SOAT Num</th>
                            <th scope="col">SOAT Venc</th>
                            <th scope="col">Aseguradora</th>
                            <th scope="col">RCC Poliza</th>
                            <th scope="col">RCC Venc</th>
                            <th scope="col">RCE Poliza</th>
                            <th scope="col">RCE Venc</th>
                            <th scope="col">Exceso Poliza</th>
                            <th scope="col">Exceso Venc</th>
                            <th scope="col">Valor Cobertura</th>
                            <th scope="col">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($seguros) === 0): ?>
                            <tr><td colspan="13" class="text-center">No hay seguros registrados.</td></tr>
                        <?php else: ?>
                            <?php foreach ($seguros as $seguro): 
                                $eliminado = !empty($seguro->fec_delete);
                                if ($eliminado) continue; // Ocultar eliminados de la tabla principal
                            ?>
                            <tr class="<?php echo $eliminado ? 'tr-eliminada' : ''; ?>">
                                <td data-label="ID Control"><?php echo $seguro->id_control; ?></td>
                                <td data-label="Bus"><?php echo $seguro->id_bus; ?></td>
                                <td data-label="SOAT Num"><?php echo htmlspecialchars($seguro->soat_num); ?></td>
                                <td data-label="SOAT Venc"><?php echo date('d/m/Y', strtotime($seguro->soat_venc)); ?></td>
                                <td data-label="Aseguradora"><?php echo htmlspecialchars($seguro->soat_aseguradora); ?></td>
                                <td data-label="RCC Poliza"><?php echo htmlspecialchars($seguro->rcc_num_poliza); ?></td>
                                <td data-label="RCC Venc"><?php echo date('d/m/Y', strtotime($seguro->rcc_venc)); ?></td>
                                <td data-label="RCE Poliza"><?php echo htmlspecialchars($seguro->rce_num_poliza); ?></td>
                                <td data-label="RCE Venc"><?php echo date('d/m/Y', strtotime($seguro->rce_venc)); ?></td>
                                <td data-label="Exceso Poliza"><?php echo htmlspecialchars($seguro->exceso_num_poliza); ?></td>
                                <td data-label="Exceso Venc"><?php echo date('d/m/Y', strtotime($seguro->exceso_vencimiento)); ?></td>
                                <td data-label="Valor Cobertura"><?php echo number_format($seguro->exceso_valor_cobertura, 2); ?></td>
                                <td class="actions-cell" data-label="Acciones">
                                    <!-- Acciones aquí si se implementan -->
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <div class="mobile-view">
            <div class="row">
                <?php if (count($seguros) === 0): ?>
                    <div class="col-12">
                        <div class="alert alert-info">No hay seguros registrados.</div>
                    </div>
                <?php else: ?>
                    <?php foreach ($seguros as $seguro): 
                        $eliminado = !empty($seguro->fec_delete);
                        if ($eliminado) continue; // Ocultar eliminados de la vista móvil
                    ?>
                    <div class="col-12 mb-3">
                        <div class="seguro-card card <?php echo $eliminado ? 'registro-eliminado' : ''; ?>">
                            <?php if ($eliminado): ?>
                                <span class="badge-eliminado">ELIMINADO</span>
                            <?php endif; ?>
                            
                            <!-- Card header - Contiene título del seguro y botones -->
                            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                                <!-- Jerarquía: usar H3 con clase h5 para mantener estilo visual -->
                                <h3 class="mb-0 h5">Seguro #<?php echo $seguro->id_control; ?> - Bus <?php echo $seguro->id_bus; ?></h3>
                                
                                <!-- Botones directamente en el header -->
                                <div class="d-flex gap-2">
                                    <!-- Acciones aquí si se implementan -->
                                </div>
                                
                                <?php if ($eliminado): ?>
                                    <div class="small mt-1">
                                        <i class="fas fa-user-times me-1"></i> <?php echo htmlspecialchars($seguro->usr_delete); ?>
                                        <i class="fas fa-clock ms-2 me-1"></i> <?php echo date('d/m/Y H:i', strtotime($seguro->fec_delete)); ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="card-body">
                                <ul class="list-group list-group-flush">
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <strong>SOAT Num: </strong>
                                        <span><?php echo htmlspecialchars($seguro->soat_num); ?></span>
                                    </li>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <strong>SOAT Venc: </strong>
                                        <span><?php echo date('d/m/Y', strtotime($seguro->soat_venc)); ?></span>
                                    </li>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <strong>Aseguradora: </strong>
                                        <span><?php echo htmlspecialchars($seguro->soat_aseguradora); ?></span>
                                    </li>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <strong>RCC Poliza: </strong>
                                        <span><?php echo htmlspecialchars($seguro->rcc_num_poliza); ?></span>
                                    </li>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <strong>RCC Venc: </strong>
                                        <span><?php echo date('d/m/Y', strtotime($seguro->rcc_venc)); ?></span>
                                    </li>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <strong>RCE Poliza: </strong>
                                        <span><?php echo htmlspecialchars($seguro->rce_num_poliza); ?></span>
                                    </li>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <strong>RCE Venc: </strong>
                                        <span><?php echo date('d/m/Y', strtotime($seguro->rce_venc)); ?></span>
                                    </li>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <strong>Exceso Poliza: </strong>
                                        <span><?php echo htmlspecialchars($seguro->exceso_num_poliza); ?></span>
                                    </li>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <strong>Exceso Venc: </strong>
                                        <span><?php echo date('d/m/Y', strtotime($seguro->exceso_vencimiento)); ?></span>
                                    </li>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <strong>Valor Cobertura: </strong>
                                        <span><?php echo number_format($seguro->exceso_valor_cobertura, 2); ?></span>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
</main>
<?php include_once "../pie.php"; ?>

<!-- Bootstrap JS (asegúrate de que esté presente) -->
<script src="../../assets/js/bootstrap.bundle.min.js"></script>
<!-- Script único para el modal de eliminados -->
<script src="../../assets/js/modalEliminados.js"></script>