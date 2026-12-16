(function () {
	'use strict';

	if (typeof inlineEditPost === 'undefined') {
		return;
	}

	var wpInlineEdit = inlineEditPost.edit;

	inlineEditPost.edit = function (id) {
		wpInlineEdit.apply(this, arguments);

		var postId = 0;

		if (typeof id === 'object') {
			postId = parseInt(this.getId(id), 10);
		} else {
			postId = parseInt(id, 10);
		}

		if (!postId) {
			return;
		}

		var statusEl = document.getElementById('bashaer_lot_status_' + postId);

		if (!statusEl) {
			return;
		}

		var row = document.getElementById('edit-' + postId);

		if (!row) {
			return;
		}

		var select = row.querySelector('select[name="bashaer_lot_status"]');

		if (select) {
			select.value = (statusEl.textContent || '').trim();
		}
	};
})();
