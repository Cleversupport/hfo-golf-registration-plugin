(function () {
	'use strict';

	function initialize() {
		var forms = document.querySelectorAll('[data-hfo-golf-legacy-form]');
		Array.prototype.forEach.call(forms, function (form) {
			window.HFOGolfRecaptcha.bind(form, {
				tokenField: form.querySelector('[data-hfo-golf-legacy-recaptcha-token]'),
				submitButton: form.querySelector('button[type="submit"]'),
				onError: function () {
					window.alert('Unable to verify your registration. Please refresh the page and try again, or contact the event organizer.');
				}
			});
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initialize);
	} else {
		initialize();
	}
}());
