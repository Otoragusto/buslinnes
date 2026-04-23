<main class="main-container">
    <div class="row">
        <div class="col-12">
<section class="branding-form-section">
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <h1>Personalización de Marca</h1>
                <p class="text-muted">Configura el color, logo y favicon de la plataforma</p>
            </div>
        </div>

        <form id="brandingForm" class="branding-form" enctype="multipart/form-data">
            <div class="row mt-3">
                <div class="col-12 col-md-6">
                    <div class="form-group">
                        <label class="form-label">Color Principal</label>
                        <div class="color-picker-group">
                            <div>
                                <input type="color" id="brandingColorPicker" 
                                       value="<?php echo substr($currentColor, 0, 7); ?>" 
                                       class="form-control form-control-color" 
                                       aria-label="Selector de color principal">
                            </div>
                            <div>
                                <input type="text" id="brandingColorHex" 
                                       class="form-control" 
                                       value="<?php echo htmlspecialchars($currentColor); ?>" 
                                       placeholder="#RRGGBB o #RRGGBBAA" 
                                       maxlength="9" 
                                       style="font-family: 'Courier New', monospace; font-weight: 600;"
                                       aria-label="Color hexadecimal">
                                <small class="form-text text-muted d-block mt-1" style="font-size: 0.8rem;">Formato: #RRGGBB o #RRGGBBAA</small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-6">
                    <div class="form-group">
                        <label for="brandingLogoFile" class="form-label">Logo</label>
                        <input type="file" id="brandingLogoFile" 
                               class="form-control" 
                               accept=".png,.jpg,.jpeg,.webp,image/png,image/jpeg,image/webp"
                               aria-label="Cargar logo">
                        <small class="form-text text-muted d-block mt-1" style="font-size: 0.8rem;">PNG, JPG o WebP. Máx. 2MB</small>
                    </div>
                </div>
            </div>

            <div class="row mt-2">
                <div class="col-12 col-md-6">
                    <div class="form-group">
                        <label class="form-label">Preview Logo</label>
                        <div class="preview-container" style="display: flex; align-items: center; justify-content: center;">
                            <img id="brandingLogoPreview" 
                                 class="logo-preview" 
                                 src="<?php echo htmlspecialchars($currentLogo); ?>" 
                                 alt="Vista previa del logo">
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-6">
                    <div class="form-group">
                        <label for="brandingFaviconFile" class="form-label">Favicon</label>
                        <input type="file" id="brandingFaviconFile" 
                               class="form-control" 
                               accept=".ico,.png,.webp,image/x-icon,image/png,image/webp"
                               aria-label="Cargar favicon">
                        <small class="form-text text-muted d-block mt-1" style="font-size: 0.8rem;">ICO, PNG o WebP. Máx. 500KB</small>
                    </div>
                </div>
            </div>

            <div class="row mt-2">
                <div class="col-12 col-md-6">
                    <div class="form-group">
                        <label class="form-label">Preview Favicon</label>
                        <div class="preview-container" style="display: flex; align-items: center; justify-content: center;">
                            <img id="brandingFaviconPreview" 
                                 class="favicon-preview" 
                                 src="<?php echo htmlspecialchars($currentFavicon); ?>?t=<?php echo time(); ?>" 
                                 alt="Vista previa del favicon">
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-6">
                    <div class="form-group">
                        <label class="form-label">Estado</label>
                        <div class="alert alert-info" role="status" style="margin: 0;">
                            <i class="fas fa-info-circle"></i>
                            <span id="brandingStatus">Cargando...</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" id="brandingSaveBtn" class="btn btn-primary">
                    <i class="fas fa-save"></i>
                    <span>Guardar</span>
                </button>
                <button type="button" id="brandingResetBtn" class="btn btn-warning">
                    <i class="fas fa-rotate-left"></i>
                    <span>Restablecer</span>
                </button>
            </div>
            <div id="brandingFeedback" class="alert mt-2" style="display: none;" role="status" aria-live="polite">
                <span id="feedbackMessage"></span>
            </div>
        </form>
    </div>
</section>



<script>
// Utilidades para validación de colores
function isValidBrandColor(value) {
    return /^#([0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/.test((value || '').trim());
}

function parseJwt(token) {
    try {
        const base64Url = token.split('.')[1];
        const base64 = base64Url.replace(/-/g, '+').replace(/_/g, '/');
        const jsonPayload = decodeURIComponent(atob(base64).split('').map(function(c) {
            return '%' + ('00' + c.charCodeAt(0).toString(16)).slice(-2);
        }).join(''));
        return JSON.parse(jsonPayload);
    } catch (e) { return null; }
}

const BRANDING_DEFAULT_COLOR = '#8059d4ff';
const BRANDING_DEFAULT_LOGO = '/buslinnes/assets/img/logomorado.svg';
const BRANDING_DEFAULT_FAVICON = '/buslinnes/mkcert/favicon.ico';

// Configurar feedback
function setBrandingFeedback(message, isError) {
    const feedbackEl = document.getElementById('brandingFeedback');
    const messageEl = document.getElementById('feedbackMessage');
    if (!feedbackEl || !messageEl) return;
    
    messageEl.textContent = message || '';
    feedbackEl.style.display = message ? 'block' : 'none';
    feedbackEl.classList.remove('alert-success', 'alert-error');
    feedbackEl.classList.add(isError ? 'alert-error' : 'alert-success');
}

// Sincronizar color picker y hex input
document.addEventListener('DOMContentLoaded', function() {
    const colorPicker = document.getElementById('brandingColorPicker');
    const colorHex = document.getElementById('brandingColorHex');
    const logoFile = document.getElementById('brandingLogoFile');
    const logoPreview = document.getElementById('brandingLogoPreview');
    const faviconFile = document.getElementById('brandingFaviconFile');
    const faviconPreview = document.getElementById('brandingFaviconPreview');
    const form = document.getElementById('brandingForm');
    const saveBtn = document.getElementById('brandingSaveBtn');
    const resetBtn = document.getElementById('brandingResetBtn');

    if (!colorPicker || !colorHex) return;

    // Sincronizar color picker con hex input
    colorPicker.addEventListener('input', function() {
        const newHex = (colorPicker.value || '#8059d4').toLowerCase();
        if (colorHex.value.trim().length === 9 && isValidBrandColor(colorHex.value)) {
            colorHex.value = newHex + colorHex.value.trim().slice(7, 9).toLowerCase();
        } else {
            colorHex.value = newHex;
        }
        document.documentElement.style.setProperty('--primary-color', colorHex.value);
    });

    // Sincronizar hex input con color picker
    colorHex.addEventListener('input', function() {
        const raw = colorHex.value.trim();
        if (raw.length >= 7 && /^#[0-9a-fA-F]{6}/.test(raw)) {
            colorPicker.value = raw.substring(0, 7);
        }
        if (isValidBrandColor(raw)) {
            document.documentElement.style.setProperty('--primary-color', raw.toLowerCase());
        }
    });

    // Vista previa de logo
    if (logoFile) {
        logoFile.addEventListener('change', function() {
            console.log('Logo file changed');
            const file = logoFile.files && logoFile.files[0] ? logoFile.files[0] : null;
            if (!file) {
                console.log('No logo file selected');
                return;
            }
            console.log('Selected logo file:', file.name, file.type, file.size);
            const reader = new FileReader();
            reader.onload = function(e) {
                if (logoPreview) {
                    console.log('Setting logo preview src');
                    logoPreview.src = e.target.result;
                    logoPreview.style.display = 'block';
                }
            };
            reader.onerror = function(e) {
                console.error('Error reading logo file:', e);
            };
            reader.readAsDataURL(file);
        });
    }

    // Vista previa de favicon
    if (faviconFile) {
        faviconFile.addEventListener('change', function() {
            console.log('Favicon file changed');
            const file = faviconFile.files && faviconFile.files[0] ? faviconFile.files[0] : null;
            if (!file) {
                console.log('No favicon file selected');
                return;
            }
            console.log('Selected favicon file:', file.name, file.type, file.size);
            const reader = new FileReader();
            reader.onload = function(e) {
                if (faviconPreview) {
                    console.log('Setting favicon preview src');
                    faviconPreview.src = e.target.result;
                    faviconPreview.style.display = 'block';
                }
            };
            reader.onerror = function(e) {
                console.error('Error reading favicon file:', e);
            };
            reader.readAsDataURL(file);
        });
    }

    // Enviar formulario
    if (form) {
        form.addEventListener('submit', async function(e) {
            e.preventDefault();
            setBrandingFeedback('', false);

            const token = localStorage.getItem('jwt_token');
            if (!token) {
                setBrandingFeedback('No hay token de sesión.', true);
                return;
            }

            const colorValue = colorHex.value.trim().toLowerCase();
            if (!isValidBrandColor(colorValue)) {
                setBrandingFeedback('Color inválido. Use #RRGGBB o #RRGGBBAA.', true);
                return;
            }

            const formData = new FormData();
            formData.append('primary_color', colorValue);
            if (logoFile.files && logoFile.files[0]) {
                formData.append('logo', logoFile.files[0]);
            }
            if (faviconFile.files && faviconFile.files[0]) {
                formData.append('favicon', faviconFile.files[0]);
            }

            saveBtn.disabled = true;
            try {
                const res = await fetch('/buslinnes/app/save_branding.php', {
                    method: 'POST',
                    headers: {
                        'Authorization': 'Bearer ' + token,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData,
                    credentials: 'same-origin'
                });

                const payload = await res.json();
                if (!res.ok || !payload.success) {
                    setBrandingFeedback(payload.message || 'No se pudo guardar la marca.', true);
                    return;
                }

                setBrandingFeedback('✓ Marca actualizada correctamente.', false);
                
                // Actualizar URLs de previsualización con el contenido real de la DB
                if (payload.data) {
                    const timestamp = new Date().getTime();
                    if (payload.data.logo_url && logoPreview) {
                        // Asegurar que usamos URL absoluta para evitar problemas de ruta
                        let logoSrc = payload.data.logo_url;
                        if (!logoSrc.startsWith('http') && !logoSrc.startsWith('/')) {
                            logoSrc = '/' + logoSrc;
                        }
                        logoPreview.src = logoSrc + (logoSrc.includes('?') ? '&' : '?') + 't=' + timestamp;
                    }
                    if (payload.data.favicon_url && faviconPreview) {
                        let favSrc = payload.data.favicon_url;
                        if (!favSrc.startsWith('http') && !favSrc.startsWith('/')) {
                            favSrc = '/' + favSrc;
                        }
                        faviconPreview.src = favSrc + (favSrc.includes('?') ? '&' : '?') + 't=' + timestamp;
                    }
                }

                logoFile.value = '';
                faviconFile.value = '';
                updateStatus();
            } catch (error) {
                console.error('Error guardando branding:', error);
                setBrandingFeedback('Error de red al guardar la marca.', true);
            } finally {
                saveBtn.disabled = false;
            }
        });
    }

    // Restablecer a predeterminados
    if (resetBtn) {
        resetBtn.addEventListener('click', async function() {
            setBrandingFeedback('', false);

            const token = localStorage.getItem('jwt_token');
            if (!token) {
                setBrandingFeedback('No hay token de sesión.', true);
                return;
            }

            const confirmed = window.confirm('Se eliminará el registro actual de branding y volverá al valor predeterminado. ¿Deseas continuar?');
            if (!confirmed) {
                return;
            }

            saveBtn.disabled = true;
            resetBtn.disabled = true;
            try {
                const resetData = new FormData();
                resetData.append('reset_branding', '1');
                resetData.append('primary_color', BRANDING_DEFAULT_COLOR);

                const res = await fetch('/buslinnes/app/save_branding.php', {
                    method: 'POST',
                    headers: {
                        'Authorization': 'Bearer ' + token,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: resetData,
                    credentials: 'same-origin'
                });

                const payload = await res.json();
                if (!res.ok || !payload.success) {
                    setBrandingFeedback(payload.message || 'No se pudo restablecer la marca.', true);
                    return;
                }

                setBrandingFeedback('✓ Marca restablecida a valores predeterminados.', false);
                
                // Forzar actualización de previsualizaciones a predeterminados
                if (logoPreview) logoPreview.src = BRANDING_DEFAULT_LOGO + '?t=' + new Date().getTime();
                if (faviconPreview) faviconPreview.src = BRANDING_DEFAULT_FAVICON + '?t=' + new Date().getTime();
                
                logoFile.value = '';
                faviconFile.value = '';
                updateStatus();
            } catch (error) {
                console.error('Error restableciendo branding:', error);
                setBrandingFeedback('Error de red al restablecer la marca.', true);
            } finally {
                saveBtn.disabled = false;
                resetBtn.disabled = false;
            }
        });
    }

    // Actualizar estado
    async function updateStatus() {
        try {
            const res = await fetch('/buslinnes/app/get_branding.php', {
                method: 'GET',
                credentials: 'same-origin'
            });
            const payload = await res.json();
            if (payload.data && payload.data.updated_at) {
                const date = new Date(payload.data.updated_at);
                document.getElementById('brandingStatus').textContent = 
                    'Última actualización: ' + date.toLocaleDateString('es-ES') + ' a las ' + date.toLocaleTimeString('es-ES');
            } else {
                document.getElementById('brandingStatus').textContent = 'Usando configuración predeterminada';
            }
        } catch (error) {
            console.error('Error al obtener estado:', error);
            document.getElementById('brandingStatus').textContent = 'No se pudo obtener el estado';
        }
    }

    updateStatus();
});
</script>
        </section>
        </div>
    </div>
</main>

<footer class="footer-container">
    <div class="footer-content">
    </div>
</footer>

<script src="/buslinnes/assets/js/sidebar.js"></script>
<script src="/buslinnes/assets/js/app_lockdown.js"></script>
</body>
</html>
