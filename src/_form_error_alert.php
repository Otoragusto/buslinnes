<?php
$mostrarErrorFormulario = isset($_GET['error']) || isset($_GET['msg']);
if (!$mostrarErrorFormulario) {
	return;
}
?>
<script>
document.addEventListener('DOMContentLoaded', function () {
	var params = new URLSearchParams(window.location.search);
	var msg = params.get('msg');
	var error = params.get('error');

	var detalle = '';
	if (msg && msg.trim() !== '') {
		detalle = msg.trim();
	} else if (error && error.trim() !== '' && error !== '1') {
		if (error === 'id_repetido') {
			detalle = 'El ID ingresado ya existe. Verifica el dato e intenta nuevamente.';
		} else {
			detalle = error.trim().replace(/_/g, ' ');
		}
	}

	if (!detalle) {
		return;
	}

	var toast = document.createElement('div');
	toast.setAttribute('role', 'alert');
	toast.setAttribute('aria-live', 'assertive');
	toast.style.position = 'fixed';
	toast.style.top = '18px';
	toast.style.left = '50%';
	toast.style.transform = 'translate(-50%, -16px) scale(0.98)';
	toast.style.zIndex = '9999';
	toast.style.width = 'min(92vw, 520px)';
	toast.style.display = 'flex';
	toast.style.alignItems = 'center';
	toast.style.gap = '12px';
	toast.style.padding = '14px 16px';
	toast.style.borderRadius = '16px';
	toast.style.border = '1px solid rgba(239, 68, 68, 0.38)';
	toast.style.background = 'linear-gradient(135deg, rgba(127, 29, 29, 0.98), rgba(185, 28, 28, 0.96))';
	toast.style.color = '#ffffff';
	toast.style.boxShadow = '0 16px 36px rgba(127, 29, 29, 0.28)';
	toast.style.backdropFilter = 'blur(6px)';
	toast.style.opacity = '0';
	toast.style.transition = 'opacity .28s ease, transform .28s ease';

	var escapeHtml = function (text) {
		return String(text)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/\"/g, '&quot;')
			.replace(/'/g, '&#39;');
	};

	toast.innerHTML = [
		'<div style="width:32px;height:32px;border-radius:999px;background:rgba(255,255,255,0.18);display:flex;align-items:center;justify-content:center;flex-shrink:0;">',
		'<i class="fas fa-circle-exclamation" style="font-size:15px;color:#fff;"></i>',
		'</div>',
		'<div style="min-width:0;flex:1;">',
		'<div style="font-weight:700;line-height:1.2;margin-bottom:2px;">No se pudo completar la accion</div>',
		'<div style="font-size:13px;opacity:.95;line-height:1.35;">' + escapeHtml(detalle) + '</div>',
		'</div>',
		'<button type="button" aria-label="Cerrar" style="border:0;background:transparent;color:#fff;font-size:22px;line-height:1;cursor:pointer;padding:0 2px 2px 2px;opacity:.9;">&times;</button>'
	].join('');

	var closeButton = toast.querySelector('button');
	closeButton.addEventListener('click', function () {
		toast.style.opacity = '0';
		toast.style.transform = 'translate(-50%, -14px) scale(0.98)';
		setTimeout(function () {
			if (toast.parentNode) {
				toast.parentNode.removeChild(toast);
			}
		}, 300);
	});

	document.body.appendChild(toast);

	requestAnimationFrame(function () {
		toast.style.opacity = '1';
		toast.style.transform = 'translate(-50%, 0) scale(1)';
	});

	setTimeout(function () {
		if (!toast.parentNode) {
			return;
		}
		toast.style.opacity = '0';
		toast.style.transform = 'translate(-50%, -14px) scale(0.98)';
		setTimeout(function () {
			if (toast.parentNode) {
				toast.parentNode.removeChild(toast);
			}
		}, 300);
	}, 3200);

	params.delete('error');
	params.delete('msg');
	var cleanQuery = params.toString();
	var cleanUrl = window.location.pathname + (cleanQuery ? '?' + cleanQuery : '') + window.location.hash;
	window.history.replaceState({}, '', cleanUrl);
});
</script>
