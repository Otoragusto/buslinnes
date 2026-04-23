<?php
// === SEGURIDAD: Proteccion anti-scraping y CSRF ===
// DEBE SER PRIMERO, ANTES DE CUALQUIER OUTPUT
require_once __DIR__ . '/../../app/SecurityMiddleware.php';

SecurityMiddleware::protect([
    'csrf' => false,  // GET no requiere CSRF
    'rateLimit' => true,
    'origin' => true,
    'userAgent' => true,
    'securityHeaders' => true
]);
// === FIN SEGURIDAD ===

// === VALIDACIÓN JWT: ANTES de cualquier output
define('VALIDAR_JWT_MANUAL', true);
require_once __DIR__ . '/../validar_jwt.php';
validarTokenJWT(['admin']);

// === CARGAR DATOS
include_once "../base_de_datos.php";
require_once __DIR__ . '/branding_config_service.php';

$brandingData = brandingConfigGetCurrent();
$currentColor = $brandingData['primary_color'] ?? '#8059d4ff';
$currentLogo = $brandingData['logo_url'] ?? '/buslinnes/assets/img/logomorado.svg';
$currentFavicon = $brandingData['favicon_url'] ?? '/buslinnes/mkcert/favicon.ico';
?>

<?php include_once "encab_branding.php"; ?>
<?php include_once "forma_branding.php"; ?>
