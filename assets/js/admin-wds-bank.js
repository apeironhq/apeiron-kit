(function ($, document) {
	'use strict';

	var ROOT = '[data-wds-bank]';

	function config() {
		var node = document.querySelector('[data-apeiron-admin-config="wds-bank"]');
		return node ? JSON.parse(node.getAttribute('data-config')) : null;
	}

	function feedback(root, message, state) {
		$(root).find('[data-wds-bank-feedback]').text(message).attr('data-state', state || '');
	}

	function changed(root) {
		$(root).find('[data-wds-bank-count]').text($(root).find('input:checkbox:checked').length);
		feedback(root, config().i18n.dirty, 'dirty');
	}

	// Handlers sit on the document because the dashboard swaps its tabs without a page load.
	$(document)
		.on('change', ROOT + ' input:checkbox', function () { changed($(this).closest(ROOT)); })
		.on('click', '[data-wds-bank-pick]', function () {
			var pick = this.getAttribute('data-wds-bank-pick');
			var root = $(this).closest(ROOT);
			root.find('input:checkbox').each(function () {
				this.checked = pick === 'all' || (pick === 'common' && this.hasAttribute('data-common'));
			});
			changed(root);
		})
		.on('input', '[data-wds-bank-search]', function () {
			var query = this.value.trim().toLowerCase();
			var root = $(this).closest(ROOT);
			var found = 0;
			root.find('fieldset').each(function () {
				var visible = 0;
				$(this).find('label').each(function () {
					var match = this.textContent.toLowerCase().indexOf(query) !== -1;
					this.hidden = !match;
					visible += match ? 1 : 0;
				});
				this.hidden = !visible;
				found += visible;
			});
			root.find('[data-wds-bank-empty]').prop('hidden', found > 0);
		})
		.on('click', '[data-wds-bank-save]', function () {
			var button = $(this);
			var root = button.closest(ROOT);
			var settings = config();
			var controls = root.find('input, button');
			var banks = root.find('input:checkbox:checked').map(function () { return this.value; }).get().join(',');

			controls.prop('disabled', true);
			feedback(root, settings.i18n.saving);
			$.post(settings.ajaxUrl, { action: 'apeiron_save_wds_bank', nonce: settings.nonce, banks: banks })
				.done(function (response) {
					var message = response && response.data && response.data.message;
					feedback(root, message || settings.i18n.failed, response && response.success ? 'saved' : 'error');
				})
				.fail(function (xhr) {
					var data = xhr.responseJSON && xhr.responseJSON.data;
					feedback(root, (data && data.message) || settings.i18n.failed, 'error');
				})
				.always(function () { controls.prop('disabled', false); });
		});
})(jQuery, document);
