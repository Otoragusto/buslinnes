<?php
header('Content-Type: text/html; charset=utf-8');

/*
CRUD con PostgreSQL y PHP
Formulario para agregar nuevas rutas-buses
@oto
*/
include_once "../base_de_datos.php";
?>

<?php
// Obtener IDs y nombres de rutas
$rutas = [];
try {
    $sentenciaRutas = $base_de_datos->query('SELECT id_ruta, nom_ruta FROM tab_rutas WHERE fec_delete IS NULL ORDER BY nom_ruta');
    $rutas = $sentenciaRutas->fetchAll(PDO::FETCH_OBJ);
} catch(Exception $e) {}
// Obtener IDs y placas de buses
$buses = [];
try {
    $sentenciaBuses = $base_de_datos->query('SELECT id_bus FROM tab_buses WHERE fec_delete IS NULL ORDER BY id_bus');
    $buses = $sentenciaBuses->fetchAll(PDO::FETCH_OBJ);
} catch(Exception $e) {}
<<<<<<< HEAD

// Obtener IDs de ruta-bus existentes para validar duplicados en cliente
$idsRutasBusesExistentes = [];
try {
    $sentenciaIds = $base_de_datos->query('SELECT id_ruta_bus FROM tab_ruta_bus WHERE fec_delete IS NULL');
    $idsRutasBusesExistentes = $sentenciaIds->fetchAll(PDO::FETCH_COLUMN);
} catch(Exception $e) {}
=======
>>>>>>> 3f44c5bc5129637249cbc59fd8dbc98f1855907e
?>
<?php include_once "encabezado_rutas_buses.php"; ?>
<main class="main-container">
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h1 class="h5 mb-0">Agregar Nueva Ruta-Bus</h1>
                </div>
                <div class="card-body">
                    <form action="insertar_rutas_buses.php" method="POST">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group mb-3">
                                    <label for="id_ruta_bus" class="form-label">ID Ruta Bus</label>
                                    <input required name="id_ruta_bus" type="number" id="id_ruta_bus" class="form-control" placeholder="ID de la ruta-bus" min="1" onkeydown="return event.key !== 'e' && event.key !== 'E'">
                                    <div
                                        id="id_ruta_bus_error"
                                        role="alert"
                                        aria-live="polite"
                                        style="display:none; margin-top:6px; padding:6px 10px; border:1px solid #f5c2c7; background:#f8d7da; color:#842029; border-radius:8px; font-size:0.9rem; width:fit-content; max-width:100%;">
                                        El ID no se puede repetir
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group mb-3">
                                    <label for="id_ruta" class="form-label">ID Ruta</label>
                                    <select name="id_ruta" id="id_ruta" class="form-select" required>
                                        <option value="" disabled selected>Seleccione ruta</option>
                                        <?php if (empty($rutas)): ?>
                                            <option value="" disabled>No hay rutas disponibles</option>
                                        <?php else: ?>
                                            <?php foreach($rutas as $r): ?>
                                                <option value="<?php echo $r->id_ruta; ?>"><?php echo $r->id_ruta . ' - ' . htmlspecialchars($r->nom_ruta, ENT_QUOTES, 'UTF-8'); ?></option>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group mb-3">
                                    <label for="id_bus" class="form-label">ID Bus</label>
                                    <select name="id_bus" id="id_bus" class="form-select" required>
                                        <option value="" disabled selected>Seleccione bus</option>
                                        <?php if (empty($buses)): ?>
                                            <option value="" disabled>No hay buses disponibles</option>
                                        <?php else: ?>
                                            <?php foreach($buses as $b): ?>
                                                <option value="<?php echo htmlspecialchars($b->id_bus, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($b->id_bus, ENT_QUOTES, 'UTF-8'); ?></option>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="d-flex justify-content-end gap-2 mt-4">
                            <a href="./listar_rutas_buses.php" class="btn btn-warning">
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
<script>
    (function () {
        const inputIdRutaBus = document.getElementById('id_ruta_bus');
        const errorIdRutaBus = document.getElementById('id_ruta_bus_error');
        const form = inputIdRutaBus ? inputIdRutaBus.closest('form') : null;
        const idsExistentes = new Set(<?php echo json_encode(array_map('strval', $idsRutasBusesExistentes), JSON_UNESCAPED_UNICODE); ?>);
        const serverError = <?php echo json_encode(isset($_GET['error']) ? (string)$_GET['error'] : ''); ?>;
        const serverId = <?php echo json_encode(isset($_GET['id_ruta_bus']) ? (string)$_GET['id_ruta_bus'] : ''); ?>;

        const setErrorUI = function (repetido) {
            if (!inputIdRutaBus || !errorIdRutaBus) return;
            errorIdRutaBus.style.display = repetido ? 'inline-block' : 'none';
            inputIdRutaBus.setAttribute('aria-invalid', repetido ? 'true' : 'false');
            inputIdRutaBus.classList.toggle('is-invalid', repetido);
            inputIdRutaBus.setCustomValidity(repetido ? 'El ID no se puede repetir' : '');
        };

        const validarContraServidor = async function (valor) {
            // Si el servidor ya nos devolvió error, no necesitamos consultar.
            if (!valor) return false;
            try {
                const resp = await fetch('api_validar_id_ruta_bus.php?id_ruta_bus=' + encodeURIComponent(valor), {
                    method: 'GET',
                    headers: { 'Accept': 'application/json' }
                });
                if (!resp.ok) return false;
                const data = await resp.json();
                return !!(data && data.ok && data.exists);
            } catch (e) {
                return false;
            }
        };

        const validarIdRutaBus = function () {
            if (!inputIdRutaBus || !errorIdRutaBus) {
                return true;
            }
            const valor = (inputIdRutaBus.value || '').trim();
            const repetido = valor !== '' && idsExistentes.has(valor);
            setErrorUI(repetido);
            return !repetido;
        };

        if (inputIdRutaBus) {
            // Si venimos de un error del servidor, mostrar el popup y precargar valor.
            if (serverError === 'id_repetido' && serverId) {
                inputIdRutaBus.value = serverId;
                setErrorUI(true);
            }

            let t = null;
            inputIdRutaBus.addEventListener('input', function () {
                // Validación rápida local si la lista está disponible
                validarIdRutaBus();
                const valor = (inputIdRutaBus.value || '').trim();
                if (t) clearTimeout(t);
                t = setTimeout(async function () {
                    // Si local ya dice repetido, no consultamos
                    if ((valor !== '') && idsExistentes.has(valor)) {
                        setErrorUI(true);
                        return;
                    }
                    const existe = await validarContraServidor(valor);
                    setErrorUI(existe);
                }, 250);
            });

            inputIdRutaBus.addEventListener('blur', async function () {
                const valor = (inputIdRutaBus.value || '').trim();
                if ((valor !== '') && idsExistentes.has(valor)) {
                    setErrorUI(true);
                    return;
                }
                const existe = await validarContraServidor(valor);
                setErrorUI(existe);
            });
        }

        if (form) {
            form.addEventListener('submit', function (event) {
                // Si el campo tiene customValidity, el navegador bloqueará, pero prevenimos también.
                if (!validarIdRutaBus() || (inputIdRutaBus && !inputIdRutaBus.checkValidity())) {
                    event.preventDefault();
                    inputIdRutaBus.focus();
                }
            });
        }
    })();
</script>
<?php include_once "../pie.php"; ?>





