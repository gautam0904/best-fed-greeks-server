$(function() {
	/** Initialize calendar */

	var
		houses = [],
		userHouseIds = [],
		config = window.MENU_BUILDER_CONFIG,
		houseConfig = {},
		currentHouseId = config.bfg_house_id ? config.bfg_house_id : null,
		selection = null;

	var showLoader = function() {
		$(".loading-mask").removeClass('disabled');
		$(".loading-mask").addClass('active');
		$(".loading-mask").css('z-index', 9999999999999);
		$(".loading-mask").css('position', 'fixed');
	};

	var hideLoader = function() {
		$(".loading-mask").removeClass('active');
		$(".loading-mask").addClass('disabled');
		$(".loading-mask").css('z-index', 99);
		$(".loading-mask").css('position', 'fixed');
	};

	$('.modal').modal({
		closable:false
	});

	var copyInitialized = false;

	var loadHouseSettings = function() {
		houseConfig = {};

		showLoader();
		$.request('onLoadHouseSettings', {
			data:{
				bfg_house_id:currentHouseId
			},
			success:function(response) {
				hideLoader();
				houseConfig = response;
			}
		});
	};

	var getHouseNameFromId = function(houseId) {
		var foundHouse = false;

		$.each(houses, function(idx, house) {
			if(house.id == houseId) {
				foundHouse = house;
			}
		});

		return foundHouse ? foundHouse.name : 'N/A';
	};

	$('.modal').modal({
		allowMultiple:true
	});

	var showMessageModal = function(title, message) {
		$('.generic-message-modal').modal('hide');
		setTimeout(function() {

			$('.generic-message-modal').modal('show');
			$('.generic-message-modal .header').html(title);
			$('.generic-message-modal .message').html(message);
		}, 100);
	};

	var calendar = $('#calendar').fullCalendar({
		defaultView: config.defaultView,
		defaultDate:config.defaultDate,
		height:'parent',
		droppable:true,
		selectable:true,
		firstDay:1,
		header: {
			left:'prev,title,next',
			center:'changeHouse',
			right:'quickAdd,month,agendaWeek'
		},
		footer: {
			left: config.super_chef ? 'copy,print,viewsignups,settings,submit,' + (!config.without_approval ? 'approve,deny' : '') : 'submit,copy,print'
		},
		customButtons: {
			copy:{
				text:'Copy',
				click:function() {
					if(!selection) return;

					var userHouseId = userHouseIds[0];

					if(config.super_chef && !userHouseId) {
						var houseOptions = [];
						houses.forEach(function(house) {
							houseOptions.push({
								value:house['id'],
								name:house['name'],
								text:house['name']
							});
						})

						$('.copy-to-house-dropdown').dropdown({
							placeholder:'Choose house',
							values:houseOptions,
							onChange:function(value, text) {

								if(value) {
									$('.copy-menu-dishes-modal .copy-to-date-label').html('<b>Copy To "' + text + '":</b>');
									userHouseId = value;
								}
							}
						});
					}
					else {
						$('.copy-to-house-dropdown').css('display', 'none');
					}

					var copyFromDate = moment(selection.end.toDate()).format('l');
					$('.copy-menu-dishes-modal').modal('show');
					$('.copy-menu-dishes-modal .copy-from-date-label').html('<b>Copy From "' + getHouseNameFromId(currentHouseId) + '":</b> ' + copyFromDate);
					$('.copy-menu-dishes-modal .copy-to-date-label').html('<b>Copy To "' + getHouseNameFromId(userHouseId) + '":</b>');

					$('.copy-menu-dishes-modal .copy-button').unbind();
					$('.copy-menu-dishes-modal .copy-button').on('click', function() {
						var copyToDate = $('.copy-menu-dishes-modal .datepicker').val(),
							copyToHouseId = userHouseId,
							copyFromHouseId = currentHouseId;

						if(!copyToHouseId) {
							showMessageModal('Error', 'Must pick a house to copy to');
							return;
						}

						if(!copyToDate) {
							showMessageModal('Error', 'Must pick a date');
							return;
						}

						if(!MENU_BUILDER_CONFIG.super_chef && config.cutoff_enabled && moment(copyToDate).valueOf() < moment(MENU_BUILDER_CONFIG.cutoff_date).valueOf()) {
							showMessageModal('Error', 'Copying to date past cutoff');
							return;	
						}

						showLoader();

						$.request('onCopyEvents', {
							data: {
								copy_from_date:copyFromDate,
								copy_to_date:copyToDate,
								copy_to_house_id:copyToHouseId,
								copy_from_house_id:copyFromHouseId
							},
							success:function(response) {
								hideLoader();

								$('.copy-menu-dishes-modal').modal('hide');
								showMessageModal('Success', 'Copied menu items to date successfully');

								if(copyFromHouseId == copyToHouseId) {
									calendar.removeEvents();
									calendar.refetchEvents();
								}
							}
						});
					});

					if(!copyInitialized) {
						copyInitialized = true;
						$('.copy-menu-dishes-modal .datepicker').datepick({
							dateFormat: 'mm/dd/yyyy',
							rules: {
						        validFormatPicker: {
						            required: true,
						            dpDate: true
						        }
						    }, 
						    messages: { 
						        validFormatPicker: 'Please enter a valid date (mm/dd/yyyy)'
						    }
						});
					}
					else {
						$('.copy-menu-dishes-modal .datepicker').val(null);
					}
				}
			},
			print: {
				text:'Print',
				click:function() {
					if(calendar.getView().type != 'agendaWeek') {
						$('.print-only-available-for-week-view').modal('show');
						return;
					}

					var startDateStr = calendar.getView().start.toISOString(),
						endDateStr = moment(calendar.getView().end.toDate()).format('YYYY-MM-DD');

					window.open(
						config.base_url + '/print?title=' + calendar.getView().title + '&bfg_house_id=' + currentHouseId + '&start=' + startDateStr + '&end=' + endDateStr + '&view_type=' + calendar.getView().type
					)
				}
			},
			approve:!config.without_approval ? {
				text:'Approve',
				click: function() {
					if(!selection) return;

					$('.approve-modal').modal('show');
					$('.approve-modal .actions .ok').on('click', function() {	
						showLoader();

						$.request('onApproveEvents', {
							data: {
								bfg_house_id:currentHouseId,
								start:selection.start.toISOString(),
								end:moment(selection.end.toDate()).format('YYYY-MM-DD')
							},
							success:function(response) {
								hideLoader();
								calendar.removeEvents();
								calendar.refetchEvents();
							}
						});
					});
				}
			} : null,
			deny:!config.without_approval ? {
				text:'Deny',
				click: function() {
					if(!selection) return;

					$('.deny-modal').modal('show');
					$('.deny-modal textarea').val('');
					$('.deny-modal .actions .ok').on('click', function() {	
						showLoader();

						$.request('onDenyEvents', {
							data: {
								bfg_house_id:currentHouseId,
								start:selection.start.toISOString(),
								end:moment(selection.end.toDate()).format('YYYY-MM-DD'),
								notes:$('.deny-modal textarea').val()
							},
							success:function(response) {
								hideLoader();
								calendar.removeEvents();
								calendar.refetchEvents();
							}
						});
					});
				}
			} : null,
			submit:{
				text:'Submit For Approval',
				click: function() {
					$('.submit-menu-modal').modal('show');
					$('.submit-menu-modal .actions .ok').on('click', function() {	
						if(calendar.getView().type != 'agendaWeek') {
							showMessageModal('Error', 'Switch to week view to submit the menu');
							return;
						}

						showLoader();

						var startDateStr = calendar.getView().start.toISOString(),
							endDateStr = moment(calendar.getView().end.toDate()).format('YYYY-MM-DD');

						$.request('onSubmitMenuForApproval', {
							data: {
								bfg_house_id:currentHouseId,
								start:startDateStr,
								end:endDateStr
							},
							success:function(response) {
								hideLoader();

								if(response.success) {
									showMessageModal('Success', 'Successfully submitted menu');
								}
								else {
									showMessageModal('Error', response.message ? response.message : 'Oops. Something went wrong');
								}

								calendar.removeEvents();
								calendar.refetchEvents();
							}
						});
					});
				}
			},
			changeHouse:{
				text:'House: Loading...',
				click: function() {
					$('.change-house-modal').modal('show');

					var houseOptions = [];
					houses.forEach(function(house) {
						houseOptions.push({
							value:house['id'],
							name:house['name'],
							text:house['name']
						});
					})

					$('.house-dropdown').dropdown({
						placeholder:'Choose house',
						values:houseOptions,
						onChange:function(value, text) {

							if(value) {
								currentHouseId = value;
								window.currentHouseId = value;
								$('.change-house-modal').modal('hide');
								$(".fc-changeHouse-button").html('House: ' + text);
								calendar.removeEvents();
								calendar.refetchEvents();
								loadHouseSettings();
							}
						}
					});
				}
			},
			quickAdd:{
				text:'Quick Add',
				click: function(event) {
					var outerScope = event.view;

					if(calendar.getView().type != 'agendaWeek') {
						$('.quick-add-only-available-for-week-view').modal('show');
						return;
					}

					if(!config.super_chef && userHouseIds.indexOf(currentHouseId * 1) == -1) {
						$('.unable-to-edit-houses-menu').modal('show');
						return;	
					}

					var weekMonday = getCurrentDay(0),
						weekCutoff = getCurrentDay((MENU_BUILDER_CONFIG.cutoff_day_numeric == 0 ? 7 : MENU_BUILDER_CONFIG.cutoff_day_numeric)  - 1); // Account for days past monday. From server comes in as sunday being 0

					if(!MENU_BUILDER_CONFIG.super_chef && config.cutoff_enabled && moment(weekCutoff).valueOf() < moment(MENU_BUILDER_CONFIG.cutoff_date).valueOf()) {
						$('.entire-week-past-cutoff-date').modal('show');
						return;	
					}

					var calendarEl = calendar.el[0];
					var weekString = calendarEl.querySelector('h2').innerHTML;

					document.querySelector('.quick-add-modal .quick-add-week').innerHTML = weekString;
					document.querySelector('.quick-add-modal .quick-add-week').style = "text-align:center;";

					$('.new-recipe').remove();

					var weekDishes = window.allMenuDishes.filter(function(menuDish) {
						return menuDish.menuDishId && moment(menuDish.start) >= moment(weekMonday) && 
							moment(menuDish.start) < moment(weekMonday).add(1, 'w');
					});

					var mealServiceDays = houseConfig.meal_service_days;
					$('.search-all-container').each(function(idx, el) {
						var myDayOfWeek = $(el).attr('day_of_week');
						var myMealType = $(el).attr('meal_type');
						myMealType = myMealType[0].toUpperCase() + myMealType.substring(1);

						var readonly = !mealServiceDays[myDayOfWeek] || !mealServiceDays[myDayOfWeek][myMealType] || !mealServiceDays[myDayOfWeek][myMealType]['enabled'];


						$(el).find('input').attr('readonly', readonly);
						$(el).parent('.meal-cell').css('background-color', readonly ? '#dddddd' : '#ffffff');
					});
					populateQuickBuilderGrid(weekDishes);
					
					$('.quick-add-modal').modal({ observeChanges:true })
					.modal({
						onHide: function(element) {
							calendar.removeEvents();
							calendar.refetchEvents();
						}
					})
					.modal('show');

				}
			},
			viewsignups: {
				text:'Signups',
				click:function() {
					if(!selection) return;

					var startDateStr = moment(selection.start.toISOString()).format('YYYY-MM-DD');

					window.open(
						config.base_url + '/viewSignups?title=' + calendar.getView().title + '&bfg_house_id=' + currentHouseId + '&date=' + startDateStr
					);
				}
			},
		},
		unselectAuto:false,
		unselect: function() {
			selection = null
		},
		select: function(start, end) {
			selection = {
				start:start,
				end:end
			};
		},
		eventClick: function(event) {
			$('.view-event-modal').modal('show');
			$('.view-event-modal .actions .view-recipe').on('click', function() {	
				window.open(event.url);
			});

			if(config.super_chef || (event.approved != 1 && userHouseIds.indexOf(currentHouseId * 1) != -1)) {
				$('.view-event-modal .actions .remove-event').css('display', 'inline-block');
				$('.view-event-modal .actions .remove-event').on('click', function() {
					if(event.menuDishId) {
						showLoader();
						$('.view-event-modal').modal('hide');
						$.request('onDeleteEvent', {
							data: {
								bfg_house_id:currentHouseId,
								id:event.menuDishId
							},
							success:function(response) {
								calendar.removeEvents(event._id);
								calendar.refetchEvents();
							}
						});
					}
					else {
						calendar.removeEvents(event._id);
						$('.view-event-modal').modal('hide');
					}
				});
			}
			else {
				$('.view-event-modal .actions .remove-event').css('display', 'none');
			}
			return false;
		},
		eventRender: function(eventObj, $el) {
			if(eventObj.denied) {
				$el.attr('title', "Denied\n\n" + eventObj.denied_message);
			}
		},
		eventLimit: 5,
		// businessHours:[{
		// 	dow: [1,2,3,4]
		// },{
		// 	dow: [0]
		// }],
		events:function(start, end, timezone, callback) {
			if(!currentHouseId) return;

			showLoader();
			$.request('onLoadEvents', {
				data: {
					bfg_house_id:currentHouseId,
					start:start.format('YYYY-MM-DD'),
					end:end.format('YYYY-MM-DD')
				},
				success:function(response) {
					hideLoader();

					window.allMenuDishes = response['events'];

					callback(response['events']);
				}
			});
		},
		eventOrder:'mealTime,order,menuDishId',
		timezone:false,
		eventAllow: function(dropInfo, draggedEvent) {
			return config.super_chef || (config.config.cutoff_enabled && moment(dropInfo.start.toISOString()).isAfter(config.cutoff_date));
		},
		eventReceive: function(event) {
			event.allDay = true;

			$('.meal-time-modal').modal('show');

			var mealTimeOptions = [{
				value:1,
				name:'Breakfast',
				text:'Breakfast'
			},{
				value:2,
				name:'Lunch',
				text:'Lunch'
			},{
				value:3,
				name:'Dinner',
				text:'Dinner'
			},{
				value:4,
				name:'Brunch',
				text:'Brunch'
			},{
				value:0,
				name:'Cancel',
				text:'Cancel'
			}];

			$('.meal-time-options').dropdown({
				placeholder:'Choose meal time',
				values:mealTimeOptions,
				onChange:function(value) {
					if(value && value !== '0') {
						$('.meal-time-modal').modal('hide');

						event.mealTime = value;
						event.order = 0;
						if(value == '1') {
							event.backgroundColor = "#32b44a";
						}
						else if(value == '2') {
							event.backgroundColor = '#2d84c6';
						}
						else if(value == '3') {
							event.backgroundColor = '#ed2024';
						}
						else {
							event.backgroundColor = '#f99e26';
							event.textColor = 'black';
						}

						showLoader();
						$.request('onSaveEvent', {
							data:{
								bfg_house_id:currentHouseId,
								menu_dish_id:event.menuDishId ? event.menuDishId : 0,
								recipe_id:event.recipeId,
								start_date:event.start.format('YYYY-MM-DD'),
								meal_type:value == '1' ? 'Breakfast' : (value == '2' ? 'Lunch' : (value == '3' ? 'Dinner' : (value == '4' ? 'Brunch' : '')))
							},
							success:function(response) {
								hideLoader();
								calendar.removeEvents();
								calendar.refetchEvents();
							}
						});

						if(!event.menuDishId) {
							loadAllRecipes();
						}

						calendar.updateEvent(event);
					}
					else if(value === '0'){
						$('.meal-time-modal').modal('hide');
						calendar.removeEvents(event._id);
					}
				}
			});

		}
	}).data('fullCalendar');

	$('.category-dropdown').dropdown();

	var initialized = false;

	/** Recipe infinite scroll/draggable support */
	var resetInfiniteScroll = function() {
		var $recipeContainer = $('.recipe-container');

		if(initialized) {
			$recipeContainer.data('infiniteScroll').destroy();
			$recipeContainer.data('infiniteScroll', null);
			$('.recipe-container').children().remove();
			$('.view-more-button').css('display', 'inherit');
		}

		$recipeContainer.infiniteScroll({
			path: function() {
				var infScroll = $recipeContainer.data('infiniteScroll'),
				categoryValue = $('.category-dropdown').dropdown('get value'),
				searchValue = $('.search-container input').val();

				return 'onLoadMoreRecipes?page=' + (infScroll ? infScroll.pageIndex : 1) + (categoryValue ? '&categories=' + categoryValue : '') + (searchValue ? '&search=' + searchValue : '');
			},
			checkLastPage: '.pagination__next',
			button: '.view-more-button',
			scrollThreshold: false,
			append: '.recipe',
			status: '.page-load-status'
		});
		$recipeContainer.on('append.infiniteScroll', function() {
			$('.recipe').each(function() {
						// store data so the calendar knows to render an event upon drop
						$(this).data('event', {
							recipeId: $(this).attr('data-recipe-id'),
							title: $.trim($(this).text()), // use the element's text as the event title
							url: $(this).attr('data-recipe-url'),
							stick: true // maintain when user navigates (see docs on the renderEvent method)
						});

						// make the event draggable using jQuery UI
						$(this).draggable({
							addClasses:false,
							containment:$('body'),
							appendTo:$('body'),
							zIndex: 999999,
							revert: true,      // will cause the event to go back to its
							revertDuration: 0,  //  original position after the drag
							helper:'clone'
						});
					});
		})
		$recipeContainer.infiniteScroll('loadNextPage');

		initialized = true;
	}

	var setupQuickMenuBuilder = function() {
		var searchAllContainerDiv = document.createElement('div');

		var uiIconInputDiv = document.createElement('div');
		uiIconInputDiv.className = 'ui icon input';

		var searchInput = document.createElement('input');
		searchInput.className = 'prompt';
		searchInput.type = "text";
		searchInput.placeholder = "Search Recipes...";

		var searchIcon = document.createElement('i');
		searchIcon.className = 'search icon';

		var searchResultsDiv = document.createElement('div');
		searchResultsDiv.className = "results";

		uiIconInputDiv.appendChild(searchInput);
		uiIconInputDiv.appendChild(searchIcon);
		searchAllContainerDiv.appendChild(uiIconInputDiv);
		searchAllContainerDiv.appendChild(searchResultsDiv);

		var count = 0;
		document.querySelectorAll('.meal-cell').forEach(function(node) {
			searchAllContainerDiv.className = 'ui category search search-all-container';

			var dow = Math.trunc(count / 4) + 1;

			if(dow == 1) {
				searchAllContainerDiv.className += ' monday';
				searchAllContainerDiv.setAttribute('day_of_week', 'monday');
			} else if(dow == 2) {
				searchAllContainerDiv.className += ' tuesday';
				searchAllContainerDiv.setAttribute('day_of_week', 'tuesday');
			} else if(dow == 3) {
				searchAllContainerDiv.className += ' wednesday';
				searchAllContainerDiv.setAttribute('day_of_week', 'wednesday');
			} else if(dow == 4) {
				searchAllContainerDiv.className += ' thursday';
				searchAllContainerDiv.setAttribute('day_of_week', 'thursday');
			} else if(dow == 5) {
				searchAllContainerDiv.className += ' friday';
				searchAllContainerDiv.setAttribute('day_of_week', 'friday');
			} else if(dow == 6) {
				searchAllContainerDiv.className += ' saturday';
				searchAllContainerDiv.setAttribute('day_of_week', 'saturday');
			} else if(dow == 7) {
				searchAllContainerDiv.className += ' sunday';
				searchAllContainerDiv.setAttribute('day_of_week', 'sunday');
			}

			searchAllContainerDiv.setAttribute('day_of_week_num', dow - 1);

			count++;

			var value = count % 4;

			if(value == '1') {
				searchAllContainerDiv.className += ' breakfast';
				searchAllContainerDiv.setAttribute('meal_type', 'breakfast');
			}
			else if(value == '2') {
				searchAllContainerDiv.className += ' lunch';
				searchAllContainerDiv.setAttribute('meal_type', 'lunch');
			}
			else if(value == '3') {
				searchAllContainerDiv.className += ' dinner';
				searchAllContainerDiv.setAttribute('meal_type', 'dinner');
			}
			else {
				searchAllContainerDiv.className += ' brunch';
				searchAllContainerDiv.setAttribute('meal_type', 'brunch');
			}

			var clonedNode = searchAllContainerDiv.cloneNode(true);
			node.appendChild(clonedNode);
		});
	}

	var populateQuickBuilderGrid = function(menuDishes) {

		var weekMonday = getCurrentDay(0);
		var start = moment(weekMonday);
		var daysOfWeek = [
			'sunday',
			'monday',
			'tuesday',
			'wednesday',
			'thursday',
			'friday',
			'saturday'
		];

		menuDishes.forEach(function(menuDish) {
			var daysPastMonday = moment(menuDish.start).diff(start, 'days');
			currentDay = moment(menuDish.start).day();

			addRecipeToGrid(menuDish, false, menuDish.mealType.toLowerCase(), daysOfWeek[currentDay], daysPastMonday);
		});
	}

	var allRecipes = [],
		initialized = false;
	var loadAllRecipes = function() {
		$.request('onLoadAllRecipes', {
			success: function(data) {
				allRecipes = data;

				if(initialized) {
					$('.ui.search.search-all-container').search('hide results');
					$('.ui.search.search-all-container').search('clear cache');
					$('.ui.search.search-all-container').search('destroy');
				}

				setTimeout(function() {
					$('.ui.search.search-all-container')
					.search({
						type: 'category',
						source: allRecipes,
						maxResults: 50,
						onSelect(result, response) {
							var recipe = result;

							quickAddRecipe(recipe, this);

							return false;
						},
					});
				}, 100);
				initialized = true;
			}
		});
	}

	var addRecipeToGrid = function(recipe, saveEvent, inMealType, inCurrentDay, inDaysPastMonday) {
		var mealType = inMealType;
		var currentDay = inCurrentDay;
		var daysPastMonday = inDaysPastMonday;

		var newRecipe = document.createElement('li');

		newRecipe.className = 'ui-state-default new-recipe ' + mealType;

		var mealCell = document.querySelector('.' + currentDay + '.' + mealType).parentElement;

		function deleteRecipe(event) {
			var mealDishId = event.currentTarget.id.substring(3);

			showLoader();
			$.request('onDeleteEvent', {
				data: {
					bfg_house_id: window.currentHouseId,
					id:mealDishId
				},
				success:function(response) {
					if(response.success) {
						document.querySelector('#id-' + mealDishId).parentElement.remove();
					} else {
						$('.cannot-remove-approved-dish').modal('show');
					}

					hideLoader();
				}
			});
		}

		var closeIcon = document.createElement('i');
		closeIcon.style = 'float:right';
		closeIcon.className = 'close icon delete-recipe';

		var spanRecipeName = document.createElement('span');
		spanRecipeName.innerHTML = recipe.name || recipe.title;

		if(recipe.menuDishId) {
			closeIcon.id = 'id-' + recipe.menuDishId;
		}

		closeIcon.onclick = deleteRecipe;
		newRecipe.appendChild(closeIcon);
		newRecipe.appendChild(spanRecipeName);

		var sortableList;
		if($(mealCell).children('ul.sortable-list').length == 0) {
			sortableListEl = document.createElement('ul');
			sortableListEl.className = 'sortable-list';
			$(mealCell).append(sortableListEl);

			sortableList = $($(mealCell).children('ul.sortable-list')[0]);

			sortableList.sortable();

			sortableList.on("sortupdate", function( event, ui ) {
				var ids = [];

				var list = event.currentTarget;

				var deleteIcons = $($(list)).find('i.delete-recipe');

				deleteIcons.each(function(idx, icon) {
					var idSplit = icon.id.split('-');
					ids.push(parseInt(idSplit[1]));
				})

				showLoader();
				$.request('onSaveEventOrder', {
					data:{
						ids_with_order:ids,
						bfg_house_id: window.currentHouseId
					},
					success:function() {
						hideLoader();
					}
				});
			});
		}
		else {
			sortableList = $($(mealCell).children('ul.sortable-list')[0]);
		}

		sortableList.append(newRecipe);

		var date = getCurrentDay(daysPastMonday);
		if(saveEvent) {
			showLoader();
			$.request('onSaveEvent', {
				data:{
					bfg_house_id: window.currentHouseId,
					menu_dish_id: 0,
					recipe_id: recipe.id,
					start_date: moment(date).format('YYYY-MM-DD'),
					meal_type: mealType
				},
				success:function(response) {
					closeIcon.id = 'id-' + response.id;

					hideLoader();

					if(!recipe.id) {
						loadAllRecipes();
					}
				}
			});
		}
	}

	var quickAddRecipe = function(recipe, container) {

		$('.ui.search.search-all-container')
		.search('set value', '')
		.search('hide results');

		addRecipeToGrid(recipe, true, $(container).attr('meal_type'), $(container).attr('day_of_week'), $(container).attr('day_of_week_num'));
	}


	function getCurrentDay(daysPastMonday) {
		var startDateStr = calendar.getView().start.toISOString(),
			endDateStr = moment(calendar.getView().end.toDate()).format('YYYY-MM-DD');

		var date = moment(startDateStr).add(daysPastMonday, 'days').format('YYYY-MM-DD');

		return date;
	}

	// Kick off everything from here.
	$.request('onLoadStaticData', {
		success:function(response) {
			var categories = response['categories'],
			categoryOptions = [];

			userHouseIds = response['user_house_ids'];

			if(userHouseIds && userHouseIds.map) {
				userHouseIds = userHouseIds.map(function(val) {
					return parseInt(val);
				});
			}

			houses = response['houses'];
			categories.forEach(function(category) {
				categoryOptions.push({
					value:category['id'],
					name:category['name'],
					text:category['name']
				});
			});

			$('.category-dropdown').dropdown({
				placeholder:'Filter Categories',
				values:categoryOptions,
				onRemove:function() {
					setTimeout(function() {
						resetInfiniteScroll();
					}, 10);
				},
				onHide:function() {
					resetInfiniteScroll();
				}
			});

			$('.search-container input').on('change', function() {
				resetInfiniteScroll();
			});

			setupQuickMenuBuilder();

			loadAllRecipes();

			var daysOfWeek = [
				'monday',
				'tuesday',
				'wednesday',
				'thursday',
				'friday',
				'saturday',
				'sunday'
			];

			var mealTypes = [
				'breakfast',
				'brunch',
				'lunch',
				'dinner'
			];

			function prepareMealCell(mealCell, classNames) {
				var dow = '',
				mealType = '',
				daysPastMonday = 0;

				classNames.forEach(function(name){
					if(daysOfWeek.includes(name)) {
						daysPastMonday = daysOfWeek.indexOf(name);
						dow = name;
					}

					if(mealTypes.includes(name)) {
						mealType = name;
					}
				});

				window.currentMealCell = mealCell;
				window.currentDay = dow;
				window.daysPastMonday = daysPastMonday;
				window.mealType = mealType;
			}

			$('.ui.search.search-all-container .results').on('click', function(event) {
				var mealCell = event.currentTarget.parentElement.parentElement;
				var classNames = event.currentTarget.parentElement.className.split(' ');

				prepareMealCell(mealCell, classNames);
			});

			$('.ui.search.search-all-container input.prompt').on('keyup', function (e) {
				if (e.keyCode == 13 && e.currentTarget.value) {

					var myRecipes = allRecipes,
						hasRecipe = false,
						value = e.currentTarget.value,
						event = e,
						directMatched,
						results = [];

					myRecipes.forEach(function(a) {
						if(a.name.toLowerCase() == value.toLowerCase()) {
							hasRecipe = true;
							results.push(a);
						}
					});

					if(!hasRecipe) {
						var searchContainer = $(this).parent().parent()[0];

						var mealCell = event.currentTarget.parentElement.parentElement.parentElement;
						var classNames = event.currentTarget.parentElement.parentElement.className.split(' ');
						prepareMealCell(mealCell, classNames);

						$('.choose-recipe-category-modal')
						.modal({
							
						}).modal('show');

						$('.recipe-category-dropdown').dropdown({
							placeholder:'Choose recipe category',
							selectOnKeydown: false,
							values:categoryOptions,
							onChange:function(value, text) {
								var me = this;
								if(value) {
									$('.choose-recipe-category-modal').modal('hide');
									$('.quick-add-modal').modal('show');
									$.request('onSaveQuickRecipe', {
										data:{
											bfg_house_id:currentHouseId,
											bfg_recipe_category_id: value,
											name: e.currentTarget.value,
										},
										success:function(response) {
											var recipe = response;

											quickAddRecipe(recipe, searchContainer);

											loadAllRecipes();

											showLoader();
										}
									});
								}
							},
							onHide:function() {
								$('.quick-add-modal').modal('show');
							}
						});
					}
				}
			});

			if(!currentHouseId) {
				currentHouseId = houses[0]['id'];
				window.currentHouseId = houses[0]['id'];
			}

			var houseName = 'N/A';
			houses.forEach(function(house) {
				if(house.id == currentHouseId) {
					houseName = house.name;
					return false;
				}
			});

			$(".fc-changeHouse-button").html('House: ' + houseName);


			hideLoader();

			calendar.removeEvents();
			calendar.refetchEvents();

			loadHouseSettings();

			resetInfiniteScroll();
		}
	});
});