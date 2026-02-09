(function() {

	//$.ready(function() {
		var currentOrbit;

		$('div.portfolio-item-container div.portfolio-item-image').on('click', function() {
			var me = this,
				modal = $('#fullScreenPhotos'),
				orbit;
			if(!currentOrbit) {
				orbit = modal.find('.orbit');
				currentOrbit = new Foundation.Orbit(orbit, {
					timerDelay:10000
				});
			}
			modal.foundation('toggle');
			currentOrbit.$wrapper.height(modal.height() - (modal.height() * .1));
			var curIdx = currentOrbit.$slides.filter('.is-active').eq(0).attr('data-slide-index'),
				newIdx = parseInt($(me).attr('data-slide-index'));
			
			if(curIdx != newIdx) {
				currentOrbit.changeSlide(true, $(currentOrbit.$slides[newIdx]));
			}
		});
	//});
})();