$(function() {
	var config = window.DASHBOARD_CONFIG;

	// General configurations

	$('.ui.accordion')
	  .accordion();

	$('.ui.dropdown')
	  .dropdown();

	  $('.ui.dropdown.house-actions')
	  .dropdown({
	  	action:'none'
	  });

	var showLoader = function() {
		$(".loading-mask").css('z-index', 9999999999999);
		$(".loading-mask").removeClass('disabled');
		$(".loading-mask").addClass('active');
		$(".loading-mask").css('position', 'fixed');
	};

	var openHouseSettings = function() {
		$(".loading-mask").css('z-index', 9999999999999);
	};


	var hideLoader = function() {
		$(".loading-mask").css('z-index', 99);
		$(".loading-mask").removeClass('active');
		$(".loading-mask").addClass('disabled');
		$(".loading-mask").css('position', 'fixed');
	};

	$('.modal').modal({
		allowMultiple:false
	});

	showLoader();

	var houseLocationOptions = [];
	config.house_locations.forEach(function(houseLocation) {
		houseLocationOptions.push({
			value:houseLocation['id'],
			name:houseLocation['name'],
			text:houseLocation['name']
		});
	});

	$('.house-location-picker').dropdown({
		placeholder:'House Location',
		values:houseLocationOptions,
		showOnFocus:false,
		clearable: false,
		onChange: function(value, text, $choice) {
			if(value != config.bfg_house_location_id) {
				document.location.href = '/backend/raha/bfgmm/dashboard/index?bfg_house_location_id=' + value;
			}
		}
	});

	$('.house-location-picker').dropdown('set selected', config.bfg_house_location_id);

	var showMessageModal = function(title, message) {
		$('.generic-message-modal').modal('show');
		$('.generic-message-modal .header').html(title);
		$('.generic-message-modal .message').html(message);
	};

	var showMealRepeatRemoveConfirmModal = function(houseId, callback) {
		$('.modal').modal({
			allowMultiple:true
		});

		$('.confirm-remove-meal-repeats-modal').modal('show');
		$('.confirm-remove-meal-repeats-modal').attr('style', 'max-height: 400px');

		$('.confirm-remove-meal-repeats-modal .button.ok').unbind();
		$('.confirm-remove-meal-repeats-modal .button.ok').on('click', function() {
			$('.modal').modal({
				allowMultiple:false
			});
			callback();
		});
	}

	var showDeactivateConfirmModal = function(houseId) {
		$('.modal').modal({
			allowMultiple:true
		});

		$('.deactivate-house-modal').modal('show');
		$('.deactivate-house-modal').attr('style', 'max-height: 400px');

		$('.deactivate-house-modal .button.ok').unbind();
		$('.deactivate-house-modal .button.ok').on('click', function() {
			$('.modal').modal({
				allowMultiple:false
			});
			showLoader();
			$.request('onDeactivateHouse', {
				data:{
					bfg_house_id:houseId
				},
				success:function(response) {
					hideLoader();

					showMessageModal(response.success ? 'Success' : 'Error', response.message ? response.message : 'Oops. Something went wrong');
					document.location.reload();
				}
			});
		});
	}

	var showApproveModal = function(houseId, mondayOfWeek, printUrl) {
		$('.modal').modal({
			allowMultiple:true
		});

		$('.approve-modal').modal('show');
		$('.approve-modal').attr('style', 'max-height: 400px');

		$('.approve-modal .button.ok').unbind();
		$('.approve-modal .button.ok').on('click', function() {
			$('.modal').modal({
				allowMultiple:false
			});
			showLoader();
			$.request('onApproveWeeklyMenu', {
				data:{
					bfg_house_id:houseId,
					monday_of_week:mondayOfWeek
				},
				success:function(response) {
					hideLoader();

					if(response.menu_status) {
						updateStatusTextOfWeekHouse(houseId, mondayOfWeek, response.menu_status);
					}

					if(response.success) {
						window.open(printUrl, '_blank');
					}

					showMessageModal(response.success ? 'Success' : 'Error', response.message ? response.message : 'Oops. Something went wrong');
				}
			});
		});
	};

	var showDenyModal = function(houseId, mondayOfWeek) {
		$('.modal').modal({
			allowMultiple:true
		});

		$('.deny-modal').modal('show');
		$('.deny-modal').attr('style', 'max-height: 500px');

		$('.deny-modal textarea').val('');

		$('.deny-modal .button.ok').unbind();
		$('.deny-modal .button.ok').on('click', function() {
			$('.modal').modal({
				allowMultiple:false
			});
			showLoader();
			$.request('onDenyWeeklyMenu', {
				data:{
					bfg_house_id:houseId,
					monday_of_week:mondayOfWeek,
					reason:$('.deny-modal textarea').val()
				},
				success:function(response) {
					hideLoader();

					if(response.menu_status) {
						updateStatusTextOfWeekHouse(houseId, mondayOfWeek, response.menu_status);
					}

					showMessageModal(response.success ? 'Success' : 'Error', response.message ? response.message : 'Oops. Something went wrong');
				}
			});
		});
	};

	var showHouseSettingsWin = function(houseId) {
		if(!houseId) {
			houseId = 0;
		}

		$('.house-settings-modal').modal('show');

		$('.house-settings-modal .main-container').css('display', 'none');

		$('.house-settings-modal .checklist-setup-row .remove-checklist-item').unbind();
		$('.house-settings-modal .checklist-setup-row').remove();

		var hasMealRepeatsOn = false,
			promptedToDelete = false;
		$('.house-settings-modal .save-button').unbind();
		$('.house-settings-modal .save-button').on('click', function() {
			var mealPlanServiceAvailability = {};

			var days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'],
				mealTypes = ['brunch', 'breakfast', 'lunch', 'dinner'];

			$.each(days, function(idx, day) {
				mealPlanServiceAvailability[day] = {};

				$.each(mealTypes, function(idx, mealType) {
					var clsType = day + '-' + mealType,
						sel = '.house-settings-modal .edit-meal-service .ui.enable-meal-service.checkbox.' + clsType.toLowerCase();

					if($(sel).checkbox('is checked')) {
						var key = mealType,
							otherSel  = sel + ' + .extra-settings-container';
						key = key.charAt(0).toUpperCase() + key.slice(1);

						var requireSignupChecked = $(otherSel + ' .require-signup').checkbox('is checked'),
							hasSignupSlots = requireSignupChecked && $(otherSel + ' .signup-time-slots-enabled').checkbox('is checked');
						mealPlanServiceAvailability[day][key] = {
							enabled:true,
							require_signup:requireSignupChecked,
							signup_cutoff_time:$(otherSel + ' .signup-cutoff-container .cutoff-time').dropdown('get value'),
							signup_cutoff_day:$(otherSel + ' .signup-cutoff-container .cutoff-day').dropdown('get value'),
							has_signup_slots:hasSignupSlots,
							signup_slots:hasSignupSlots ? $(otherSel + ' .signup-time-slots').dropdown('get value') : '',
							max_signups_per_slot:hasSignupSlots ? $(otherSel + ' .max-signups-per-slot').val() : '',
							has_late_plate:$(otherSel + ' .has-late-plate').checkbox('is checked'),
							late_plate_cutoff_time:$(otherSel + ' .late-plate-cutoff-container .cutoff-time').dropdown('get value'),
							late_plate_cutoff_day:$(otherSel + ' .late-plate-cutoff-container .cutoff-day').dropdown('get value')
						};
					}
				});
			});

			var enableMealRepeatsChecked = $('.house-settings-modal .enable-meal-repeats').checkbox('is checked');

			if(!enableMealRepeatsChecked && hasMealRepeatsOn && !promptedToDelete) {
				var myBtn = this;

				showMealRepeatRemoveConfirmModal(houseId, function() {
					promptedToDelete = true;
					$(myBtn).click()
				});
				return;
			}

			showLoader();

			var checklistSetupItems = [];

			$('.house-settings-modal .house-checklist-setup-grid .checklist-setup-row').each(function(idx, row) {
				var rowContainer = $(row);

				checklistSetupItems.push({
					id:  rowContainer.attr('checklist_setup_item_id'),
					type: rowContainer.find('.checklist-type').dropdown('get value'),
					frequency_type: 'weekly', // Always weekly for now
					day_of_week: rowContainer.find('.checklist-day-of-week').dropdown('get value'),
					time_of_day: rowContainer.find('.checklist-hour-of-day').dropdown('get value')
				})
			});

			$('.modal').modal({
				allowMultiple:true
			});
			$.request('onSaveHouseSettings', {
				data: {
					bfg_house_id:houseId,
					bfg_house_location_id: $('.house-settings-modal .house-location').dropdown('get value'),
					parent_bfg_house_id: $('.house-settings-modal .parent-house').dropdown('get value'),
					house_name:$('.house-settings-modal input[name="house_name"]').val(),
					max_users: $('.house-settings-modal input[name="max_users"]').val(),
					max_live_out_meals_per_week: $('.house-settings-modal input[name="max_live_out_meals_per_week"]').val(),
					enable_meal_plan_signup_emails:$('.house-settings-modal .enable-meal-plan-signup-emails').checkbox('is checked') ? 1 : 0,
					enable_meal_repeats:$('.house-settings-modal .enable-meal-repeats').checkbox('is checked') ? 1 : 0,
					bring_guest_for_brunch:$('.house-settings-modal .bring-guest-for-brunch').checkbox('is checked') ? 1 : 0,
					enable_meal_plan_signup: 1, // Always true right now, previously certain houses didn't have this
					mail_domain: $('.house-settings-modal input[name="mail_domain"]').val(),
					chef_user_id:$('.house-settings-modal .chef-select').dropdown('get value'),
					chef_user_ids:$('.house-settings-modal .other-chefs-select').dropdown('get value'),

					// Push notification options
					enable_chat_notification: $('.house-settings-modal .enable-chat-notification').checkbox('is checked') ? 1 : 0,
					enable_menu_denied_notification: $('.house-settings-modal .enable-menu-denied-notification').checkbox('is checked') ? 1 : 0,
					enable_signup_cutoff_notification: $('.house-settings-modal .enable-signup-cutoff-notification').checkbox('is checked') ? 1 : 0,
					enable_menu_deadline_notification: $('.house-settings-modal .enable-menu-deadline-notification').checkbox('is checked') ? 1 : 0,
					enable_budget_deadline_notification: $('.house-settings-modal .enable-budget-deadline-notification').checkbox('is checked') ? 1 : 0,
					enable_signup_reminder_notification: $('.house-settings-modal .enable-signup-reminder-notification').checkbox('is checked') ? 1 : 0,

					disable_meal_ratings: $('.house-settings-modal .disable-meal-ratings').checkbox('is checked') ? 1 : 0,
					disable_chef_ratings: $('.house-settings-modal .disable-chef-ratings').checkbox('is checked') ? 1 : 0,
					disable_requests_comments: $('.house-settings-modal .disable-requests-comments').checkbox('is checked') ? 1 : 0,
					disable_meal_likes: $('.house-settings-modal .disable-meal-likes').checkbox('is checked') ? 1 : 0,
					disable_chat: $('.house-settings-modal .disable-chat').checkbox('is checked') ? 1 : 0,
					disable_chat_interactions: $('.house-settings-modal .disable-chat-interactions').checkbox('is checked') ? 1 : 0,

					checklist_setup_items: JSON.stringify(checklistSetupItems),
					meal_plan_availability:JSON.stringify(mealPlanServiceAvailability)
				},
				success:function(response) {
					hideLoader();

					if(response && response.success) {
						$('.modal').modal({
							allowMultiple:false
						});

						showMessageModal('Success', (houseId ? 'Your Settings Have Been Saved Successfully' : 'Your Settings Have Been Saved Successfully. Reload the page to see the new house.'));
					}
					else {
						showMessageModal('Error', response && response.message ? response.message : 'Unknown error');
					}
				}
			});
		});

		$('.house-settings-modal .clear-parent-house').on('click', function() {
			$('.house-settings-modal .parent-house').dropdown('clear');
		});

		var rebindChecklistSetupActions = function() {
			$('.house-checklist-setup-grid .remove-checklist-item').unbind();
			$('.house-checklist-setup-grid .remove-checklist-item').on('click', function(event) {
				$(event.target).parent().parent().remove();
			});
		};

		var setupTypeChecklistCell = function(container, item) {
			var htmlParts = [
				'<div class="ui selection dropdown checklist-type">',
					'<input type="hidden" name="checklist_type" value="next_weeks_menu_submitted">',
					'<i class="dropdown icon"></i>',
					'<div class="default text">Type</div>',
					'<div class="menu">',
						'<div class="item" data-value="next_weeks_menu_submitted">Next Weeks Menu Submitted</div>',
						'<div class="item" data-value="next_weeks_budget">Next Weeks Budget</div>',
						'<div class="item" data-value="next_weeks_food_order">Next Weeks Food Order</div>',
					'</div>',
				'</div>'
			];

			$(container).html(htmlParts.join(''));

			$(container).children('.dropdown').dropdown();

			if(item) {
				$(container).children('.dropdown').dropdown('set selected', item.type);
			}
		};

		var setupDayOfWeekChecklistCell = function(container, item) {
			var htmlParts = [
				'<div class="ui selection dropdown checklist-day-of-week">',
					'<input type="hidden" name="checklist_day_of_week" value="monday">',
					'<i class="dropdown icon"></i>',
					'<div class="default text">Day of Week</div>',
					'<div class="menu">',
						'<div class="item" data-value="monday">Monday</div>',
						'<div class="item" data-value="tuesday">Tuesday</div>',
						'<div class="item" data-value="wednesday">Wednesday</div>',
						'<div class="item" data-value="thursday">Thursday</div>',
						'<div class="item" data-value="friday">Friday</div>',
						'<div class="item" data-value="saturday">Saturday</div>',
						'<div class="item" data-value="sunday">Sunday</div>',
					'</div>',
				'</div>'
			];

			$(container).html(htmlParts.join(''));

			$(container).children('.dropdown').dropdown();

			if(item) {
				$(container).children('.dropdown').dropdown('set selected', item.day_of_week);
			}
		};

		var setupHourOfDayChecklistCell = function(container, item) {
			var htmlParts = [
				'<div class="ui selection dropdown checklist-hour-of-day">',
					'<input type="hidden" name="checklist_hour_of_day" value="13:00:00">',
					'<i class="dropdown icon"></i>',
					'<div class="default text">Time</div>',
					'<div class="menu">',
						'<div class="item" data-value="12:00:00">12:00 PM</div>',
						'<div class="item" data-value="13:00:00">1:00 PM</div>',
						'<div class="item" data-value="14:00:00">2:00 PM</div>',
						'<div class="item" data-value="15:00:00">3:00 PM</div>',
						'<div class="item" data-value="16:00:00">4:00 PM</div>',
						'<div class="item" data-value="17:00:00">5:00 PM</div>',
						'<div class="item" data-value="18:00:00">6:00 PM</div>',
						'<div class="item" data-value="19:00:00">7:00 PM</div>',
						'<div class="item" data-value="20:00:00">8:00 PM</div>',
						'<div class="item" data-value="21:00:00">9:00 PM</div>',
						'<div class="item" data-value="22:00:00">10:00 PM</div>',
						'<div class="item" data-value="23:00:00">11:00 PM</div>',
						'<div class="item" data-value="00:00:00">12:00 AM</div>',
						'<div class="item" data-value="01:00:00">1:00 AM</div>',
						'<div class="item" data-value="02:00:00">2:00 AM</div>',
						'<div class="item" data-value="03:00:00">3:00 AM</div>',
						'<div class="item" data-value="04:00:00">4:00 AM</div>',
						'<div class="item" data-value="05:00:00">5:00 AM</div>',
						'<div class="item" data-value="06:00:00">6:00 AM</div>',
						'<div class="item" data-value="07:00:00">7:00 AM</div>',
						'<div class="item" data-value="08:00:00">8:00 AM</div>',
						'<div class="item" data-value="09:00:00">9:00 AM</div>',
						'<div class="item" data-value="10:00:00">10:00 AM</div>',
						'<div class="item" data-value="11:00:00">11:00 AM</div>',
					'</div>',
				'</div>'
			];

			$(container).html(htmlParts.join(''));

			$(container).children('.dropdown').dropdown();

			if(item) {
				$(container).children('.dropdown').dropdown('set selected', item.time_of_day);
			}
		};

		var addChecklistSetupItem = function(item) {
			var container = $('.house-settings-modal .house-checklist-setup-grid');

			var rowContainer = document.createElement('div');
			rowContainer.className = 'row checklist-setup-row';

			if(item) {
				$(rowContainer).attr('checklist_setup_item_id', item.id);
			}

			var cell1 = document.createElement('div');
			cell1.className = 'column grid-cell';
			cell1.innerHTML = 'Next Weeks Menu Submitted';

			setupTypeChecklistCell(cell1, item);

			var cell2 = document.createElement('div');
			cell2.className = 'column grid-cell';
			cell2.innerHTML = 'Weekly';

			var cell3 = document.createElement('div');
			cell3.className = 'column grid-cell';
			cell3.innerHTML = 'Tuesday';

			setupDayOfWeekChecklistCell(cell3, item);

			var cell4 = document.createElement('div');
			cell4.className = 'column grid-cell';
			cell4.innerHTML = '5:00 PM';

			setupHourOfDayChecklistCell(cell4, item);

			var cell5 = document.createElement('div');
			cell5.className = 'column grid-cell';
			cell5.innerHTML = '<button class="ui negative button remove-checklist-item">Remove</button>';

			$(rowContainer).append(cell1);
			$(rowContainer).append(cell2);
			$(rowContainer).append(cell3);
			$(rowContainer).append(cell4);
			$(rowContainer).append(cell5);

			$(container).append(rowContainer);

			rebindChecklistSetupActions();
		};

		$('.house-settings-modal .add-checklist-item').on('click', function() {
			addChecklistSetupItem();
		});

		var setupChecklistSetupItems = function(items) {
			items.forEach(function(item) {
				addChecklistSetupItem(item);
			});
		};

		showLoader();
		$.request('onLoadHouseSettings', {
			data:{
				bfg_house_id:houseId,
				bfg_house_location_id: config.bfg_house_location_id
			},
			success:function(response) {
				hideLoader();
				

				var checklistSetupItems = response.checklist_setup_items;
				hasMealRepeatsOn = !!response.enable_meal_repeats;

				if(checklistSetupItems && checklistSetupItems.length > 0) {
					setupChecklistSetupItems(checklistSetupItems);
				}

				$('.house-settings-modal .main-container').css('display', 'block');
				$('.house-settings-modal .enable-meal-plan-signup-emails').checkbox(response.enable_meal_plan_signup_emails ? 'set checked' : 'set unchecked');
				$('.house-settings-modal .enable-meal-repeats').checkbox(response.enable_meal_repeats ? 'set checked' : 'set unchecked');
				$('.house-settings-modal .bring-guest-for-brunch').checkbox(response.bring_guest_for_brunch ? 'set checked' : 'set unchecked');
				$('input[name="house_name"]').val(response.house_name);
				$('input[name="max_users"]').val(response.max_users);
				$('input[name="max_live_out_meals_per_week"]').val(response.max_live_out_meals_per_week);
				$('input[name="mail_domain"]').val(response.mail_domain);

				$('.house-settings-modal .enable-chat-notification').checkbox(response.enable_chat_notification ? 'set checked' : 'set unchecked');
				$('.house-settings-modal .enable-menu-denied-notification').checkbox(response.enable_menu_denied_notification ? 'set checked' : 'set unchecked');
				$('.house-settings-modal .enable-signup-cutoff-notification').checkbox(response.enable_signup_cutoff_notification ? 'set checked' : 'set unchecked');
				$('.house-settings-modal .enable-menu-deadline-notification').checkbox(response.enable_menu_deadline_notification ? 'set checked' : 'set unchecked');
				$('.house-settings-modal .enable-budget-deadline-notification').checkbox(response.enable_budget_deadline_notification ? 'set checked' : 'set unchecked');
				$('.house-settings-modal .enable-signup-reminder-notification').checkbox(response.enable_signup_reminder_notification ? 'set checked' : 'set unchecked');

				$('.house-settings-modal .disable-meal-ratings').checkbox(response.disable_meal_ratings ? 'set checked' : 'set unchecked');
				$('.house-settings-modal .disable-chef-ratings').checkbox(response.disable_chef_ratings ? 'set checked' : 'set unchecked');
				$('.house-settings-modal .disable-requests-comments').checkbox(response.disable_requests_comments ? 'set checked' : 'set unchecked');
				$('.house-settings-modal .disable-meal-likes').checkbox(response.disable_meal_likes ? 'set checked' : 'set unchecked');
				$('.house-settings-modal .disable-chat').checkbox(response.disable_chat ? 'set checked' : 'set unchecked');
				$('.house-settings-modal .disable-chat-interactions').checkbox(response.disable_chat_interactions ? 'set checked' : 'set unchecked');

				var houseOptions = [];
				response.houses.forEach(function(house) {
					houseOptions.push({
						value:house['id'],
						name:house['name'],
						text:house['name']
					});
				});

				var houseLocationOptions = [];
				response.house_locations.forEach(function(houseLocation) {
					houseLocationOptions.push({
						value:houseLocation['id'],
						name:houseLocation['name'],
						text:houseLocation['name']
					});
				});

				$('.house-settings-modal .parent-house').dropdown({
					placeholder:'Optional Parent House',
					values:houseOptions,
					showOnFocus:false,
					clearable: true
				});

				if(response.parent_bfg_house_id) {
					$('.house-settings-modal .parent-house').dropdown('set selected', response.parent_bfg_house_id);
				}

				$('.house-settings-modal .house-location').dropdown({
					placeholder:'House Location',
					values:houseLocationOptions,
					showOnFocus:false,
					clearable: false
				});

				if(response.bfg_house_location_id) {
					$('.house-settings-modal .house-location').dropdown('set selected', response.bfg_house_location_id);
				}

				var chefOptions = [];
				response.chefs.forEach(function(chef) {
					chefOptions.push({
						value:chef['id'],
						name:chef['name'],
						text:chef['name']
					});
				});

				$('.house-settings-modal .chef-select').dropdown({
					placeholder:'Choose Chef',
					values:chefOptions,
					showOnFocus:false
				});

				$('.house-settings-modal .other-chefs-select').dropdown({
					placeholder:'Choose Other Chefs',
					values:chefOptions,
					showOnFocus:false
				});

				$('.house-settings-modal .chef-select').dropdown('set selected', response.chef_user_id);

				if(response.chef_user_ids && response.chef_user_ids.forEach) {
					response.chef_user_ids.forEach(function(id) {
						$('.house-settings-modal .other-chefs-select').dropdown('set selected', id);
					});
				}

				$('.house-settings-modal .access-code-container').html(response.access_code);
				$('.house-settings-modal .live-out-student-access-code-container').html(response.live_out_access_code);
				$('.house-settings-modal .test-user-login-container').html(response.test_user_email + '/' + response.test_user_pass);

				var baseSel = '.house-settings-modal .edit-meal-service';
					enableCBSel = baseSel + ' .ui.enable-meal-service.checkbox';
				$(enableCBSel).checkbox('set unchecked');
				$(baseSel + ' .require-signup').checkbox('set unchecked');
				$(baseSel + ' .signup-time-slots-enabled').checkbox('set unchecked');
				$(baseSel + ' .has-late-plate').checkbox('set unchecked');
				$(baseSel + ' .extra-settings-container').css('display', 'none');
				$(baseSel + ' .signup-time-slots-enabled').css('display', 'none');
				$(baseSel + ' .signup-time-slots-container').css('display', 'none');
				$(baseSel + ' .signup-cutoff-container').css('display', 'none');
				$(baseSel + ' .late-plate-cutoff-container').css('display', 'none');
				$.each(response.meal_service_days, function(dayOfWeek, availableMealPlansConfig) {
					var availableMealPlans = Object.keys(availableMealPlansConfig);

					$.each(availableMealPlansConfig, function(mealPlan, mealPlanConfig) {
						var clsKey = dayOfWeek + '-' + mealPlan,
							sel = enableCBSel + '.' + clsKey.toLowerCase(),
							settingsSel = sel + ' + ' + '.extra-settings-container';
						$(sel).checkbox('set checked');
						$(settingsSel).css('display', 'block');

						if(mealPlanConfig['require_signup']) {
							var cutoffTime = mealPlanConfig['signup_cutoff_time'] ? mealPlanConfig['signup_cutoff_time'] : '13:00',
								cutoffDay = mealPlanConfig['signup_cutoff_day'] ? mealPlanConfig['signup_cutoff_day'] : 'same_day';

							$(settingsSel + ' .require-signup').checkbox('set checked');
							$(settingsSel + ' .signup-cutoff-container .cutoff-time').dropdown('set selected', cutoffTime);
							$(settingsSel + ' .signup-cutoff-container .cutoff-day').dropdown('set selected', cutoffDay);

							if(mealPlanConfig['has_signup_slots']) {
								$(settingsSel + ' .signup-time-slots-enabled').checkbox('set checked');
								$(settingsSel + ' .signup-time-slots-container .signup-time-slots').dropdown('clear');
								$(settingsSel + ' .signup-time-slots-container .signup-time-slots').dropdown('set selected', mealPlanConfig['signup_slots'] ? mealPlanConfig['signup_slots'].split(',') : []);
								$(settingsSel + ' .signup-time-slots-container .max-signups-per-slot').val(mealPlanConfig['max_signups_per_slot']);
							}
							else {
								$(settingsSel + ' .signup-time-slots-container .signup-time-slots').dropdown('clear');
							}
						}

						if(mealPlanConfig['has_late_plate']) {
							var cutoffTime = mealPlanConfig['late_plate_cutoff_time'] ? mealPlanConfig['late_plate_cutoff_time'] : '13:00',
								cutoffDay = mealPlanConfig['late_plate_cutoff_day'] ? mealPlanConfig['late_plate_cutoff_day'] : 'same_day';

							$(settingsSel + ' .has-late-plate').checkbox('set checked');
							$(settingsSel + ' .late-plate-cutoff-container .cutoff-time').dropdown('set selected', cutoffTime);
							$(settingsSel + ' .late-plate-cutoff-container .cutoff-day').dropdown('set selected', cutoffDay);
						}
					});
				});

			}
		});
	};

	hideLoader();

	var updateMenuStatusesWithColorIcons = function(selector, innerTag) {
		if(!innerTag) {
			innerTag = 'h4';
		}

		var resetColor = function(el) {
			el.removeClass('orange');
			el.removeClass('yellow');
			el.removeClass('red');
			el.removeClass('blue');
			el.removeClass('green');
		};

		$(selector).each(function(idx, el) {
			el = $(el);
			var myHtml = el.html();

			if(myHtml.indexOf('In Progress') != -1) {
				el.html('<' + innerTag + ' class="orange">In Progress <i class="circle outline icon"></i></' + innerTag + '>');
				resetColor(el);
				el.addClass('orange');
			}
			else if(myHtml.indexOf('Can Submit') != -1) {
				el.html('<' + innerTag + ' class="yellow">Can Submit <i class="hand point up outline icon"></i></' + innerTag + '>');
				resetColor(el);
				el.addClass('yellow');
			}
			else if(myHtml.indexOf('Submitted') != -1) {
				el.html('<' + innerTag + ' class="blue">Submitted <i class="thumbs up outline icon"></i></' + innerTag + '>');
				resetColor(el);
				el.addClass('blue');
			}
			else if(myHtml.indexOf('Changes Needed') != -1) {
				el.html('<' + innerTag + ' class="red">Changes Needed <i class="exclamation circle icon"></i></' + innerTag + '>');
				resetColor(el);
				el.addClass('red');
			}
			else if(myHtml.indexOf('Approved') != -1) {
				el.html('<' + innerTag + ' class="green">Approved <i class="check circle icon"></i></' + innerTag + '>');
				resetColor(el);
				el.addClass('green');
			}
		});
	};

	var updateStatusTextOfWeekHouse = function(houseId, mondayOfWeek, status) {
		var cls = '.' + mondayOfWeek + '-status-monday-date-for-house-' + houseId;
		$(cls).each(function(idx, el) {
			$(el).html(status);
		});

		updateMenuStatusesWithColorIcons('.upcoming-menu-status', 'span');
		updateMenuStatusesWithColorIcons('.details-menu-status', 'span');
		updateMenuStatusesWithColorIcons('.week-menu-list ' + cls, 'h4');
	};

	updateMenuStatusesWithColorIcons('.upcoming-menu-status', 'span');

	var hidingWeekView = false;
	var openHouseWeekMenuDetails = function(target) {
		var houseName = target.attr('house-name'),
			houseId = target.attr('house-id'),
			weekMenuData = JSON.parse(target.attr('week-menu-data')),
			headerDisplay = houseName + " | " + weekMenuData.display;

		$('.menu-details-modal').modal('show');
		$('.menu-details-modal .header-text').html(headerDisplay);

		$('.menu-details-modal .main-container').css('display', 'none');
		$('.menu-details-modal .submit-menu-button').css('display', 'none');

		$('.menu-details-modal .go-to-menu-button').unbind();
		$('.menu-details-modal .go-to-menu-button').on('click', function() {
			var url = config.menu_builder_url + '?bfg_house_id=' + houseId + '&without_approval=1&calendar_only=1&view=agendaWeek&start_date=' + weekMenuData.days[0],
				printUrl = config.menu_print_url + "?bfg_house_id=" + houseId + "&start=" + weekMenuData.days[0] + "&end=" + weekMenuData.days[weekMenuData.days.length - 1] + '&view_type=agendaWeek';
			//window.open(url, "_blank");
			//return;
			$('.house-menu-week-view')
				.modal({
					onVisible: function() {

						$('.house-menu-week-view iframe').attr('style', 'width: 100%; height: ' + ($('.house-menu-week-view').height() - $('.house-menu-week-view .header').height()) +  'px; border: none');
						$('.house-menu-week-view iframe').attr('src', url);
					},
					onHide:function() {
						if(hidingWeekView) return;
						hidingWeekView = true;
						openHouseWeekMenuDetails(target);
						hidingWeekView = false;
					}
				})
				.modal('show');
			$('.house-menu-week-view iframe').remove();
			$('.house-menu-week-view .approve-button').unbind();
			$('.house-menu-week-view .deny-button').unbind();

			$('.house-menu-week-view .approve-button').on('click', function() {
				showApproveModal(houseId, weekMenuData.monday_of_week, printUrl);
			});

			$('.house-menu-week-view .deny-button').on('click', function() {
				showDenyModal(houseId, weekMenuData.monday_of_week);
			});

			$('.house-menu-week-view .header-text').html(headerDisplay);
			$('.house-menu-week-view').append('<iframe style="width:100%; height:100%" src="about:blank"></iframe>');
			$('.house-menu-week-view').attr('style', "width: 100% !important; height: 95% !important; margin: 0em; margin-top: 2em; margin-bottom: 2em");
		});

		$('.menu-details-modal .submit-menu-button').unbind();
		$('.menu-details-modal .submit-menu-button').on('click', function() {
			showLoader();
			$.request('onSubmitWeeklyMenu', {
				data:{
					bfg_house_id:houseId,
					monday_of_week:weekMenuData.monday_of_week
				},
				success:function(response) {
					hideLoader();

					if(response.menu_status) {
						updateStatusTextOfWeekHouse(response.bfg_house_id, response.monday_of_week, response.menu_status);

						if(response.submitted) {

							var el = $('span[type="next_weeks_menu_submitted"]');
							el.html('<i class="green check circle icon"></i>');
							el.attr('completed', 1);
						}
					}

					showMessageModal(response.success ? 'Success' : 'Error', response.message ? response.message : 'Oops. Something went wrong');
				}
			});
		});

		hidingWeekView = false;

		showLoader();
		$.request('onLoadWeekMenuDetails', {
			data:{
				bfg_house_id:houseId,
				monday_of_week:weekMenuData.monday_of_week
			},
			success:function(response) {
				hideLoader();

				var weekDetails = response.week_with_details;

				$('.menu-details-modal .week-menu-status').html('<h4>Status: <span class="details-menu-status">' + weekDetails.menu_status + '</span></h4>');

				updateStatusTextOfWeekHouse(houseId, weekMenuData.monday_of_week, weekDetails.menu_status);

				var menuStatusOverviewHtml = '';

				if(weekDetails.menu_status == 'Can Submit' || weekDetails.menu_status == 'Changes Needed') {
					$('.menu-details-modal .submit-menu-button').css('display', 'inline-block');
				}
				else {
					$('.menu-details-modal .submit-menu-button').css('display', 'none');
				}

				if(weekDetails.menu_status != 'Submitted' && weekDetails.menu_status != 'Approved') {
					menuStatusOverviewHtml += '<h4><i class="exclamation circle icon ' + (weekDetails.past_due ? 'red' : 'yellow') + '"></i>Deadline: ' + weekDetails.deadline + '</h4>';
				}

				$.each(weekDetails.meal_type_statuses, function(idx, item) {
					var iconCls = item.status_level == "completed" ? "check circle icon green" : "exclamation circle icon red";
					menuStatusOverviewHtml += '<h4><i class="' + iconCls + '"></i>' + item.message + '</h4>';
				});

				$('.menu-details-modal .menu-status-overview .status-details').html(menuStatusOverviewHtml);

				if(weekDetails.distinct_comments.length > 0) {
					var commentHtml = '<h3>Comments:</h3>';

					commentHtml += '<p style="white-space:pre">' + weekDetails.distinct_comments.join('</p><p>') + '</p>';
					$('.menu-details-modal .menu-status-overview .comments').html(commentHtml);
					$('.menu-details-modal .menu-status-overview .comments').css('display', 'block');
				}
				else {
					$('.menu-details-modal .menu-status-overview .comments').css('display', 'none');
				}

				var byDayStatusHtml = '';

				$.each(weekDetails.meal_date_statuses, function(idx, item) {
					byDayStatusHtml += '<div class="item">';

					byDayStatusHtml += '<h4 class="day-status-date">' + item.date + '</h4>';

					if(item.meal_types_missing.length > 0) {
						byDayStatusHtml += '<p><i class="exclamation circle icon red"></i>Missing dishes for meals: ' + item.meal_types_missing.join(', ') + '</p>';
					}
					else if(item.changes_needed) {
						byDayStatusHtml += '<p><i class="exclamation circle icon red"></i>Changes Needed</p>';
					}
					else if(item.all_approved) {
						byDayStatusHtml += '<p><i class="check circle icon green"></i>Approved</p>';
					}
					else if(weekDetails.menu_status == 'Submitted') {
						byDayStatusHtml += '<p><i class="exclamation circle icon blue"></i>Submitted</p>';
					}
					else if(weekDetails.menu_status == 'Can Submit') {
						byDayStatusHtml += '<p><i class="exclamation circle icon yellow"></i>Can Submit</p>';
					}
					else if(item.meal_types_missing.length == 0) {
						byDayStatusHtml += '<p><i class="check circle circle icon blue"></i>All Dishes Added</p>';
					}

					if(item.comments.length > 0) {
						var commentHtml = '';

						commentHtml += '<div class="ui error message">';
						commentHtml += '<h4>Comments:</h4>';
						commentHtml += '<p style="white-space:pre">' + item.comments.join('</p><p>') + '</p>';
						commentHtml += '</div>';

						byDayStatusHtml += commentHtml;
					}


					byDayStatusHtml += '</div>';
				});

				$('.menu-details-modal .main-container .by-day-status-list').html(byDayStatusHtml);

				$('.menu-details-modal .main-container').css('display', 'block');
			}
		});
	}

	var openHouseMealPlanDetails = function(target) {
		var houseName = target.attr('house-name'),
			houseId = target.attr('house-id'),
			mealPlanData = JSON.parse(target.attr('meal-plan-data')),
			headerDisplay = houseName + " | " + mealPlanData.meal_time + ' on ' + mealPlanData.meal_datetime_formatted;

		$('.meal-plan-details-modal').modal('show');
		$('.meal-plan-details-modal .header-text').html(headerDisplay);
		$('.meal-plan-details-modal .main-container').css('display', 'none');

		/////////////////////////////
		// MEAL PLAN DETAILS MODAL //
		/////////////////////////////
		
		showLoader();
		$.request('onLoadHouseMealPlanDetails', {
			data:{
				bfg_house_id:houseId,
				meal_time:mealPlanData.meal_time,
				meal_datetime:mealPlanData.meal_datetime,
				meal_cutofftime:mealPlanData.cutoff_datetime
			},
			success:function(response) {
				hideLoader();

				var users = response.users,
					summary = response.summary,
					userListHtml = '';

				if(response.finalized) {
					$('.meal-plan-details-modal .meal-plan-status').html('<p><i class="check circle icon green"></i> <b>Sign Ups Finalized</b></p>')
				}
				else {
					$('.meal-plan-details-modal .meal-plan-status').html('<p><i class="exclamation circle icon yellow"></i> <b>Sign Ups Still Active</b></p>');
				}


				var statusOverviewHtml = '';

				statusOverviewHtml += '<h3>Summary</h3>';
				statusOverviewHtml += '<b>Person Count (Including Guests):</b> ' + summary.count;
				statusOverviewHtml += '<br/>';
				statusOverviewHtml += '<b>People With Allergies:</b> ' + summary.allergies;
				statusOverviewHtml += '<br/>';
				statusOverviewHtml += '<b>Guests Attending:</b> ' + summary.guests;
				statusOverviewHtml += '<br/>';
				statusOverviewHtml += '<b>Repeats:</b> ' + summary.repeats;

				$('.meal-plan-details-modal .meal-plan-status-overview').html(statusOverviewHtml);

				var num = 0;
				//////////////////////////////////////////////////////
				userListHtml += '<table class="ui celled table">';
					userListHtml += '<thead>';
						userListHtml += '<tr>';
							userListHtml += '<th>User Name</th>';
							userListHtml += '<th>Repeated?</th>';
							userListHtml += '<th>Allergies</th>';
							userListHtml += '<th>Dietary Preference</th>';
						userListHtml += '</tr>';
					userListHtml += '</thead>';
					$.each(users, function(idx, user) {
						num++
					userListHtml += '<tbody>';
						userListHtml += '<td data-label="User Name" style="text-transform: capitalize; font-weight: bold;">' + user.name +'</td>';
						userListHtml += '<td data-label="Repeated">' + (user.repeat ? '<span>Yes</span>' : '<span>No</span>')+'</td>';
						userListHtml += '<td data-label="Allergies" style="text-transform: capitalize;">'
							if (!user.allergies) {
								userListHtml += '<span style="color:green; font-style: italic;">no allergies</span>';
							} else {
								userListHtml += '<span style="color: red; font-weight: bold;">' + '<i class="exclamation circle icon"></i>' + user.allergies + '</span>';
							}
						userListHtml += '</td>';
						
						userListHtml += '<td data-label="Dietary Preference" style="text-transform: capitalize;">'
							if(!user.dietary_preferences) {
								userListHtml += '<span style="color:green; font-style: italic;">no dietary preference</span>';
							} else {
								userListHtml += '<span style="color: red; font-weight: bold;">' + '<i class="exclamation circle icon"></i>' + user.dietary_preferences + '</span>';
							}
						userListHtml += '</td>';
					userListHtml += '</tbody>';
					});
				userListHtml += '</table">';
				/////////////////////////////////////////////

				$('.meal-plan-details-modal .roster-sign-up-list').html(userListHtml);

				$('.meal-plan-details-modal .main-container').css('display', 'block');
			}
		});
	}


	////////////////////////
	// HOUSE ROSTER MODAL //
	////////////////////////
	var openHouseRoster = function(target) {
		var houseName = target.attr('house-name'),
			houseId = target.attr('house-id'),
			headerDisplay = houseName;

		$('.house-roster-modal').modal('show');
		$('.house-roster-modal .header-text').html(headerDisplay);
		$('.house-roster-modal .main-container').css('display', 'none');

		showLoader();
		$.request('onLoadHouseRoster', {
			data:{
				bfg_house_id:houseId
			},
			success:function(response) {
				hideLoader();

				var users = response.users;

				var userListHtml = '';

				var num = 0;

				userListHtml += '<table class="ui celled table">';
					userListHtml += '<thead>';
						userListHtml += '<tr>';
							userListHtml += '<th>User Name</th>';
							userListHtml += '<th>Allergies</th>';
							userListHtml += '<th>Dietary Preference</th>';
						userListHtml += '</tr>';
					userListHtml += '</thead>';
					$.each(users, function(idx, user) {
						num++
					userListHtml += '<tbody>';
						userListHtml += '<td data-label="User Name" style="text-transform: capitalize; font-weight: bold;">' + user.name +'</td>';
						userListHtml += '<td data-label="Allergies" style="text-transform: capitalize;">'
							if (!user.allergies) {
								userListHtml += '<span style="color:green; font-style: italic;">no allergies</span>';
							} else {
								userListHtml += '<span style="color: red; font-weight: bold;">' + '<i class="exclamation circle icon"></i>' + user.allergies + '</span>';
							}
						userListHtml += '</td>';
						
						userListHtml += '<td data-label="Dietary Preference" style="text-transform: capitalize;">'
							if (!user.dietary_preferences) {
								userListHtml += '<span style="color:green; font-style: italic;">no dietary preference</span>';
							} else {
								userListHtml += '<span style="color: red; font-weight: bold;">' + '<i class="exclamation circle icon"></i>' + user.dietary_preferences + '</span>';
							}
						userListHtml += '</td>';
					userListHtml += '</tbody>';
					});
				userListHtml += '</table">';

				if(!userListHtml) {
					userListHtml = '<h3>No students registered with house</h3>';
				}

				$('.house-roster-modal .roster-list').html(userListHtml);

				$('.house-roster-modal .main-container').css('display', 'block');
			}
		});
	}

	var openRatingsSummary = function(target) {
		var houseName = target.attr('house-name'),
			houseId = target.attr('house-id'),
			headerDisplay = houseName;

		$('.ratings-summary-modal').modal('show');
		$('.ratings-summary-modal .header-text').html(headerDisplay);
		$('.ratings-summary-modal .main-container').css('display', 'none');

		showLoader();
		$.request('onLoadRatingsSummary', {
			data:{
				bfg_house_id:houseId
			},
			success:function(response) {
				hideLoader();

				var mealRatingHtml = '',
					chefRatingHtml = '';

				$.each(response.meal_ratings_by_type, function(idx, arr) {
					mealRatingHtml += '<b class="summary-meal-type">' + arr['meal_type'] + ': ' + '</b>' + '<span class="summary-score">' + arr['score'] + ' (' + arr['total'] + ' ratings)' + '</span>';
					
					

					if(arr['total'] > 0) {
						mealRatingHtml += '<div class="big ui green button details-button meal-rating-details-' + arr['meal_type'] + '">View Details</div>';
					}
					mealRatingHtml += '<hr>';
					mealRatingHtml += '<br>';
				});

				var chefArr = response.chef_ratings;
				chefRatingHtml += '<b class="chef-rating-summary-details">' + '<span>Ratings Score: </span>' + '</b>' + '<span class="chef-rating-score">' + chefArr['score'] + ' (' + chefArr['total'] + ' ratings)' + '</span>';

				if(chefArr['total'] > 0) {
					chefRatingHtml += '<div class="big ui green button details-button chef-rating-details">View Details</div>';
				}

				$('.ratings-summary-modal .meal-ratings-summary').html(mealRatingHtml);
				$('.ratings-summary-modal .chef-ratings-summary').html(chefRatingHtml);

				var requestArr = response.requests,
					requestsSummary = '';
				requestsSummary += '<b class="summary-requests-highlight">' + requestArr['total'] + ' Requests &amp; Comments';

				if(requestArr['total'] > 0) {
					requestsSummary += '<div class="big ui green button details-button request-details">View Details</div>';
				}
				requestsSummary += '<hr>';
				requestsSummary += '<br>';

				$('.ratings-summary-modal .requests-summary').html(requestsSummary);

				////////////////////////
				// MEAL RATINGS MODAL //
				////////////////////////
				$.each(response.meal_ratings_by_type, function(idx, arr) {
					$('.ratings-summary-modal .meal-rating-details-' + arr['meal_type']).unbind();
					$('.ratings-summary-modal .meal-rating-details-' + arr['meal_type']).on('click', function() {
						console.log(arr);
						$('.modal').modal({
							allowMultiple:true
						});

						$('.meal-ratings-detail-modal').modal('show');
						$('.meal-ratings-detail-modal .header-text').html(houseName + ' ' + arr['meal_type'] + ' Ratings');

						var html = '';
							html += '<table class="ui celled table">';
								html += '<thead>';
									html += '<tr>';
										html += '<th>Meal Type</th>';
										html += '<th>Rating</th>';
										html += '<th style="width:50%">Feedback</th>';
										html += '<th>User</th>'
										html += '<th>Date</th>';
									html += '</tr>';
								html += '</thead>';
								$.each(arr['details'], function(idx, detailArr) {

									html += '<tbody>';
										html += '<td data-label="Meal Type">' + arr['meal_type'] +'</td>';
										html += '<td data-label="Rating">' + detailArr['score'] + '/' + detailArr['total_score'] +'</td>';
										html += '<td data-label="Feedback">' + detailArr['feedback'] +'</td>';
										html += '<td data-label="User">' + detailArr['user'] +'</td>';
										html += '<td data-label="Date">' + detailArr['meal_date'] +'</td>';
									html += '</tbody>';
								});
							html += '</table>';

						$('.meal-ratings-detail-modal .meal-ratings').html(html);
					});
				});
		
				$('.chef-rating-details').unbind();
				$('.chef-rating-details').on('click', function() {
					$('.modal').modal({
						allowMultiple:true
					});
					$('.chef-ratings-detail-modal').modal('show');


					$('.chef-ratings-detail-modal').modal('show');
					$('.chef-ratings-detail-modal .header-text').html(houseName + ' Chef Ratings');

					var html = '';
						html += '<table class="ui celled table">';
							html += '<thead>';
								html += '<tr>';
									html += '<th>Rating</th>';
									html += '<th>User</th>';
									html += '<th style="width:50%">Feedback</th>';
								html += '</tr>';
							html += '</thead>';
							$.each(chefArr['details'], function(idx, detailArr) {
							html += '<tbody>';
								html += '<td data-label="Rating">' + detailArr['score'] + '/' + detailArr['total_score'] +'</td>';
								html += '<td data-label="User">' + detailArr['user'] +'</td>';
								html += '<td data-label="Feedback">' + detailArr['feedback'] +'</td>';
							html += '</tbody>';
							});
						html += '</table>';

					$('.chef-ratings-detail-modal .chef-ratings').html(html);
				});

				$('.request-details').unbind();
				$('.request-details').on('click', function() {
					$('.modal').modal({
						allowMultiple:true
					});
					$('.request-details-modal').modal('show');

					$('.request-details-modal .header-text').html(houseName + ' Requests/Comments');

					var html = '';
					html += '<table class="ui celled table" style="word-break: inherit;">';
						html += '<thead>';
							html += '<tr>';
								html += '<th style="width:75%">Message</th>';
								html += '<th>User</th>';
								html += '<th>Created At</th>';
							html += '</tr>';
						html += '</thead>';
						$.each(requestArr['requests'], function(idx, detailArr) {
							html += '<tbody>';
								html += '<td data-label="Message">' + detailArr['message'] + '</td>';
								html += '<td data-label="User">' + detailArr['user'] + '</td>';
								html += '<td data-label="Created At">' + detailArr['created_at_formatted'] +'</td>';
							html += '</tbody>';
						});
					html += '</table>';

					$('.request-details-modal .requests').html(html);
				});

				$('.ratings-summary-modal .main-container').css('display', 'block');
			}
		});
	}

	// House Menus item click
	$('.dash-house-menus .selection.list .item').on('click', function(e) {
		var target = $(e.currentTarget);
		openHouseWeekMenuDetails(target);
	});

	$('.meal-plan-summary-list .selection.list .meal-plan-summary-item').on('click', function(e) {
		var target = $(e.currentTarget);

		openHouseMealPlanDetails(target);
	});

	$('.add-house-button').on('click', function(e) {
		showHouseSettingsWin();
	});

	$('.view-house-roster').on('click', function(e) {
		var target = $(e.currentTarget);

		openHouseRoster(target);
	});

	$('.view-ratings').on('click', function(e) {
		var target = $(e.currentTarget);

		openRatingsSummary(target);
	});

	$('.deactivate-house').on('click', function(e) {
		var target = $(e.currentTarget),
			houseId = target.attr('house-id');

		showDeactivateConfirmModal(houseId);
	});

	// Edit house settings button click
	$('.house-list .edit-house-settings').on('click', function(e) {
		var target = $(e.currentTarget),
			houseId = target.attr('house-id');

		showHouseSettingsWin(houseId);
	});


	//--- Setup House Settings Window Day/Meal Settings ---/
	$('.house-settings-modal .enable-meal-service').on('change', function(e) {
		var isChecked = $(e.currentTarget).checkbox('is checked');
		$(e.currentTarget).siblings('.extra-settings-container').css('display', isChecked ? 'block' : 'none');
	});

	var timeSlotOptions = [];
	for(var j = 12; j < 24; j++) {
		var hourDisplay = j > 12 ? j - 12 : j;
		var hourValue = j;

		if(hourValue < 10) {
			hourValue = "0" + hourValue;
		}

		for(var i = 0; i < 60; i += 5) {
			var minuteValue = i < 10 ? "0" + i : i;
			var minuteDisplay = i < 10 ? "0" + i : i;
			timeSlotOptions.push('<div class="item" data-value="' + hourValue + ':' + minuteValue + '">' + hourDisplay + ':' + minuteDisplay + ' PM</div>');
		}
	}

	for(var j = 0; j < 12; j++) {
		var hourDisplay = j;
		var hourValue = j;

		if(hourValue < 10) {
			hourValue = "0" + hourValue;
		}

		if(hourValue == 0) {
			hourDisplay = "12";
		}

		for(var i = 0; i < 60; i += 5) {
			var minuteValue = i < 10 ? "0" + i : i;
			var minuteDisplay = i < 10 ? "0" + i : i;
			timeSlotOptions.push('<div class="item" data-value="' + hourValue + ':' + minuteValue + '">' + hourDisplay + ':' + minuteDisplay + ' AM</div>');
		}
	}

	$('.house-settings-modal .extra-settings-container').html(
		[
			'<div class="ui checkbox require-signup">',
				'<input type="checkbox">',
				'<label>Require Signup</label>',
			'</div>',
			'<div class="ui signup-cutoff-container">',
				'<div class="house-setting-label">Cutoff Time</div>',
				'<div class="ui selection dropdown cutoff-time">',
					'<input type="hidden" name="cutoff_time" value="13:00">',
					'<i class="dropdown icon"></i>',
					'<div class="default text">Time</div>',
					'<div class="menu">',
						'<div class="item" data-value="12:00">12:00 PM</div>',
						'<div class="item" data-value="12:30">12:30 PM</div>',
						'<div class="item" data-value="13:00">1:00 PM</div>',
						'<div class="item" data-value="13:30">1:30 PM</div>',
						'<div class="item" data-value="14:00">2:00 PM</div>',
						'<div class="item" data-value="14:30">2:30 PM</div>',
						'<div class="item" data-value="15:00">3:00 PM</div>',
						'<div class="item" data-value="15:30">3:30 PM</div>',
						'<div class="item" data-value="16:00">4:00 PM</div>',
						'<div class="item" data-value="16:30">4:30 PM</div>',
						'<div class="item" data-value="17:00">5:00 PM</div>',
						'<div class="item" data-value="17:30">5:30 PM</div>',
						'<div class="item" data-value="18:00">6:00 PM</div>',
						'<div class="item" data-value="18:30">6:30 PM</div>',
						'<div class="item" data-value="19:00">7:00 PM</div>',
						'<div class="item" data-value="19:30">7:30 PM</div>',
						'<div class="item" data-value="20:00">8:00 PM</div>',
						'<div class="item" data-value="20:30">8:30 PM</div>',
						'<div class="item" data-value="21:00">9:00 PM</div>',
						'<div class="item" data-value="21:30">9:30 PM</div>',
						'<div class="item" data-value="22:00">10:00 PM</div>',
						'<div class="item" data-value="22:30">10:30 PM</div>',
						'<div class="item" data-value="23:00">11:00 PM</div>',
						'<div class="item" data-value="23:30">11:30 PM</div>',
						'<div class="item" data-value="00:00">12:00 AM</div>',
						'<div class="item" data-value="00:30">12:30 AM</div>',
						'<div class="item" data-value="01:00">1:00 AM</div>',
						'<div class="item" data-value="01:30">1:30 AM</div>',
						'<div class="item" data-value="02:00">2:00 AM</div>',
						'<div class="item" data-value="02:30">2:30 AM</div>',
						'<div class="item" data-value="03:00">3:00 AM</div>',
						'<div class="item" data-value="03:30">3:30 AM</div>',
						'<div class="item" data-value="04:00">4:00 AM</div>',
						'<div class="item" data-value="04:30">4:30 AM</div>',
						'<div class="item" data-value="05:00">5:00 AM</div>',
						'<div class="item" data-value="05:30">5:30 AM</div>',
						'<div class="item" data-value="06:00">6:00 AM</div>',
						'<div class="item" data-value="06:30">6:30 AM</div>',
						'<div class="item" data-value="07:00">7:00 AM</div>',
						'<div class="item" data-value="07:30">7:30 AM</div>',
						'<div class="item" data-value="08:00">8:00 AM</div>',
						'<div class="item" data-value="08:30">8:30 AM</div>',
						'<div class="item" data-value="09:00">9:00 AM</div>',
						'<div class="item" data-value="09:30">9:30 AM</div>',
						'<div class="item" data-value="10:00">10:00 AM</div>',
						'<div class="item" data-value="10:30">10:30 AM</div>',
						'<div class="item" data-value="11:00">11:00 AM</div>',
						'<div class="item" data-value="11:30">11:30 AM</div>',
					'</div>',
				'</div>',
				'<div class="house-setting-label">Cutoff Day</div>',
				'<div class="ui selection dropdown cutoff-day">',
					'<input type="hidden" name="cutoff_day" value="same_day">',
					'<i class="dropdown icon"></i>',
					'<div class="default text">Day</div>',
					'<div class="menu">',
						'<div class="item" data-value="same_day">Same Day</div>',
						'<div class="item" data-value="prior_day">Prior Day</div>',
					'</div>',
				'</div>',
			'</div>',
			'<div class="ui checkbox signup-time-slots-enabled">',
				'<input type="checkbox">',
				'<label>Signup Slots</label>',
			'</div>',
			'<div class="ui signup-time-slots-container">',
				'<div class="house-setting-label">Time Slots</div>',
				'<div class="ui multiple selection dropdown signup-time-slots">',
					'<input type="hidden" name="signup_time_slots" value="">',
					'<i class="dropdown icon"></i>',
					'<div class="default text">Time</div>',
					'<div class="menu">',
						timeSlotOptions.join("\n"),
					'</div>',
				'</div>',
				'<div class="default text">Max Signups Per Slot</div>',
				'<div style="width:100%" class="ui input">',
					'<input class="max-signups-per-slot" type="number" min="0" placeholder="Leave empty for no restriction">',
				'</div><br/>',
			'</div>',
			'<br/><div class="ui checkbox has-late-plate">',
				'<input type="checkbox">',
				'<label>Has Late Plate</label>',
			'</div>',
			'<div class="ui late-plate-cutoff-container">',
				'<div class="house-setting-label">Late Plate Cutoff Time</div>',
				'<div class="ui selection dropdown cutoff-time">',
					'<input type="hidden" name="cutoff_time" value="13:00">',
					'<i class="dropdown icon"></i>',
					'<div class="default text">Time</div>',
					'<div class="menu">',
						'<div class="item" data-value="12:00">12:00 PM</div>',
						'<div class="item" data-value="12:30">12:30 PM</div>',
						'<div class="item" data-value="13:00">1:00 PM</div>',
						'<div class="item" data-value="13:30">1:30 PM</div>',
						'<div class="item" data-value="14:00">2:00 PM</div>',
						'<div class="item" data-value="14:30">2:30 PM</div>',
						'<div class="item" data-value="15:00">3:00 PM</div>',
						'<div class="item" data-value="15:30">3:30 PM</div>',
						'<div class="item" data-value="16:00">4:00 PM</div>',
						'<div class="item" data-value="16:30">4:30 PM</div>',
						'<div class="item" data-value="17:00">5:00 PM</div>',
						'<div class="item" data-value="17:30">5:30 PM</div>',
						'<div class="item" data-value="18:00">6:00 PM</div>',
						'<div class="item" data-value="18:30">6:30 PM</div>',
						'<div class="item" data-value="19:00">7:00 PM</div>',
						'<div class="item" data-value="19:30">7:30 PM</div>',
						'<div class="item" data-value="20:00">8:00 PM</div>',
						'<div class="item" data-value="20:30">8:30 PM</div>',
						'<div class="item" data-value="21:00">9:00 PM</div>',
						'<div class="item" data-value="21:30">9:30 PM</div>',
						'<div class="item" data-value="22:00">10:00 PM</div>',
						'<div class="item" data-value="22:30">10:30 PM</div>',
						'<div class="item" data-value="23:00">11:00 PM</div>',
						'<div class="item" data-value="23:30">11:30 PM</div>',
						'<div class="item" data-value="00:00">12:00 AM</div>',
						'<div class="item" data-value="00:30">12:30 AM</div>',
						'<div class="item" data-value="01:00">1:00 AM</div>',
						'<div class="item" data-value="01:30">1:30 AM</div>',
						'<div class="item" data-value="02:00">2:00 AM</div>',
						'<div class="item" data-value="02:30">2:30 AM</div>',
						'<div class="item" data-value="03:00">3:00 AM</div>',
						'<div class="item" data-value="03:30">3:30 AM</div>',
						'<div class="item" data-value="04:00">4:00 AM</div>',
						'<div class="item" data-value="04:30">4:30 AM</div>',
						'<div class="item" data-value="05:00">5:00 AM</div>',
						'<div class="item" data-value="05:30">5:30 AM</div>',
						'<div class="item" data-value="06:00">6:00 AM</div>',
						'<div class="item" data-value="06:30">6:30 AM</div>',
						'<div class="item" data-value="07:00">7:00 AM</div>',
						'<div class="item" data-value="07:30">7:30 AM</div>',
						'<div class="item" data-value="08:00">8:00 AM</div>',
						'<div class="item" data-value="08:30">8:30 AM</div>',
						'<div class="item" data-value="09:00">9:00 AM</div>',
						'<div class="item" data-value="09:30">9:30 AM</div>',
						'<div class="item" data-value="10:00">10:00 AM</div>',
						'<div class="item" data-value="10:30">10:30 AM</div>',
						'<div class="item" data-value="11:00">11:00 AM</div>',
						'<div class="item" data-value="11:30">11:30 AM</div>',
					'</div>',
				'</div>',
				'<div class="house-setting-label">Cutoff Day</div>',
				'<div class="ui selection dropdown cutoff-day">',
					'<input type="hidden" name="cutoff_day" value="same_day">',
					'<i class="dropdown icon"></i>',
					'<div class="default text">Day</div>',
					'<div class="menu">',
						'<div class="item" data-value="same_day">Same Day</div>',
						'<div class="item" data-value="prior_day">Prior Day</div>',
					'</div>',
				'</div>',
			'</div>'
		].join('')
	);

	$('.house-settings-modal .has-late-plate').on('change', function(e) {
		var isChecked = $(e.currentTarget).checkbox('is checked');
		$(e.currentTarget).siblings('.late-plate-cutoff-container').css('display', isChecked ? 'block' : 'none');
	});

	$('.house-settings-modal .require-signup').on('change', function(e) {
		var isChecked = $(e.currentTarget).checkbox('is checked');
		$(e.currentTarget).siblings('.signup-cutoff-container').css('display', isChecked ? 'block' : 'none');
		$(e.currentTarget).siblings('.signup-time-slots-enabled').css('display', isChecked ? 'block' : 'none');
	});

	$('.house-settings-modal .signup-time-slots-enabled').on('change', function(e) {
		var isChecked = $(e.currentTarget).checkbox('is checked');
		$(e.currentTarget).siblings('.signup-time-slots-container').css('display', isChecked ? 'block' : 'none');
	});

	$('.house-settings-modal .extra-settings-container .dropdown').dropdown();

	// Edit overall settings button
	$('.edit-overall-settings').on('click', function(e) {
		var target = $(e.currentTarget);

		$('.overall-settings-modal').modal('show');
		$('.overall-settings-modal').modal('show');

		$('.enable-menu-cutoff').checkbox(config.settings.menu_cutoff_enabled ? 'set checked' : 'set unchecked');
		$('.enable-push-notifications').checkbox(config.settings.enable_push_notifications ? 'set checked' : 'set unchecked');
		$('.enable-late-plate-emails').checkbox(config.settings.late_plate_email_system_enabled ? 'set checked' : 'set unchecked');

		$('.overall-settings-modal .save-button').unbind();
		$('.overall-settings-modal .save-button').on('click', function() {
			showLoader();

			config.settings.menu_cutoff_enabled = $('.enable-menu-cutoff').checkbox('is checked');
			config.settings.enable_push_notifications = $('.enable-push-notifications').checkbox('is checked');
			config.settings.late_plate_email_system_enabled = $('.enable-late-plate-emails').checkbox('is checked');

			$.request('onSaveSettings', {
				data: {
					enable_menu_cutoff:config.settings.menu_cutoff_enabled,
					enable_push_notifications: config.settings.enable_push_notifications,
					enable_late_plate_email_system:config.settings.late_plate_email_system_enabled
				},
				success:function(response) {
					hideLoader();

					showMessageModal('Success', 'Your Settings Have Been Saved Successfully');
				}
			});
		});
	});

	$('.save-chef-announcement.button').on('click', function(e) {
		showLoader();
		$.request('onSaveChefAnnouncements', {
			data: {
				announcements:$('#RichEditor-announcements').data('oc.richEditor').getContent()
			},
			success:function(response) {
				hideLoader();

				if(response.success) {
					showMessageModal('Success', 'Saved announcements.');
				}
				else {
					showMessageModal('Error', response.message ? response.message : 'Oops. Something went wrong.');
				}
			}
		});
	});

	// View house menu button click
	$('.house-list .view-house-menu').on('click', function(e) {
		var houseId = $(e.currentTarget).attr('house-id');
		window.open(config.menu_builder_url + '?bfg_house_id=' + houseId, "_blank");
	});

	$('.checklist-check').on('click', function(e) {
		var container = $(e.currentTarget),
			setupId = parseInt(container.attr('checklist_setup_id')),
			completed = parseInt(container.attr('completed')),
			type = container.attr('type');

		showLoader();
		$.request('onSaveChecklistItem', {
			data: {
				checklist_setup_id: setupId,
				type:type,
				completed:completed ? 0 : 1 // Change it to opposite of what it is currently.
			},
			success:function(response) {
				hideLoader();

				if(response.success) {
					if(completed) {
						container.html('<i class="circle outline icon"></i>');
						container.attr('completed', "0");
					}
					else {
						container.attr('completed', "1");
						container.html('<i class="green check circle icon"></i>');
					}

					if(response.menu_status) {
						updateStatusTextOfWeekHouse(response.bfg_house_id, response.monday_of_week, response.menu_status);
					}

					showMessageModal('Success', !completed ? 'Item has been marked as completed' : 'Item has been marked as incomplete');
				}
				else {
					showMessageModal('Error', response.message ? response.message : 'Oops. Something went wrong.');
				}
			}
		});

	});
});