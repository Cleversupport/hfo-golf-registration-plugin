(function () {
	'use strict';
	var config = window.HFOGolfCheckoutSecurity;
	if (!config) return;

	function verificationError() {
		return { code: 'hfo_checkout_verification_failed', message: config.errorMessage, data: { status: 403 } };
	}

	function token() {
		return new Promise(function (resolve, reject) {
			var captcha = window.grecaptcha;
			var done = false;
			var timer = window.setTimeout(fail, 15000);
			function fail() {
				if (done) return;
				done = true;
				window.clearTimeout(timer);
				reject(verificationError());
			}
			if (!config.siteKey || !captcha || typeof captcha.ready !== 'function' || typeof captcha.execute !== 'function') {
				fail();
				return;
			}
			try {
				captcha.ready(function () {
					if (done) return;
					try {
						Promise.resolve(captcha.execute(config.siteKey, { action: config.action })).then(function (value) {
							if (done) return;
							if (typeof value !== 'string' || !value.trim()) {
								fail();
								return;
							}
							done = true;
							window.clearTimeout(timer);
							resolve(value);
						}).catch(fail);
					} catch (error) { fail(); }
				});
			} catch (error) { fail(); }
		});
	}

	function honeypot(parent) {
		var field = parent.querySelector('[data-hfo-checkout-honeypot]');
		if (field) return field;
		var wrapper = document.createElement('div');
		wrapper.style.cssText = 'position:absolute;left:-10000px;width:1px;height:1px;overflow:hidden;';
		wrapper.setAttribute('aria-hidden', 'true');
		var label = document.createElement('label');
		label.textContent = 'Website';
		field = document.createElement('input');
		field.type = 'text';
		field.name = config.trapField;
		field.autocomplete = 'off';
		field.tabIndex = -1;
		field.setAttribute('data-hfo-checkout-honeypot', '');
		label.appendChild(field);
		wrapper.appendChild(label);
		parent.appendChild(wrapper);
		return field;
	}

	function isCheckoutPost(options) {
		try {
			var headers = new Headers(options.headers || {});
			var method = headers.get('X-HTTP-Method-Override') || options.method || 'GET';
			if (method.toUpperCase() !== 'POST') return false;
			var url = new URL(options.path || options.url || '', window.location.origin);
			if (url.origin !== window.location.origin) return false;
			var route = url.searchParams.get('rest_route') || url.pathname;
			return /(?:^|\/wp-json)\/wc\/store(?:\/v\d+)?\/checkout(?:\/\d+)?\/?$/i.test(route);
		} catch (error) { return false; }
	}

	// The WooCommerce Checkout Block imports @wordpress/api-fetch. Generate a fresh token
	// in its middleware, immediately before the existing checkout POST; do not touch reads or PUTs.
	if (window.wp && window.wp.apiFetch && typeof window.wp.apiFetch.use === 'function') {
		var inFlight = false;
		window.wp.apiFetch.use(function (options, next) {
			if (!isCheckoutPost(options)) return next(options);
			if (inFlight) return Promise.reject(verificationError());
			var trap = honeypot(document.body);
			if (trap.value !== '') return Promise.reject(verificationError());
			inFlight = true;
			return token().then(function (value) {
				if (trap.value !== '') throw verificationError();
				var headers = {};
				new Headers(options.headers || {}).forEach(function (v, k) { headers[k] = v; });
				headers['x-hfo-checkout-token'] = value;
				headers['x-hfo-checkout-trap'] = 'empty';
				return next(Object.assign({}, options, { headers: headers }));
			}).finally(function () { inFlight = false; });
		});
	}

	// Classic WooCommerce checkout fallback; Woo's checkout_place_order hook is
	// synchronous, so pause it, obtain the token, then resume the normal form handler.
	if (window.jQuery) {
		window.jQuery(function ($) {
			var form = document.querySelector('form.checkout');
			if (!form) return;
			var trap = honeypot(form);
			var hidden = document.createElement('input');
			hidden.type = 'hidden';
			hidden.name = config.tokenField;
			form.appendChild(hidden);
			var waiting = false, resume = false;
			$(form).on('checkout_place_order.hfoSecurity', function () {
				if (resume) {
					resume = false;
					return true;
				}
				if (waiting) return false;
				hidden.value = '';
				if (trap.value !== '') {
					window.alert(config.errorMessage);
					return false;
				}
				waiting = true;
				token().then(function (value) {
					waiting = false;
					hidden.value = value;
					resume = true;
					$(form).trigger('submit');
					resume = false;
				}).catch(function () {
					waiting = false;
					resume = false;
					hidden.value = '';
					window.alert(config.errorMessage);
				});
				return false;
			});
		});
	}
}());
