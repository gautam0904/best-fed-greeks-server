import $ from 'jquery';
import 'what-input';
import Glide from '@glidejs/glide';

// Foundation JS relies on a global variable. In ES6, all imports are hoisted
// to the top of the file so if we used `import` to import Foundation,
// it would execute earlier than we have assigned the global variable.
// This is why we have to use CommonJS require() here since it doesn't
// have the hoisting behavior.
window.jQuery = $;
require('foundation-sites');

// If you want to pick and choose which modules to include, comment out the above and uncomment
// the line below
//import './lib/foundation-explicit-pieces';


$(document).foundation();

$(document).ready(function() {
	if($('#covidModal').length > 0) {
		//$('#covidModal').foundation('open');
	}

	if($('.glide').length > 0) {
		const config = {
			type: 'carousel',
			perView: '4',
			breakpoints: {
			  1250: {
				perView: 3
			  },
			  900: {
				perView: 1
			  }
			}
		}
		new Glide('.glide', config).mount();
	}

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
	});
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

	$('.apply-recipe-filters-main').on('click', function() {
		var origin = document.location.origin;

		var searchVal = $('.search-form-main input[name="search"]').val();
		var dishTypeEls = $('.search-form-main input[name="dish_type"]');
		var dishTypes = [];

		$.each(dishTypeEls, function(idx, dishTypeEl) {
			if(dishTypeEl.checked) {
				dishTypes.push(dishTypeEl.value);
			}
		});

		if(searchVal || dishTypes.length > 0) {
			document.location.href = origin + '/recipes?' + (searchVal ? 'search=' + searchVal : '') + (searchVal ? '&' : '') + (dishTypes.length > 0 ? 'dish_types=' + dishTypes.join(',') : '');
		}
		else {
			document.location.href = origin + '/recipes';
		}
	});

	$('.apply-recipe-filters-mobile').on('click', function() {
		var origin = document.location.origin;

		var searchVal = $('.search-form-mobile input[name="search"]').val();
		var dishTypeEls = $('.search-form-mobile input[name="dish_type"]');
		var dishTypes = [];

		$.each(dishTypeEls, function(idx, dishTypeEl) {
			if(dishTypeEl.checked) {
				dishTypes.push(dishTypeEl.value);
			}
		});

		if(searchVal || dishTypes.length > 0) {
			document.location.href = origin + '/recipes?' + (searchVal ? 'search=' + searchVal : '') + (searchVal ? '&' : '') + (dishTypes.length > 0 ? 'dish_types=' + dishTypes.join(',') : '');
		}
		else {
			document.location.href = origin + '/recipes';
		}
	});
});