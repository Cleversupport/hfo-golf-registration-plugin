(function () {
	'use strict';

	function bind(form, options) {
		var pending = false;
		var tokenField = options.tokenField;
		var submitButton = options.submitButton;

		form.addEventListener('submit', function (event) {
			event.preventDefault();
			if (pending || (options.validate && !options.validate())) {
				return;
			}

			var siteKey = form.getAttribute('data-recaptcha-site-key');
			var action = form.getAttribute('data-recaptcha-action');
			var captcha = window.grecaptcha;
			if (tokenField) {
				tokenField.value = '';
			}
			if (!tokenField || !siteKey || !action || !captcha || typeof captcha.ready !== 'function' || typeof captcha.execute !== 'function') {
				options.onError();
				return;
			}

			pending = true;
			if (submitButton) {
				submitButton.disabled = true;
			}

			var settled = false;
			var timer = window.setTimeout(fail, 15000);
			function fail() {
				if (settled) {
					return;
				}
				settled = true;
				window.clearTimeout(timer);
				pending = false;
				tokenField.value = '';
				if (submitButton) {
					submitButton.disabled = false;
				}
				options.onError();
			}

			try {
				captcha.ready(function () {
					if (settled) {
						return;
					}
					try {
						Promise.resolve(captcha.execute(siteKey, { action: action })).then(function (token) {
							if (settled) {
								return;
							}
							if (typeof token !== 'string' || !token.trim()) {
								fail();
								return;
							}
							tokenField.value = token;
							// Native submission avoids recursion through this listener.
							window.HTMLFormElement.prototype.submit.call(form);
							settled = true;
							window.clearTimeout(timer);
						}).catch(fail);
					} catch (error) {
						fail();
					}
				});
			} catch (error) {
				fail();
			}
		});
	}

	window.HFOGolfRecaptcha = { bind: bind };
}());
