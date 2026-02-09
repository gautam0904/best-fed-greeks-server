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
import './lib/file-upload.js';

Foundation.Abide.defaults.patterns['telephone'] = /^\D?(\d{3})\D?\D?(\d{3})\D?(\d{4})(([ ]\d{1,12})?)$/;
Foundation.Abide.defaults.patterns['zip'] = /^(\d{5}(|-\d{4}))$/;

$(document).foundation();

$(document).ready(function() {
	if($('#covidModal').length > 0) {
		//$('#covidModal').foundation('open');
	}

	$('.reveal').on('open.zf.reveal', function() {
		$(this).foundation('_disableScroll');
	});
	$('.reveal').on('close.zf.reveal', function() {
		$(this).foundation('_enableScroll');
	});

	if($('.hero-image').length > 0) {
		var headerHeight = $('.data-sticky-container-header').length > 0 ? $('.data-sticky-container-header').height() : 0;
		$('.hero-image').css('max-height', window.innerHeight - headerHeight);
	}

	if($('.glide.chapter-carousel').length > 0) {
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

	if($('.glide.meal-samples-carousel').length > 0) {
		const config = {
			type: 'carousel',
			perView: '1',
			// autoplay: 5000,
			// hoverpause: false,
			breakpoints: {
			  1250: {
				perView: 1
			  },
			  900: {
				perView: 1
			  }
			}
		}

		$('.glide.meal-samples-carousel').each(function(idx, el) {
			new Glide('#' + el.id, config).mount();
		})
	}

	$('form.contact-form-tag').on('submit', function() {
		var me = this;

		var abideFormPlugin = $('.contact-form-tag').data().zfPlugin;

		if(!abideFormPlugin.validateForm()) {
			return false;
		}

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

	if($('.work-with-us-form-tag').length > 0) {
			// some other file.js
		var selector = '[data-file-input]';
		var elList = document.querySelectorAll(selector);
		var i;

		for ( i = 0; i < elList.length; i++ ) {
			var rahaFUP = new RAHAFileUpload();
			rahaFUP.init( elList[i] );
		}

		$('form.work-with-us-form-tag').on('submit', function() {
			var me = this;

			var abideFormPlugin = $('.work-with-us-form-tag').data().zfPlugin;
			var validation = abideFormPlugin.validateForm()

			if(!validation) {
				return false;
			}

			$('#form-send-load-modal').foundation('open')
			$(me).request('onWorkWithUsFormSubmit', {
				success:function(data) {
					if(!data['success']) {
						hideLoader();
						alert('Oops, there was a problem. Please try again.');
						return;
					}

					$("input[type='file']").val('');
					me.reset();
					$('#form-send-load-modal').foundation('close');
					$('#form-after-send-modal').foundation('open');
				}
			});
			return false;
		});
	}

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