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
Formulario para registrar un nuevo posicionamiento GPS de bus
Autor: alexndrcastt
*/

if (!defined('VALIDAR_JWT_MANUAL')) define('VALIDAR_JWT_MANUAL', true);
require_once __DIR__ . '/../validar_jwt.php';
validarTokenJWT(['admin']);

include_once '../base_de_datos.php';
$buses = $base_de_datos->query('SELECT id_bus FROM tab_buses WHERE fec_delete IS NULL ORDER BY id_bus;')->fetchAll(PDO::FETCH_OBJ);
$imeis = $base_de_datos->query('SELECT DISTINCT imei FROM tab_dispositivos_gps WHERE fec_delete IS NULL AND imei IS NOT NULL ORDER BY imei;')->fetchAll(PDO::FETCH_OBJ);
?>

<?php include_once 'encab_gps_buses.php'; ?>
<main class="main-container">
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h1 class="h5 mb-0">Agregar Registro GPS de Bus</h1>
                </div>
                <div class="card-body">
                    <form action="insertar_gps_buses.php" method="POST">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label for="id_bus" class="form-label">Bus</label>
                                    <select name="id_bus" id="id_bus" class="form-select" required>
                                        <option value="" disabled selected>Seleccione un bus</option>
                                        <?php foreach ($buses as $bus): ?>
                                            <option value="<?php echo htmlspecialchars($bus->id_bus, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($bus->id_bus, ENT_QUOTES, 'UTF-8'); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="form-group mb-3">
                                    <label for="imei" class="form-label">IMEI (GPS)</label>
                                    <select name="imei" id="imei" class="form-select">
                                        <option value="" selected>-- Sin IMEI (opcional) --</option>
                                        <?php foreach ($imeis as $item): ?>
                                            <option value="<?php echo htmlspecialchars($item->imei, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($item->imei, ENT_QUOTES, 'UTF-8'); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="form-group mb-3">
                                    <label for="lat" class="form-label">Latitud <small class="text-muted">(Automática)</small></label>
                                    <div class="input-group">
                                        <input name="lat" id="lat" type="number" step="0.0000001" class="form-control" placeholder="Cargando ubicación..." readonly required>
                                        <span class="input-group-text" id="lat-status"><i class="fas fa-spinner fa-spin"></i></span>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label for="lng" class="form-label">Longitud <small class="text-muted">(Automática)</small></label>
                                    <div class="input-group">
                                        <input name="lng" id="lng" type="number" step="0.0000001" class="form-control" placeholder="Cargando ubicación..." readonly required>
                                        <span class="input-group-text" id="lng-status"><i class="fas fa-spinner fa-spin"></i></span>
                                    </div>
                                </div>

                                <div class="form-group mb-3">
                                    <label class="form-label">Fecha</label>
                                    <input type="text" class="form-control" value="Se registrará automáticamente" disabled>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2 mt-4">
                            <a href="listar_gps_buses.php" class="btn btn-secondary">
                                <i class="fas fa-arrow-left me-1"></i> Volver
                            </a>
                            <button type="submit" class="btn btn-success" id="submit-btn">
                                <i class="fas fa-save me-1"></i> Guardar
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const latInput = document.getElementById('lat');
    const lngInput = document.getElementById('lng');
    const latStatus = document.getElementById('lat-status');
    const lngStatus = document.getElementById('lng-status');
    const submitBtn = document.getElementById('submit-btn');
    const form = document.querySelector('form');
    
    let geolocationSuccess = false;
    
    // Solicitar geolocalización al cargar la página
    if ('geolocation' in navigator) {
        navigator.geolocation.getCurrentPosition(
            function(position) {
                // Éxito: ubicación obtenida
                const lat = position.coords.latitude;
                const lng = position.coords.longitude;
                
                latInput.value = lat;
                lngInput.value = lng;
                
                // Cambiar iconos a checkmark
                latStatus.innerHTML = '<i class="fas fa-check" style="color: #28a745;"></i>';
                lngStatus.innerHTML = '<i class="fas fa-check" style="color: #28a745;"></i>';
                
                // Habilitar botón
                submitBtn.disabled = false;
                geolocationSuccess = true;
            },
            function(error) {
                // Error en geolocalización
                let errorMsg = 'No se pudo obtener la ubicación. ';
                
                switch(error.code) {
                    case error.PERMISSION_DENIED:
                        errorMsg += 'Permiso denegado. Por favor, permite el acceso a la ubicación.';
                        break;
                    case error.POSITION_UNAVAILABLE:
                        errorMsg += 'La ubicación no está disponible en este momento.';
                        break;
                    case error.TIMEOUT:
                        errorMsg += 'Tiempo de espera agotado. Intenta de nuevo.';
                        break;
                    default:
                        errorMsg += 'Error desconocido.';
                }
                
                // Mostrar alerta
                alert(errorMsg);
                
                // Cambiar iconos a error
                latStatus.innerHTML = '<i class="fas fa-times" style="color: #dc3545;"></i>';
                lngStatus.innerHTML = '<i class="fas fa-times" style="color: #dc3545;"></i>';
                
                // Permitir ingreso manual
                latInput.removeAttribute('readonly');
                lngInput.removeAttribute('readonly');
                latInput.placeholder = 'Ingresa manualmente. Ej. 4.710989';
                lngInput.placeholder = 'Ingresa manualmente. Ej. -74.072092';
            },
            {
                enableHighAccuracy: true,
                timeout: 10000,
                maximumAge: 0
            }
        );
    } else {
        // Navegador no soporta geolocalización
        alert('Tu navegador no soporta geolocalización. Debes ingresar la ubicación manualmente.');
        latInput.removeAttribute('readonly');
        lngInput.removeAttribute('readonly');
        latInput.placeholder = 'Ingresa manualmente. Ej. 4.710989';
        lngInput.placeholder = 'Ingresa manualmente. Ej. -74.072092';
        latStatus.innerHTML = '<i class="fas fa-exclamation" style="color: #ffc107;"></i>';
        lngStatus.innerHTML = '<i class="fas fa-exclamation" style="color: #ffc107;"></i>';
    }
    
    // Validar al enviar el formulario
    form.addEventListener('submit', function(e) {
        const busValue = document.getElementById('id_bus').value;
        const latValue = latInput.value;
        const lngValue = lngInput.value;
        
        // Validar que el bus esté seleccionado
        if (!busValue || busValue.trim() === '') {
            e.preventDefault();
            alert('Por favor selecciona un bus.');
            return false;
        }
        
        // Validar que lat/lng tengan valores
        if (!latValue || latValue.trim() === '' || !lngValue || lngValue.trim() === '') {
            e.preventDefault();
            alert('La latitud y longitud son obligatorias. Intenta de nuevo o ingresa los valores manualmente.');
            return false;
        }
        
        // Validar rangos
        const lat = parseFloat(latValue);
        const lng = parseFloat(lngValue);
        
        if (isNaN(lat) || lat < -90 || lat > 90) {
            e.preventDefault();
            alert('La latitud debe estar entre -90 y 90.');
            return false;
        }
        
        if (isNaN(lng) || lng < -180 || lng > 180) {
            e.preventDefault();
            alert('La longitud debe estar entre -180 y 180.');
            return false;
        }
        
        // Si todo está bien, permitir envío
        return true;
    });
});
</script>

<?php include_once '../pie.php'; ?>