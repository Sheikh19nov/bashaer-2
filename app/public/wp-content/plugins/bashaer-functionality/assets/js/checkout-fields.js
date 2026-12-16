/**
 * Checkout block field config. Classic checkout is handled in PHP.
 *
 * wc-settings prints wcSettings before this file.
 */
(function () {
	var fields = window.wcSettings && window.wcSettings.defaultFields;
	var label = window.bashaerCheckoutFields && window.bashaerCheckoutFields.fullName;

	if (!fields) {
		return;
	}

	if (fields.email) {
		fields.email.required = false;
	}

	if (fields.phone) {
		fields.phone.required = true;
		fields.phone.hidden = false;
	}

	if (fields.first_name && label) {
		fields.first_name.label = label;
	}

	if (fields.last_name) {
		fields.last_name.required = false;
		fields.last_name.hidden = true;
	}

	if (fields.postcode) {
		fields.postcode.required = false;
		fields.postcode.hidden = true;
	}
}());
