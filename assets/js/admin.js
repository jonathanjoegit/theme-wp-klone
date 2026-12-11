(function ($) {
	'use strict';
	var sectionList = $('[data-klone-section-list]');
	if (sectionList.length) {
		var updateSectionOrder = function (changedRow) {
			var order = [];
			var rowCount = sectionList.find('[data-klone-section-row]').length;
			sectionList.find('[data-klone-section-row]').each(function (index) {
				order.push($(this).attr('data-slug'));
				$(this).find('[data-klone-move="up"]').prop('disabled', 0 === index);
				$(this).find('[data-klone-move="down"]').prop('disabled', index === rowCount - 1);
			});
			$('#klone-section-order').val(JSON.stringify(order));
			if (changedRow && changedRow.length) {
				var position = changedRow.prevAll('[data-klone-section-row]').length + 1;
				$('#klone-section-order-status').text(changedRow.children('th').text() + ' : position ' + position + ' sur ' + rowCount + '.');
			}
		};
		sectionList.on('click', '[data-klone-move]', function () {
			var row = $(this).closest('[data-klone-section-row]');
			if ('up' === $(this).attr('data-klone-move')) { row.prevAll('[data-klone-section-row]').first().before(row); }
			else { row.nextAll('[data-klone-section-row]').first().after(row); }
			updateSectionOrder(row);
		});
		updateSectionOrder();
	}

	$(document).on('click', '.klone-choose-image', function (event) {
		event.preventDefault();
		var button = $(this);
		var field = button.closest('div').find('.klone-image-input');
		var preview = button.closest('div').next('.klone-image-preview');
		var frame = wp.media({ title: 'Choisir une image', button: { text: 'Utiliser cette image' }, multiple: false });
		frame.on('select', function () {
			var attachment = frame.state().get('selection').first().toJSON();
			field.val(attachment.url);
			preview.attr('src', attachment.url).show();
		});
		frame.open();
	});
	$(document).on('input', '.klone-image-input', function () {
		var preview = $(this).closest('div').next('.klone-image-preview');
		if (this.value) { preview.attr('src', this.value).show(); } else { preview.hide(); }
	});
})(jQuery);
