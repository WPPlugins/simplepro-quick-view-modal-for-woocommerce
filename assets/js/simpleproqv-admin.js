/**
 * SimplePro Quick View Modal for WooCommerce - Admin Settings Helper
 */
(function (window, document, $) {
	'use strict';

	function hexToRgba(hex, opacity) {
		const clean = String(hex || '').replace('#', '');
		if (!/^[0-9a-fA-F]{6}$/.test(clean)) {
			return 'rgba(15, 23, 42, 0.6)';
		}
		const r = parseInt(clean.slice(0, 2), 16);
		const g = parseInt(clean.slice(2, 4), 16);
		const b = parseInt(clean.slice(4, 6), 16);
		const a = Math.max(0, Math.min(100, parseInt(opacity, 10) || 0)) / 100;
		return 'rgba(' + r + ',' + g + ',' + b + ',' + a + ')';
	}

	document.addEventListener('DOMContentLoaded', function () {
		const effectSelect = document.getElementById('simpleproqv_popup_effect');
		const effectBadge = document.getElementById('simpleproqv-effect-badge');
		const btnTextInput = document.getElementById('simpleproqv_button_text');
		const styleSelect = document.getElementById('simpleproqv_button_style');
		const opacityInput = document.getElementById('simpleproqv_overlay_opacity');
		const previewTrigger = document.getElementById('simpleproqv-preview-trigger');
		const previewLabel = document.getElementById('simpleproqv-preview-label');
		const previewOverlay = document.getElementById('simpleproqv-preview-overlay');
		const previewModal = document.getElementById('simpleproqv-preview-modal');
		const previewClose = document.getElementById('simpleproqv-preview-close');
		const replayBtn = document.getElementById('simpleproqv-replay-effect');

		function updatePreview() {
			const btnBg = document.querySelector('input[name="simpleproqv_settings[button_bg_color]"]')?.value || '#111827';
			const btnText = document.querySelector('input[name="simpleproqv_settings[button_text_color]"]')?.value || '#ffffff';
			const modalBg = document.querySelector('input[name="simpleproqv_settings[modal_bg_color]"]')?.value || '#ffffff';
			const overlayHex = document.querySelector('input[name="simpleproqv_settings[overlay_color]"]')?.value || '#0f172a';
			const closeColor = document.querySelector('input[name="simpleproqv_settings[close_icon_color]"]')?.value || '#1f2937';
			const opacity = opacityInput ? opacityInput.value : 60;
			const style = styleSelect ? styleSelect.value : 'solid';

			if (previewLabel && btnTextInput) {
				previewLabel.textContent = btnTextInput.value || 'Quick View';
			}

			if (previewTrigger) {
				if (style === 'outline') {
					previewTrigger.style.backgroundColor = 'transparent';
					previewTrigger.style.color = btnBg;
					previewTrigger.style.borderColor = btnBg;
				} else if (style === 'inherit') {
					previewTrigger.style.backgroundColor = '#e5e7eb';
					previewTrigger.style.color = '#111827';
					previewTrigger.style.borderColor = '#d1d5db';
				} else {
					previewTrigger.style.backgroundColor = btnBg;
					previewTrigger.style.color = btnText;
					previewTrigger.style.borderColor = btnBg;
				}
			}

			if (previewModal) {
				previewModal.style.backgroundColor = modalBg;
			}
			if (previewOverlay) {
				previewOverlay.style.backgroundColor = hexToRgba(overlayHex, opacity);
			}
			if (previewClose) {
				previewClose.style.color = closeColor;
			}
		}

		function replayEffect() {
			if (!previewOverlay || !previewModal) return;
			const effect = effectSelect ? effectSelect.value : 'zoom-in';
			const startMap = {
				fade: 'none',
				'zoom-in': 'scale(0.8)',
				'zoom-out': 'scale(1.18)',
				'slide-up': 'translateY(28px)',
				'slide-down': 'translateY(-28px)',
				'slide-left': 'translateX(36px)',
				'slide-right': 'translateX(-36px)',
				flip: 'perspective(600px) rotateY(-25deg)'
			};
			previewOverlay.classList.add('is-visible');
			previewModal.style.transition = 'none';
			previewModal.style.opacity = '0';
			previewModal.style.transform = startMap[effect] || 'scale(0.85)';
			previewModal.getBoundingClientRect();
			previewModal.style.transition = 'transform 0.32s cubic-bezier(0.22,1,0.36,1), opacity 0.32s ease';
			previewModal.style.opacity = '1';
			previewModal.style.transform = 'none';

			window.clearTimeout(previewOverlay._hideTimer);
			previewOverlay._hideTimer = window.setTimeout(function () {
				previewOverlay.classList.remove('is-visible');
			}, 1600);
		}

		if (effectSelect && effectBadge) {
			effectSelect.addEventListener('change', function () {
				effectBadge.textContent = effectSelect.value;
				replayEffect();
			});
		}
		if (btnTextInput) btnTextInput.addEventListener('input', updatePreview);
		if (styleSelect) styleSelect.addEventListener('change', updatePreview);
		if (opacityInput) opacityInput.addEventListener('input', updatePreview);
		if (replayBtn) replayBtn.addEventListener('click', replayEffect);
		if (previewTrigger) previewTrigger.addEventListener('click', replayEffect);

		if ($ && typeof $.fn.wpColorPicker === 'function') {
			$('.simpleproqv-color-field').wpColorPicker({
				change: function () {
					window.setTimeout(updatePreview, 10);
				},
				clear: function () {
					window.setTimeout(updatePreview, 10);
				}
			});
		}

		updatePreview();
	});
})(window, document, window.jQuery);
