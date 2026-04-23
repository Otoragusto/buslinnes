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
validarTokenJWT(['admin']); // Solo admin puede gestionar dispositivos GPS

include_once "../base_de_datos.php";

$sentencia = $base_de_datos->query("
    SELECT id_dispositivo, id_bus, imei, modelo, descripcion, ultimo_ping,
           fec_insert, usr_insert, usr_delete, fec_delete
    FROM tab_dispositivos_gps
    ORDER BY fec_insert DESC
");
$dispositivos_gps = $sentencia->fetchAll(PDO::FETCH_OBJ);

// Contar dispositivos eliminados
$dispositivosEliminados = array_filter($dispositivos_gps, function($dispositivo) {
    return !empty($dispositivo->fec_delete);
});
?>

<?php include_once "encab_dispositivos_gps.php"; ?>
<main class="main-container">
<div class="row">
    <div class="col-12">
        <!-- Encabezado principal ajustado para mantener jerarquía clara (nivel H1) -->
        <h1>Dispositivos GPS Registrados</h1>

        <div class="d-flex gap-3 mb-4">
            <span class="badge bg-primary p-2">Total: <?php echo count($dispositivos_gps); ?> dispositivos</span>
            <!-- Botón accesible en lugar de span para permitir foco y activación por teclado -->
            <button type="button" class="badge bg-danger p-2" id="btnEliminados" style="cursor:pointer;" aria-haspopup="dialog" aria-controls="modalEliminados">Eliminados: <?php echo count($dispositivosEliminados); ?></button>
        </div>

        <!-- Modal flotante para dispositivos eliminados -->
        <div class="modal fade" id="modalEliminados" tabindex="-1" aria-labelledby="modalEliminadosLabel" aria-hidden="true">
          <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                            <div class="modal-header bg-danger text-white">
                                <!-- Ajuste de jerarquía: usar H2 con clase para mantener estilo visual -->
                                <h2 class="modal-title h5" id="modalEliminadosLabel">Dispositivos GPS Eliminados</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
              </div>
              <div class="modal-body">
                <?php if (count($dispositivosEliminados) === 0): ?>
                  <div class="alert alert-info">No hay dispositivos GPS eliminados.</div>
                <?php else: ?>
                  <div class="table-responsive">
                                        <!-- Tabla con caption descriptivo y encabezados con scope -->
                                        <table class="table table-bordered" aria-labelledby="modalEliminadosLabel">
                                            <caption style="position:absolute; width:1px; height:1px; padding:0; margin:-1px; overflow:hidden; clip:rect(0,0,0,0); border:0;">Listado de dispositivos GPS eliminados</caption>
                      <thead class="table-danger">
                        <tr>
                                                    <th scope="col">ID</th>
                                                    <th scope="col">Bus</th>
                                                    <th scope="col">IMEI</th>
                                                    <th scope="col">Modelo</th>
                                                    <th scope="col">Descripción</th>
                                                    <th scope="col">Último Ping</th>
                                                    <th scope="col">Eliminado por</th>
                                                    <th scope="col">Fecha</th>
                                                    <th scope="col">Acciones</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php foreach ($dispositivosEliminados as $dispositivo): ?>
                                                    <tr>
                                                        <td data-label="ID"><?php echo $dispositivo->id_dispositivo; ?></td>
                                                        <td data-label="Bus"><?php echo $dispositivo->id_bus; ?></td>
                                                        <td data-label="IMEI"><?php echo htmlspecialchars($dispositivo->imei); ?></td>
                                                        <td data-label="Modelo"><?php echo htmlspecialchars($dispositivo->modelo ?? 'N/A'); ?></td>
                                                        <td data-label="Descripción"><?php echo htmlspecialchars($dispositivo->descripcion ?? 'N/A'); ?></td>
                                                        <td data-label="Último Ping"><?php echo $dispositivo->ultimo_ping ? date('d/m/Y H:i', strtotime($dispositivo->ultimo_ping)) : 'Nunca'; ?></td>
                                                        <td data-label="Eliminado por"><?php echo htmlspecialchars($dispositivo->usr_delete); ?></td>
                                                        <td data-label="Fecha"><?php echo date('d/m/Y H:i', strtotime($dispositivo->fec_delete)); ?></td>
                                                        <td data-label="Acciones">
                                                            <form method="post" action="restore_dispositivos_gps.php" style="display:inline;">
                                                                <input type="hidden" name="id_dispositivo" value="<?php echo $dispositivo->id_dispositivo; ?>">
                                                                <button type="submit" class="btn btn-sm btn-success" onclick="return confirm('¿Restaurar este dispositivo GPS?')">
                                                                    <i class="fas fa-undo"></i> Restaurar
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

        <!-- Tabla principal de dispositivos GPS -->
        <div class="table-responsive">
            <!-- Tabla con caption descriptivo y encabezados con scope -->
            <table class="table table-striped table-hover">
                <caption style="position:absolute; width:1px; height:1px; padding:0; margin:-1px; overflow:hidden; clip:rect(0,0,0,0); border:0;">Listado completo de dispositivos GPS registrados</caption>
                <thead class="table-dark">
                    <tr>
                        <th scope="col">ID</th>
                        <th scope="col">Bus</th>
                        <th scope="col">IMEI</th>
                        <th scope="col">Modelo</th>
                        <th scope="col">Descripción</th>
                        <th scope="col">Último Ping</th>
                        <th scope="col">Estado</th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($dispositivos_gps as $dispositivo): ?>
                        <?php if (empty($dispositivo->fec_delete)): // Solo mostrar no eliminados ?>
                            <tr>
                                <td data-label="ID"><?php echo $dispositivo->id_dispositivo; ?></td>
                                <td data-label="Bus"><?php echo $dispositivo->id_bus; ?></td>
                                <td data-label="IMEI"><?php echo htmlspecialchars($dispositivo->imei); ?></td>
                                <td data-label="Modelo"><?php echo htmlspecialchars($dispositivo->modelo ?? 'N/A'); ?></td>
                                <td data-label="Descripción"><?php echo htmlspecialchars($dispositivo->descripcion ?? 'N/A'); ?></td>
                                <td data-label="Último Ping"><?php echo $dispositivo->ultimo_ping ? date('d/m/Y H:i', strtotime($dispositivo->ultimo_ping)) : 'Nunca'; ?></td>
                                <td data-label="Estado">
                                    <?php
                                    $estadoClass = $dispositivo->ultimo_ping && strtotime($dispositivo->ultimo_ping) > strtotime('-1 hour') ? 'success' : 'warning';
                                    $estadoText = $dispositivo->ultimo_ping && strtotime($dispositivo->ultimo_ping) > strtotime('-1 hour') ? 'Activo' : 'Inactivo';
                                    ?>
                                    <span class="badge bg-<?php echo $estadoClass; ?>"><?php echo $estadoText; ?></span>
                                </td>
                                <td data-label="Acciones">
                                    <div class="btn-group" role="group" aria-label="Acciones para dispositivo <?php echo $dispositivo->id_dispositivo; ?>">
                                        <a href="editar_dispositivos_gps.php?id_dispositivo=<?php echo $dispositivo->id_dispositivo; ?>" class="btn btn-sm btn-primary">
                                            <i class="fas fa-edit"></i> Editar
                                        </a>
                                        <form method="post" action="eliminar_dispositivos_gps.php" style="display:inline;">
                                            <input type="hidden" name="id_dispositivo" value="<?php echo $dispositivo->id_dispositivo; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('¿Eliminar este dispositivo GPS?')">
                                                <i class="fas fa-trash"></i> Eliminar
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if (count($dispositivos_gps) === 0 || (count($dispositivos_gps) === count($dispositivosEliminados))): ?>
            <div class="alert alert-info text-center">
                <h4>No hay dispositivos GPS registrados</h4>
            </div>
        <?php endif; ?>
    </div>
</div>
</main>

<?php include_once "../pie.php"; ?>

<!-- Bootstrap JS -->
<script src="/buslinnes/assets/js/bootstrap.bundle.min.js"></script>
<script>
// Modal de eliminados
document.getElementById('btnEliminados').addEventListener('click', function() {
    const modal = new bootstrap.Modal(document.getElementById('modalEliminados'));
    modal.show();
});
</script>