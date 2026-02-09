(function() {
	$(document).on('ready', function() {
		$('form.contact-form-tag').on('submit', function() {
			var me = this;

			$('#form-send-load-modal').foundation('open')
			$(me).request('onContactFormSubmit', {
				success:function() {
					me.reset();
					$('#form-send-load-modal').foundation('close');
					$('#form-after-send-modal').foundation('open');
				}
			});
			return false;
		})
	});
})();