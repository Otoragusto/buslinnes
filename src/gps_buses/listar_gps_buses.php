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
if (!defined('VALIDAR_JWT_MANUAL')) define('VALIDAR_JWT_MANUAL', true);
require_once __DIR__ . '/../validar_jwt.php';
validarTokenJWT(['admin']);

include_once "../base_de_datos.php";

$sentencia = $base_de_datos->query("
    SELECT id_gps_registro, id_bus, imei, lat, lng, fecha, usr_insert, usr_delete, fec_delete
    FROM tab_gps_buses
    ORDER BY fecha DESC
");
$gps_buses = $sentencia->fetchAll(PDO::FETCH_OBJ);

// Contar registros eliminados
$gpsBusesEliminados = array_filter($gps_buses, function($registro) {
    return !empty($registro->fec_delete);
});
?>

<?php include_once "encab_gps_buses.php"; ?>
<main class="main-container">
<div class="row">
    <div class="col-12">
        <h1>Registros GPS de Buses</h1>

        <div class="d-flex gap-3 mb-4">
            </a>
            <span class="badge bg-primary p-2">Total: <?php echo count($gps_buses); ?> registros</span>
            <button type="button" class="badge bg-danger p-2" id="btnEliminados" style="cursor:pointer;" aria-haspopup="dialog" aria-controls="modalEliminados">Eliminados: <?php echo count($gpsBusesEliminados); ?></button>
        </div>

        <div class="modal fade" id="modalEliminados" tabindex="-1" aria-labelledby="modalEliminadosLabel" aria-hidden="true">
          <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
              <div class="modal-header bg-danger text-white">
                <h2 class="modal-title h5" id="modalEliminadosLabel">Registros GPS Eliminados</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
              </div>
              <div class="modal-body">
                <?php if (count($gpsBusesEliminados) === 0): ?>
                  <div class="alert alert-info">No hay registros GPS eliminados.</div>
                <?php else: ?>
                  <div class="table-responsive">
                    <table class="table table-bordered" aria-labelledby="modalEliminadosLabel">
                      <caption style="position:absolute; width:1px; height:1px; padding:0; margin:-1px; overflow:hidden; clip:rect(0,0,0,0); border:0;">Listado de registros GPS eliminados</caption>
                      <thead class="table-danger">
                        <tr>
                            <th scope="col">ID</th>
                            <th scope="col">Bus</th>
                            <th scope="col">IMEI</th>
                            <th scope="col">Latitud</th>
                            <th scope="col">Longitud</th>
                            <th scope="col">Eliminado por</th>
                            <th scope="col">Fecha</th>
                            <th scope="col">Acción</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php foreach ($gpsBusesEliminados as $registro): ?>
                        <tr>
                            <td data-label="ID"><?php echo $registro->id_gps_registro; ?></td>
                            <td data-label="Bus"><?php echo htmlspecialchars($registro->id_bus, ENT_QUOTES, 'UTF-8'); ?></td>
                            <td data-label="IMEI"><?php echo htmlspecialchars($registro->imei ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?></td>
                            <td data-label="Latitud"><?php echo htmlspecialchars($registro->lat, ENT_QUOTES, 'UTF-8'); ?></td>
                            <td data-label="Longitud"><?php echo htmlspecialchars($registro->lng, ENT_QUOTES, 'UTF-8'); ?></td>
                            <td data-label="Eliminado por"><?php echo htmlspecialchars($registro->usr_delete ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?></td>
                            <td data-label="Fecha"><?php echo date('d/m/Y H:i', strtotime($registro->fec_delete)); ?></td>
                            <td>
                              <form method="POST" action="restore_gps_buses.php" onsubmit="return confirm('¿Restaurar este registro GPS?');" style="display:inline-block;">
                                <input type="hidden" name="id_gps_registro" value="<?php echo $registro->id_gps_registro; ?>">
                                <button type="submit" class="btn btn-sm btn-restore">
                                  <i class="fas fa-trash-restore"></i> Restaurar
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
                <table class="table table-hover" aria-describedby="tablaGPSCaption">
                    <caption id="tablaGPSCaption" style="position:absolute; width:1px; height:1px; padding:0; margin:-1px; overflow:hidden; clip:rect(0,0,0,0); border:0;">Listado de posiciones GPS registradas para buses</caption>
                    <thead class="table-primary">
                        <tr>
                            <th scope="col">ID Registro</th>
                            <th scope="col">Bus</th>
                            <th scope="col">IMEI</th>
                            <th scope="col">Latitud</th>
                            <th scope="col">Longitud</th>
                            <th scope="col">Fecha</th>
                            <th scope="col">Insertado por</th>
                            <th scope="col">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($gps_buses) === 0): ?>
                            <tr><td colspan="8" class="text-center">No hay registros GPS de buses.</td></tr>
                        <?php else: ?>
                            <?php foreach ($gps_buses as $registro): 
                                $eliminado = !empty($registro->fec_delete);
                                if ($eliminado) continue; 
                            ?>
                            <tr>
                                <td data-label="ID Registro"><?php echo $registro->id_gps_registro; ?></td>
                                <td data-label="Bus"><?php echo htmlspecialchars($registro->id_bus, ENT_QUOTES, 'UTF-8'); ?></td>
                                <td data-label="IMEI"><?php echo htmlspecialchars($registro->imei ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?></td>
                                <td data-label="Latitud"><?php echo htmlspecialchars($registro->lat, ENT_QUOTES, 'UTF-8'); ?></td>
                                <td data-label="Longitud"><?php echo htmlspecialchars($registro->lng, ENT_QUOTES, 'UTF-8'); ?></td>
                                <td data-label="Fecha"><?php echo date('d/m/Y H:i:s', strtotime($registro->fecha)); ?></td>
                                <td data-label="Insertado por"><?php echo htmlspecialchars($registro->usr_insert, ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="actions-cell" data-label="Acciones">
                                    <a class="btn btn-warning btn-sm" href="editar_gps_buses.php?id_gps_registro=<?php echo urlencode((string) $registro->id_gps_registro); ?>" aria-label="Editar registro GPS <?php echo $registro->id_gps_registro; ?>">
                                        <i class="fas fa-edit" aria-hidden="true"></i>
                                    </a>
                                    <form method="POST" action="eliminar_gps_buses.php" onsubmit="return confirm('¿Seguro que deseas eliminar este registro GPS?');" style="display: inline-block;">
                                        <input type="hidden" name="id_gps_registro" value="<?php echo $registro->id_gps_registro; ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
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
                <?php if (count($gps_buses) === 0): ?>
                    <div class="col-12">
                        <div class="alert alert-info">No hay registros GPS de buses.</div>
                    </div>
                <?php else: ?>
                    <?php foreach ($gps_buses as $registro): 
                        $eliminado = !empty($registro->fec_delete);
                        if ($eliminado) continue; 
                    ?>
                    <div class="col-12 mb-3">
                        <div class="card <?php echo $eliminado ? 'registro-eliminado' : ''; ?>">
                            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                                <h3 class="mb-0 h5">Registro GPS #<?php echo $registro->id_gps_registro; ?></h3>
                                <div class="d-flex gap-2">
                                    <a class="btn btn-warning btn-sm" href="editar_gps_buses.php?id_gps_registro=<?php echo urlencode((string) $registro->id_gps_registro); ?>" aria-label="Editar registro GPS <?php echo $registro->id_gps_registro; ?>">
                                        <i class="fas fa-edit" aria-hidden="true"></i>
                                    </a>
                                </div>
                            </div>
                            <div class="card-body">
                                <ul class="list-group list-group-flush">
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <strong>Bus:</strong>
                                        <span><?php echo htmlspecialchars($registro->id_bus, ENT_QUOTES, 'UTF-8'); ?></span>
                                    </li>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <strong>IMEI:</strong>
                                        <span><?php echo htmlspecialchars($registro->imei ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?></span>
                                    </li>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <strong>Latitud:</strong>
                                        <span><?php echo htmlspecialchars($registro->lat, ENT_QUOTES, 'UTF-8'); ?></span>
                                    </li>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <strong>Longitud:</strong>
                                        <span><?php echo htmlspecialchars($registro->lng, ENT_QUOTES, 'UTF-8'); ?></span>
                                    </li>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <strong>Fecha:</strong>
                                        <span><?php echo date('d/m/Y H:i:s', strtotime($registro->fecha)); ?></span>
                                    </li>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <strong>Insertado por:</strong>
                                        <span><?php echo htmlspecialchars($registro->usr_insert, ENT_QUOTES, 'UTF-8'); ?></span>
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

<script src="../../assets/js/bootstrap.bundle.min.js"></script>
<script src="../../assets/js/modalEliminados.js"></script>

