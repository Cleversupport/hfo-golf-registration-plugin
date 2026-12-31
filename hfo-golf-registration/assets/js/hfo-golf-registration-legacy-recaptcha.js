/* global grecaptcha */
(function () {
	'use strict';

	function initializeForm(form) {
		var submitting = false;
		var siteKey = form.getAttribute('data-recaptcha-site-key') || '';
		var action = form.getAttribute('data-recaptcha-action') || 'hfo_golf_registration_submit';
		var tokenField = form.querySelector('[data-hfo-golf-legacy-recaptcha-token]');
		var submitButton = form.querySelector('button[type="submit"]');

		function restoreButton() {
			if (submitButton) {
				submitButton.disabled = false;
			}
		}

		function displayError() {
			window.alert('Unable to verify your registration. Please refresh the page and try again, or contact the event organizer.');
		}

		form.addEventListener('submit', function (event) {
			if (submitting) {
				return;
			}

			event.preventDefault();
			if (!siteKey || !tokenField || !window.grecaptcha ||
				typeof window.grecaptcha.ready !== 'function' ||
				typeof window.grecaptcha.execute !== 'function') {
				displayError();
				return;
			}

			tokenField.value = '';
			if (submitButton) {
				submitButton.disabled = true;
			}

			window.grecaptcha.ready(function () {
				window.grecaptcha.execute(siteKey, { action: action }).then(function (token) {
					if (!token) {
						restoreButton();
						displayError();
						return;
					}

					tokenField.value = token;
					submitting = true;
					HTMLFormElement.prototype.submit.call(form);
				}).catch(function () {
					restoreButton();
					displayError();
				});
			});
		});
	}

	function initialize() {
		var forms = document.querySelectorAll('[data-hfo-golf-legacy-form]');
		Array.prototype.forEach.call(forms, initializeForm);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initialize);
	} else {
		initialize();
	}
}());
