/* Choose Free Gift – admin settings */
jQuery(function ($) {
	var $body = $('#cfg-thresholds tbody');

	$('#cfg-add-row').on('click', function () {
		var i = Date.now();
		var html = $('#tmpl-cfg-row').html().replace(/\{\{i\}\}/g, i);
		$body.append(html);
	});

	$body.on('click', '.cfg-remove-row', function () {
		$(this).closest('tr').remove();
	});

	if ($.fn.wpColorPicker) {
		$('.cfg-color').wpColorPicker();
	}
});
