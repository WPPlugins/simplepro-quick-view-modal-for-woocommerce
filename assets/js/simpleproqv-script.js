/**
 * SimplePro Quick View Modal for WooCommerce - Frontend Modal Controller
 *
 * Uses native <dialog> (showModal), top-layer exit animation fallback,
 * pointerdown/pointerup light-dismiss fallback for browsers without closedby,
 * Next/Previous navigation across visible products, keyboard shortcuts
 * (Esc, ArrowLeft, ArrowRight), and clean WooCommerce variation re-init.
 */
(function (window, document, $) {
	'use strict';

	const config = window.simpleproqvData || {};
	let dialog = null;
	let bodyEl = null;
	let inlinePanel = null;
	let inlineBodyEl = null;
	let prevBtn = null;
	let nextBtn = null;
	let activeTrigger = null;
	let activeMode = (config.displayMode === 'inline' || config.displayMode === 'drawer') ? config.displayMode : 'modal';
	const defaultMode = activeMode;
	window.simpleproqvPrefetchCache = window.simpleproqvPrefetchCache || new Map();
	let productList = [];
	let currentIndex = -1;
	let activeRequest = null;
	let supportsDisplayTransition;

	/**
	 * Remove any active inline cascading preview panel.
	 */
	function closeInlinePanel() {
		if (!inlinePanel) {
			return;
		}
		if (activeRequest) {
			activeRequest.abort();
			activeRequest = null;
		}
		teardownProductControls();
		inlinePanel.remove();
		inlinePanel = null;
		inlineBodyEl = null;
		if (activeTrigger && typeof activeTrigger.focus === 'function') {
			activeTrigger.focus({ preventScroll: true });
		}
		activeTrigger = null;
	}

	/**
	 * Return the active content container element (inline panel body or dialog body).
	 *
	 * @return {HTMLElement|null}
	 */
	function getActiveBody() {
		return activeMode === 'inline' ? inlineBodyEl : bodyEl;
	}

	/**
	 * Close whichever Quick View surface is currently open (modal, drawer, or inline).
	 */
	function closeActiveView() {
		if (activeMode === 'inline') {
			closeInlinePanel();
		} else if (dialog && dialog.open) {
			closeDialog(dialog);
		}
	}

	window.simpleproqvCloseActive = closeActiveView;

	/**
	 * Reliably detect discrete `display` transition support (handles Firefox 129+ bug).
	 *
	 * @return {boolean}
	 */
	function canTransitionDisplay() {
		if (supportsDisplayTransition !== undefined) {
			return supportsDisplayTransition;
		}
		if (!window.CSS || !window.CSS.supports || !window.CSS.supports('transition-behavior', 'allow-discrete') || !document.body) {
			return false;
		}
		const probe = document.createElement('div');
		probe.style.cssText = 'transition: display 1s allow-discrete !important; display: block;';
		document.body.appendChild(probe);
		window.getComputedStyle(probe).display;
		probe.style.display = 'none';
		supportsDisplayTransition = window.getComputedStyle(probe).display === 'block';
		probe.remove();
		return supportsDisplayTransition;
	}

	/**
	 * Check whether native top-layer exit transitions are supported.
	 *
	 * @return {boolean}
	 */
	function supportsTopLayerExit() {
		return Boolean(window.CSS && window.CSS.supports && window.CSS.supports('overlay', 'auto') && canTransitionDisplay());
	}

	/**
	 * Close the modal dialog gracefully, animating exit in browsers without `overlay` support.
	 *
	 * @param {HTMLDialogElement} el Target dialog element.
	 */
	async function closeDialog(el) {
		if (!el || !el.open || el.hasAttribute('data-closing')) {
			return;
		}

		if (activeRequest) {
			activeRequest.abort();
			activeRequest = null;
		}

		document.dispatchEvent(new CustomEvent('simpleproqv_popup_before_close', {
			detail: { dialog: el, content: bodyEl }
		}));

		if (!supportsTopLayerExit()) {
			el.setAttribute('data-closing', '');
			const animations = el.getAnimations ? el.getAnimations({ subtree: true }) : [];
			if (animations.length > 0) {
				await Promise.race([
					Promise.allSettled(animations.map(function (a) { return a.finished; })),
					new Promise(function (resolve) { window.setTimeout(resolve, 450); })
				]);
			}
			if (!el.hasAttribute('data-closing')) {
				return;
			}
			el.removeAttribute('data-closing');
		}

		el.close();
	}

	/**
	 * Build an ordered list of unique visible Quick View product IDs on the page.
	 *
	 * @return {Array<number>}
	 */
	function collectVisibleProductIds() {
		const triggers = document.querySelectorAll('[data-simpleproqv-product-id]');
		const seen = new Set();
		const ids = [];

		triggers.forEach(function (el) {
			const id = parseInt(el.getAttribute('data-simpleproqv-product-id'), 10);
			if (!Number.isFinite(id) || id <= 0 || seen.has(id)) {
				return;
			}
			const rect = el.getBoundingClientRect();
			const style = window.getComputedStyle(el);
			if (style.display === 'none' || style.visibility === 'hidden' || (rect.width === 0 && rect.height === 0)) {
				return;
			}
			seen.add(id);
			ids.push(id);
		});

		return ids;
	}

	/**
	 * Update Next / Previous button visibility and disabled state.
	 */
	function updateNavState() {
		if (!prevBtn || !nextBtn) {
			return;
		}

		const hasMultiple = Boolean(config.enableNavigation) && productList.length > 1;
		prevBtn.hidden = !hasMultiple;
		nextBtn.hidden = !hasMultiple;

		if (!hasMultiple) {
			return;
		}

		prevBtn.disabled = false;
		nextBtn.disabled = false;
	}

	/**
	 * Render loading indicator inside the active view body.
	 */
	function showLoader() {
		const target = getActiveBody();
		if (!target) return;
		const loadingText = (config.i18n && config.i18n.loading) ? config.i18n.loading : 'Loading…';
		target.innerHTML =
			'<h1 id="simpleproqv-modal-title" class="simpleproqv-sr-only">' + escapeHtml(loadingText) + '</h1>' +
			'<div class="simpleproqv-loader" role="status" aria-live="polite">' +
			'<span class="simpleproqv-spinner" aria-hidden="true"></span>' +
			'<span>' + escapeHtml(loadingText) + '</span>' +
			'</div>';
	}

	/**
	 * Render error message inside the active view body.
	 *
	 * @param {string} message User-facing error string.
	 */
	function showError(message) {
		const target = getActiveBody();
		if (!target) return;
		const safeMessage = message || ((config.i18n && config.i18n.error) ? config.i18n.error : 'Unable to load product.');
		target.innerHTML =
			'<h1 id="simpleproqv-modal-title" class="simpleproqv-sr-only">' + escapeHtml(safeMessage) + '</h1>' +
			'<div class="simpleproqv-error" role="alert"><p>' + escapeHtml(safeMessage) + '</p></div>';
	}

	/**
	 * Minimal HTML escaper for client-generated status strings.
	 *
	 * @param {string} str Input string.
	 * @return {string}
	 */
	function escapeHtml(str) {
		const div = document.createElement('div');
		div.textContent = String(str);
		return div.innerHTML;
	}

	/**
	 * Clean up any WooCommerce variation form bindings inside the modal before replacing DOM.
	 */
	function teardownProductControls() {
		const target = getActiveBody();
		if ($ && target) {
			$(target).find('.variations_form').each(function () {
				const $form = $(this);
				$form.off('.wc-variation-form');
				$form.find('.single_variation_wrap, .variations select, .reset_variations').off('.wc-variation-form');
			});
		}

		document.dispatchEvent(new CustomEvent('simpleproqv_popup_before_load', {
			detail: { dialog: activeMode === 'inline' ? inlinePanel : dialog, content: target }
		}));
	}

	/**
	 * Re-initialize WooCommerce variation forms and quantity controls inside the active view.
	 *
	 * @param {number} productId Loaded product ID.
	 */
	function initProductControls(productId) {
		const target = getActiveBody();
		const host = activeMode === 'inline' ? inlinePanel : dialog;
		if ($ && target) {
			const $body = $(target);

			$body.find('.variations_form').each(function () {
				const $form = $(this);
				if (typeof $form.wc_variation_form === 'function') {
					$form.wc_variation_form();
					$form.find('.variations select').trigger('change');
					$form.trigger('check_variations');
				}
			});

			// Trigger WooCommerce fragment/variation compatibility hook for themes and extensions.
			$(document.body).trigger('simpleproqv_popup_loaded', [host, target, productId]);
		}

		document.dispatchEvent(new CustomEvent('simpleproqv_popup_loaded', {
			detail: {
				dialog: host,
				content: target,
				productId: productId,
				trigger: activeTrigger
			}
		}));
	}

	/**
	 * Fetch and display a product inside the active Quick View container.
	 *
	 * @param {number} productId WooCommerce product ID.
	 */
	async function loadProduct(productId) {
		const target = getActiveBody();
		if (!productId || !target) {
			return;
		}

		if (activeRequest) {
			activeRequest.abort();
		}

		teardownProductControls();
		showLoader();
		updateNavState();

		const controller = new AbortController();
		activeRequest = controller;

		try {
			let data = null;

			// 1. Instant hit from Pro hover-intent prefetch cache if available.
			if (window.simpleproqvPrefetchCache && window.simpleproqvPrefetchCache.has(productId)) {
				data = window.simpleproqvPrefetchCache.get(productId);
			} else if (config.restUrl) {
				// 2. Primary cache-safe read-only REST endpoint (immune to stale page-cache nonces).
				const restRes = await window.fetch(config.restUrl + encodeURIComponent(String(productId)), {
					method: 'GET',
					credentials: 'same-origin',
					signal: controller.signal
				});
				if (restRes.ok) {
					data = await restRes.json();
				}
			}

			// 3. Automatic fallback to wp-admin AJAX handler if REST is disabled/blocked.
			if (!data) {
				const formData = new FormData();
				formData.append('action', 'simpleproqv_load_product');
				formData.append('nonce', config.nonce || '');
				formData.append('product_id', String(productId));

				const response = await window.fetch(config.ajaxUrl, {
					method: 'POST',
					credentials: 'same-origin',
					body: formData,
					signal: controller.signal
				});

				const payload = await response.json();

				if (controller !== activeRequest) {
					return;
				}

				if (!response.ok || !payload || !payload.success || !payload.data) {
					const errMsg = payload && payload.data && payload.data.message
						? payload.data.message
						: (response.status === 403 && config.i18n && config.i18n.sessionError
							? config.i18n.sessionError
							: (config.i18n && config.i18n.error ? config.i18n.error : 'Error'));
					activeRequest = null;
					showError(errMsg);
					return;
				}

				data = payload.data;
			}

			if (controller !== activeRequest) {
				return;
			}
			activeRequest = null;

			target.innerHTML = data.html || '';
			target.scrollTop = 0;

			initProductControls(data.product_id || productId);

			// Move focus to the close button safely for screen readers.
			const closeBtn = activeMode === 'inline'
				? (inlinePanel && inlinePanel.querySelector('[data-simpleproqv-inline-close]'))
				: dialog.querySelector('[data-simpleproqv-close]');
			if (closeBtn) {
				closeBtn.focus({ preventScroll: true });
			}
		} catch (error) {
			if (error && error.name === 'AbortError') {
				return;
			}
			activeRequest = null;
			showError((config.i18n && config.i18n.error) ? config.i18n.error : 'Error');
		}
	}

	/**
	 * Open the modal for a given product trigger element.
	 *
	 * @param {HTMLElement} trigger Clicked trigger element.
	 */
	function openModal(trigger) {
		const productId = parseInt(trigger.getAttribute('data-simpleproqv-product-id'), 10);
		if (!Number.isFinite(productId) || productId <= 0) {
			return;
		}

		activeTrigger = trigger;
		const overrideMode = trigger.getAttribute('data-simpleproqv-mode-override');
		activeMode = (overrideMode === 'modal' || overrideMode === 'drawer' || overrideMode === 'inline') ? overrideMode : defaultMode;

		if (dialog) {
			dialog.classList.toggle('simpleproqv-mode-drawer', activeMode === 'drawer');
			dialog.setAttribute('data-simpleproqv-mode', activeMode);
		}

		productList = collectVisibleProductIds();
		currentIndex = productList.indexOf(productId);
		if (currentIndex === -1) {
			productList.unshift(productId);
			currentIndex = 0;
		}

		if (activeMode === 'inline') {
			if (inlinePanel) {
				inlinePanel.remove();
			}
			inlinePanel = document.createElement('div');
			inlinePanel.className = 'simpleproqv-inline-panel';
			inlinePanel.setAttribute('role', 'region');
			inlinePanel.setAttribute('aria-label', (config.i18n && config.i18n.close) ? config.i18n.close : 'Quick View');

			const closeLabel = escapeHtml((config.i18n && config.i18n.close) ? config.i18n.close : 'Close');
			inlinePanel.innerHTML =
				'<button type="button" class="simpleproqv-inline-panel__close" data-simpleproqv-inline-close aria-label="' + closeLabel + '">' +
				'<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>' +
				'</button><div class="simpleproqv-inline-panel__body"></div>';
			inlineBodyEl = inlinePanel.querySelector('.simpleproqv-inline-panel__body');
			inlinePanel.addEventListener('click', function (e) {
				if (e.target.closest('[data-simpleproqv-inline-close]')) {
					closeInlinePanel();
				}
			});

			const anchorCard = trigger.closest('li.product') || trigger.closest('.product') || trigger.parentElement;
			if (anchorCard && anchorCard.parentElement) {
				anchorCard.insertAdjacentElement('afterend', inlinePanel);
			} else {
				trigger.insertAdjacentElement('afterend', inlinePanel);
			}

			loadProduct(productId);
			inlinePanel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
			return;
		}

		dialog.removeAttribute('data-closing');
		if (!dialog.open) {
			dialog.showModal();
		}

		loadProduct(productId);
	}

	/**
	 * Navigate to the previous or next product in the visible page list.
	 *
	 * @param {'prev'|'next'} direction Navigation direction.
	 */
	function navigate(direction) {
		if (!config.enableNavigation || productList.length <= 1) {
			return;
		}

		const delta = direction === 'next' ? 1 : -1;
		currentIndex = (currentIndex + delta + productList.length) % productList.length;
		const nextId = productList[currentIndex];
		loadProduct(nextId);
	}

	/**
	 * Ensure clicks on nested text inputs/selects do not hijack ArrowLeft/ArrowRight navigation.
	 *
	 * @param {EventTarget|null} target Event target.
	 * @return {boolean}
	 */
	function isFormControl(target) {
		if (!target || !target.tagName) {
			return false;
		}
		const tag = target.tagName.toLowerCase();
		return tag === 'input' || tag === 'textarea' || tag === 'select' || Boolean(target.isContentEditable);
	}

	/**
	 * Initialize listeners once DOM is ready.
	 */
	function init() {
		dialog = document.getElementById('simpleproqv-modal');
		if (!dialog) {
			return;
		}

		bodyEl = dialog.querySelector('[data-simpleproqv-body]');
		prevBtn = dialog.querySelector('[data-simpleproqv-nav="prev"]');
		nextBtn = dialog.querySelector('[data-simpleproqv-nav="next"]');

		// Delegated trigger click handler (works with AJAX pagination / infinite scroll / related items).
		document.addEventListener('click', function (event) {
			const trigger = event.target.closest('[data-simpleproqv-product-id]');
			if (!trigger || !trigger.classList.contains('simpleproqv-trigger')) {
				return;
			}
			if (dialog.contains(trigger) || (inlinePanel && inlinePanel.contains(trigger))) {
				const relatedId = parseInt(trigger.getAttribute('data-simpleproqv-product-id'), 10);
				if (Number.isFinite(relatedId) && relatedId > 0) {
					event.preventDefault();
					if (!productList.includes(relatedId)) {
						productList.push(relatedId);
					}
					currentIndex = productList.indexOf(relatedId);
					loadProduct(relatedId);
				}
				return;
			}
			event.preventDefault();
			openModal(trigger);
		});

		// Close button handler.
		dialog.addEventListener('click', function (event) {
			if (event.target.closest('[data-simpleproqv-close]')) {
				event.preventDefault();
				closeDialog(dialog);
				return;
			}

			const navEl = event.target.closest('[data-simpleproqv-nav]');
			if (navEl) {
				event.preventDefault();
				navigate(navEl.getAttribute('data-simpleproqv-nav'));
			}
		});

		// Route native close requests (Esc, closedby light dismiss) through animated close.
		dialog.addEventListener('cancel', function (event) {
			event.preventDefault();
			closeDialog(dialog);
		});

		// Cleanup and clear returnValue on close.
		dialog.addEventListener('close', function () {
			teardownProductControls();
			dialog.returnValue = '';
			activeTrigger = null;
		});

		// Fallback for browsers without <dialog closedby="any"> support (e.g., Safari).
		if (!('closedBy' in HTMLDialogElement.prototype)) {
			const isOutside = function (e) {
				const rect = dialog.getBoundingClientRect();
				return e.clientX < rect.left || e.clientX > rect.right || e.clientY < rect.top || e.clientY > rect.bottom;
			};
			let pressedOutside = false;
			dialog.addEventListener('pointerdown', function (e) {
				pressedOutside = e.target === dialog && isOutside(e);
			});
			dialog.addEventListener('pointerup', function (e) {
				if (pressedOutside && e.target === dialog && isOutside(e)) {
					closeDialog(dialog);
				}
				pressedOutside = false;
			});
		}

		// Keyboard navigation (Esc for inline panel, Left / Right) — honors RTL direction and ignores nested dialogs/inputs.
		document.addEventListener('keydown', function (event) {
			if (event.key === 'Escape' && inlinePanel) {
				closeInlinePanel();
				return;
			}
			if (!dialog.open || isFormControl(event.target)) {
				return;
			}
			// If another modal dialog (such as the Pro lightbox) is open above us, let it own keys.
			const openDialogs = document.querySelectorAll('dialog[open]');
			if (openDialogs.length > 0 && openDialogs[openDialogs.length - 1] !== dialog) {
				return;
			}

			if (event.key === 'ArrowLeft') {
				event.preventDefault();
				navigate(config.isRtl ? 'next' : 'prev');
			} else if (event.key === 'ArrowRight') {
				event.preventDefault();
				navigate(config.isRtl ? 'prev' : 'next');
			}
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})(window, document, window.jQuery);
