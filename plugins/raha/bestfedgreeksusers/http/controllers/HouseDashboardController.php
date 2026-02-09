<?php

namespace RAHA\BestFedGreeksUsers\Http\Controllers;

use Illuminate\Http\Response;
use RAHA\JWTAuth\Classes\AuthBackendAdapter;
use RAHA\BestFedGreeksUsers\Models\House;
use RAHA\BestFedGreeksUsers\Models\HouseLocation;
use RAHA\BestFedGreeksUsers\Models\KeyValue;
use RAHA\BFGMM\Models\MenuDish;
use RAHA\BFGMM\Models\Configurations;
use RAHA\BestFedGreeksUsers\Models\MealPlan;
use RAHA\BestFedGreeksUsers\Models\MealLike;
use RAHA\BestFedGreeksUsers\Models\MealPlanRepeat;
use RAHA\BestFedGreeksUsers\Models\PushNotification;

class HouseDashboardController extends BackendController {
	public function loadAnnouncements() {
		$user = $this->getUser();
		$announcements = '';

		$config = Configurations::where('key', 'chef_announcements')->first();
        $announcements = $config ? $config['value'] : '';

		return response()->json([
			'success'=>true,
			'announcements'=>$announcements
		]);
	}

	public function loadHouses() {
		$houses = $this->getHouses();

		foreach($houses as $house) {
			$house->enabled_app_functions = [
				'meal_ratings'=>!boolval($house->disableMealRatings()),
                'chef_ratings'=>!boolval($house->disableChefRatings()),
                'requests_comments'=>!boolval($house->disableRequestsComments()),
                'meal_likes'=>!boolval($house->disableMealLikes()),
                'chat'=>!boolval($house->disableChat()),
                'chat_interactions'=>!boolval($house->disableChatInteractions()),
			];
			unset($house->options); // Unneeded for client side it should never look at the options directly
		}

		return response()->json([
			'success'=>true,
			'houses'=>$houses,
			'house_locations'=>$this->getHouseLocations()
		]);
	}

	public function load() {
		$user = $this->getUser();
		$request = request();
		$bfg_house_id = $request->get('bfg_house_id');

		if(!$this->userApartOfHouse($bfg_house_id)) {
			return response()->json(
                ['error' => 'not_apart_of_house'],
                Response::HTTP_UNAUTHORIZED
            );
		}

		$house = House::find($bfg_house_id);
		$house_user_ids = $this->getHouseUsers($house)->pluck('id');
		$today = date('Y-m-d');
		$date_formatted = date('Y-m-d 00:00:00', strtotime($today));
		$day_of_week = strtolower(date('l', strtotime($today)));
		$meal_service_today = $house->hasMealServiceOnDate($today);

		$menu_day_details = [];
		if($meal_service_today) {
			$meal_types = $house->getMealTypesOfferedOnDayOfWeek($day_of_week);

			$menu_dishes = MenuDish::select(['id'])
	        ->selectRaw('
	            name,
	            date_time,
	            CASE
	                WHEN meal_type = "Breakfast" THEN 0
	                WHEN meal_type = "Lunch" THEN 1
	                WHEN meal_type = "Dinner" THEN 2
	                WHEN meal_type = "Brunch" THEN 3
	            END as meal_type_order,
	            meal_type
	        ')
	        ->where('approved', 1)
	        ->where('bfg_house_id', $house->id)
	        ->where('date_time', $date_formatted)
	        ->orderBy('date_time')
	        ->orderBy('meal_type_order')
	        ->orderBy('order')
	        ->orderBy('id')
	        ->get();

	        $menu_dishes_grouped = $menu_dishes->groupBy('meal_type');
	        $meal_likes_enabled = !$house->disableMealLikes();
			foreach($meal_types as $meal_type) {
				$check_in_enabled = $house->hasSignupForMealType($day_of_week, $meal_type);
				$late_plate_enabled = $house->hasLatePlateForMealType($day_of_week, $meal_type);
				$signups_finalized = false;
				$late_plate_finalized = false;
				$check_in_count = 0;
				$late_plate_count = 0;
				$number_of_likes = 0;

				if($meal_likes_enabled) {
					$number_of_likes = MealLike::where('meal_date', $today)
					->where('meal_type', $meal_type)
					->where('bfg_house_id', $house->id)
					->count();
				}

				if($check_in_enabled) {
					$signups_finalized = !!$house->getPastCutoffMessage($date_formatted, $meal_type, false);

					$check_in_count += MealPlan::whereIn('user_id', $house_user_ids)
					->where('date', $date_formatted)
					->where('type', $meal_type)
					->whereIn('repeat', $signups_finalized ? [1,0] : [0])
					->count();

					if(!$signups_finalized) {
						$check_in_count += MealPlanRepeat::whereIn('user_id', $house_user_ids)
						->where('time_type', $day_of_week)
						->where('type', $meal_type)
						->count();
					}
				}

				if($late_plate_enabled) {
					$late_plate_finalized = !!$house->getPastCutoffMessage($date_formatted, $meal_type, true);

					$late_plate_count += MealPlan::whereIn('user_id', $house_user_ids)
					->where('date', $date_formatted)
					->where('type', 'Late Plate ' . $meal_type)
					->whereIn('repeat', $late_plate_finalized ? [1,0] : [0])
					->count();

					if(!$late_plate_finalized) {
						$late_plate_count += MealPlanRepeat::whereIn('user_id', $house_user_ids)
						->where('time_type', $day_of_week)
						->where('type', 'Late Plate ' . $meal_type)
						->count();
					}
				}

				$menu_day_details[] = [
					'meal'=>$meal_type,
					'has_signup'=>$check_in_enabled,
					'total_signup'=>$check_in_count,
					'signup_finalized'=>$signups_finalized,
					'has_late_plate'=>$late_plate_enabled,
					'total_late_plate'=>$late_plate_count,
					'late_plate_finalized'=>$late_plate_finalized,
					'number_of_likes'=>$number_of_likes,
					'dish'=>$menu_dishes_grouped->has($meal_type) ? 
						implode(', ', $menu_dishes_grouped->get($meal_type)->pluck('name')->toArray()) : 
						'No dishes for this meal'
				];
			}
		}

		return response()->json([
			'success'=>true,
			'day'=>date('l'),
			'date'=>date('Y-m-d'),
			'house'=>$house,
			'has_meal_service_today'=>$meal_service_today,
			'menu_day_details'=>$menu_day_details
		]);
	}

	public function loadRoster() {
		$user = $this->getUser();
		$request = request();
		$bfg_house_id = $request->get('bfg_house_id');

		if(!$this->userApartOfHouse($bfg_house_id)) {
			return response()->json(
                ['error' => 'not_apart_of_house'],
                Response::HTTP_UNAUTHORIZED
            );
		}

		$request = request();
		$data = $request->all();

		$house = House::find($bfg_house_id);

		$signup_slot_details = [];
		$meal_type = '';
		$finalized = false;
		$users = collect([]);
		if(array_key_exists('meal_type', $data) && $data['meal_type']) {
			$house_user_ids = $this->getHouseUsers($house)->pluck('id');

			// Assume both of these exist
			$date = $data['date'];
			$date_formatted = date('Y-m-d 00:00:00', strtotime($date));
			$day_of_week = strtolower(date('l', strtotime($date)));
			$meal_type = ucwords(str_replace('-', ' ', $data['meal_type']));
			$signed_up_users = [];
			$is_late_plate = strpos($meal_type, 'Late Plate') !== false;
			$meal_type_without_late_plate = trim(str_replace('Late Plate', '', $meal_type));

			$has_time_slots = $house->hasTimeSlotsEnabledForDate($date, $meal_type);

			$finalized = !!$house->getPastCutoffMessage($date_formatted, $meal_type_without_late_plate, $is_late_plate);

			$signed_up_users = MealPlan::whereIn('user_id', $house_user_ids)
				->where('date', $date_formatted)
				->where('type', $meal_type)
				->whereIn('repeat', $finalized ? [0,1] : [0])
			->get();

			$signed_up_users_w_repeat = MealPlanRepeat::whereIn('user_id', $house_user_ids)
			->where('time_type', $day_of_week)
			->where('type', $meal_type)
			->get();

			$signed_up_user_ids = array_merge(
				$signed_up_users->pluck('user_id')->toArray(),
				$finalized ? [] : $signed_up_users_w_repeat->pluck('user_id')->toArray()
			);

			if($has_time_slots) {
				$signed_up_users_grouped = $signed_up_users->groupBy('user_id');
				$signed_up_users_w_repeat_grouped = $signed_up_users_w_repeat->groupBy('user_id');

				$users_wo_time_slot = $house->user()
					->whereIn('id', $signed_up_user_ids)
					->where('is_activated', 1)
				->orderBy('name')
				->get();

				foreach($users_wo_time_slot as $the_user) {
					if($signed_up_users_grouped->has($the_user->id)) {
						$the_user->time_slot_signup = $signed_up_users_grouped->get($the_user->id)[0]->time_slot;
						$the_user->time_slot_signup_display = date('g:i A', strtotime($signed_up_users_grouped->get($the_user->id)[0]->time_slot));

						if(!array_key_exists($the_user->time_slot_signup, $signup_slot_details)) {
							$signup_slot_details[$the_user->time_slot_signup] = [
								'signup_amount'=>0,
								'notification_sent'=>!!KeyValue::where(
									'key',
									strtolower('house.' . $bfg_house_id . '.' . $data['meal_type'] . '.' . $the_user->time_slot_signup . '.signup-pickup-notification-sent')
								)->first()
							];
						}

						$signup_slot_details[$the_user->time_slot_signup]['signup_amount']++;
					}
					elseif($signed_up_users_w_repeat_grouped->has($the_user->id)) {
						$the_user->time_slot_signup = $signed_up_users_w_repeat_grouped->get($the_user->id)[0]->time_slot;
						$the_user->time_slot_signup_display = date('g:i A', strtotime($signed_up_users_w_repeat_grouped->get($the_user->id)[0]->time_slot));

						if(!array_key_exists($the_user->time_slot_signup, $signup_slot_details)) {
							$signup_slot_details[$the_user->time_slot_signup] = [
								'signup_amount'=>0,
								'notification_sent'=>!!KeyValue::where(
									'key',
									strtolower('house.' . $bfg_house_id . '.' . $data['meal_type'] . '.' . $the_user->time_slot_signup . '.signup-pickup-notification-sent')
								)->first()
							];
						}

						$signup_slot_details[$the_user->time_slot_signup]['signup_amount']++;
					}
					else {
						$the_user->time_slot_signup = '';
						$the_user->time_slot_signup_display = '';
					}
				}

				$users_wo_time_slot = $users_wo_time_slot->sort(function($usera, $userb) {
					$diff = strtotime($usera->time_slot_signup) - strtotime($userb->time_slot_signup);

					if($diff < 0) {
						return -1;
					}
					elseif($diff > 0) {
						return 1;
					}
					else {
						return 0;
					}
				});

				$users = $users_wo_time_slot->values();
			}
			else {
				$users = $house->user()
					->whereIn('id', $signed_up_user_ids)
					->where('is_activated', 1)
				->orderBy('name')
				->get();
			}
		}
		else {
			$users = $this->getHouseUsers($house);
		}

		return response()->json([
			'success'=>true,
			'users'=>$users,
			'signup_slot_details'=>$signup_slot_details,
			'meal_type'=>$meal_type,
			'finalized'=>$finalized,
			'houseName'=>$house->name
		]);
	}

	public function sendTimeSlotSignupPickupNotification() {
		$user = $this->getUser();
		$request = request();
		$bfg_house_id = $request->get('bfg_house_id');

		if(!$this->userApartOfHouse($bfg_house_id)) {
			return response()->json(
                ['error' => 'not_apart_of_house'],
                Response::HTTP_UNAUTHORIZED
            );
		}

		$data = $request->all();

		$date = date('Y-m-d 00:00:00', strtotime($data['date']));
		$meal_type = ucfirst($data['meal_type']);
		$time_slot = $data['time_slot'];

		$house = House::find($bfg_house_id);

		$house_user_ids = $this->getHouseUsers($house)->pluck('id');

        $signed_up_users = MealPlan::whereIn('user_id', $house_user_ids)
            ->where('date', $date)
            ->where('type', $meal_type)
            ->where('time_slot', $time_slot)
        ->get();

        $signed_up_user_ids = $signed_up_users->pluck('user_id')->toArray();
        if($signed_up_user_ids) {
        	PushNotification::sendPickupNotificationToStudent($bfg_house_id, $user->id, $meal_type, $time_slot, $signed_up_user_ids);
        }

		return response()->json([
			'success'=>true
		]);
	}

	public function loadDayMeal() {
		$user = $this->getUser();
		$request = request();
		$bfg_house_id = $request->get('bfg_house_id');

		if(!$this->userApartOfHouse($bfg_house_id)) {
			return response()->json(
                ['error' => 'not_apart_of_house'],
                Response::HTTP_UNAUTHORIZED
            );
		}

		$data = $request->all();

		$date = date('Y-m-d', strtotime($data['date']));
		$meal_type = ucfirst($data['meal_type']);
		$load_additional_info = array_key_exists('load_additional_info', $data) && $data['load_additional_info'];

		$house = House::find($bfg_house_id);
		$house_user_ids = $this->getHouseUsers($house)->pluck('id');

		$has_meal_service = $house->hasMealServiceOnDate($date);

		$menu_day_details = [];
		if($has_meal_service) {
			$day_of_week = strtolower(date('l', strtotime($date)));
			$meal_types = $house->getMealTypesOfferedOnDayOfWeek($day_of_week);

			$meal_likes_enabled = !$house->disableMealLikes();
			$likes_by_meal_type = null;

			if($meal_likes_enabled) {
				$likes_by_meal_type = MealLike::where('meal_date', $date)
						->where('bfg_house_id', $house->id)
						->get()
						->groupBy('meal_type');
			}

			$menu_dishes = MenuDish::select(['id'])
	        ->selectRaw('
	            name,
	            date_time,
	            CASE
	                WHEN meal_type = "Breakfast" THEN 0
	                WHEN meal_type = "Lunch" THEN 1
	                WHEN meal_type = "Dinner" THEN 2
	                WHEN meal_type = "Brunch" THEN 3
	            END as meal_type_order,
	            meal_type
	        ')
	        ->where('approved', 1)
	        ->where('bfg_house_id', $house->id)
	        ->where('date_time', date('Y-m-d 00:00:00', strtotime($date)))
	        ->where('meal_type', $meal_type)
	        ->orderBy('date_time')
	        ->orderBy('meal_type_order')
	        ->orderBy('order')
	        ->orderBy('id')
	        ->get();

	        $menu_dishes_grouped = $menu_dishes->groupBy('meal_type');
	        $meal_type_enabled = in_array($meal_type, $meal_types);
	        if($meal_type_enabled) {
				$menu_day_details[] = [
					'meal'=>$meal_type,
					'has_signup'=>false,
					'total_signup'=>0,
					'signup_finalized'=>false,
					'has_late_plate'=>false,
					'total_late_plate'=>0,
					'late_plate_finalized'=>false,
					'number_of_likes'=>$likes_by_meal_type && $likes_by_meal_type->has($meal_type) ? $likes_by_meal_type->get($meal_type)->count() : 0,
					'dish'=>$menu_dishes_grouped->has($meal_type) ? 
						implode(', ', $menu_dishes_grouped->get($meal_type)->pluck('name')->toArray()) : 
						'No dishes for this meal'
				];
			}

			if($meal_type_enabled) {
				$date_formatted = date('Y-m-d 00:00:00', strtotime($date));
				$check_in_enabled = $house->hasSignupForMealType($day_of_week, $meal_type);
				$check_in_count = 0;

				$late_plate_enabled = $house->hasLatePlateForMealType($day_of_week, $meal_type);
				$late_plate_count = 0;

				$late_plate_finalized = false;
				if($late_plate_enabled) {
					$late_plate_finalized = $menu_day_details[0]['late_plate_finalized'] = !!$house->getPastCutoffMessage($date_formatted, $meal_type, true);
				}

				$check_in_finalized = false;
				if($check_in_enabled) {
					$check_in_finalized = $menu_day_details[0]['signup_finalized'] = !!$house->getPastCutoffMessage($date_formatted, $meal_type, false);
				}

				if($check_in_enabled) {
					$check_in_count += MealPlan::whereIn('user_id', $house_user_ids)
					->where('date', $date_formatted)
					->where('type', $meal_type)
					->whereIn('repeat', $check_in_finalized ? [1,0] : [0])
					->count();

					if(!$check_in_finalized) {
						$check_in_count += MealPlanRepeat::whereIn('user_id', $house_user_ids)
						->where('time_type', $day_of_week)
						->where('type', $meal_type)
						->count();
					}
				}

				if($late_plate_enabled) {
					$late_plate_count += MealPlan::whereIn('user_id', $house_user_ids)
					->where('date', $date_formatted)
					->where('type', 'Late Plate ' . $meal_type)
					->whereIn('repeat', $late_plate_finalized ? [1,0] : [0])
					->count();

					if(!$late_plate_finalized) {
						$late_plate_count += MealPlanRepeat::whereIn('user_id', $house_user_ids)
						->where('time_type', $day_of_week)
						->where('type', 'Late Plate ' . $meal_type)
						->count();
					}
				}

				$menu_day_details[0]['has_signup'] = $check_in_enabled;
				$menu_day_details[0]['has_late_plate'] = $late_plate_enabled;
				$menu_day_details[0]['total_signup'] = $check_in_count;
				$menu_day_details[0]['total_late_plate'] = $late_plate_count;
			}
		}

		return response()->json([
			'success'=>true,
			'has_meal_service'=>$has_meal_service,
			'menu_day_details'=>$menu_day_details
		]);
	}

	public function loadWeeklyMenu() {
		$user = $this->getUser();
		$request = request();
		$bfg_house_id = $request->get('bfg_house_id');

		if(!$this->userApartOfHouse($bfg_house_id)) {
			return response()->json(
                ['error' => 'not_apart_of_house'],
                Response::HTTP_UNAUTHORIZED
            );
		}

		$data = $request->all();
		$house = House::find($bfg_house_id);
		$house_user_ids = $this->getHouseUsers($house)->pluck('id')->toArray();

		$start_date = date('Y-m-d', strtotime($data['start_date']));
		$end_date = date('Y-m-d', strtotime($data['end_date']));
		$dates_to_load_for = [];

		$dates_formatted = [];
		$max_loop = 7;
		$current_loop = 0;
		$current_date_time = strtotime($start_date);
		while($current_loop < $max_loop) {
			$dates_formatted[] = date('Y-m-d 00:00:00', $current_date_time);
			$dates_to_load_for[] = date('Y-m-d', $current_date_time);
			$current_date_time = strtotime('+1 day', $current_date_time);
			$current_loop++;

		}
		$meal_likes_enabled = !$house->disableMealLikes();
		$likes_by_meal_type = null;

		if($meal_likes_enabled) {
			$likes_by_meal_type = MealLike::whereIn('meal_date', $dates_to_load_for)
					->where('bfg_house_id', $house->id)
					->get()
					->groupBy('meal_type');
		}

		$all_meal_plans_by_meal_type = MealPlan::whereIn('user_id', $house_user_ids)
		->whereIn('date', $dates_formatted)
		->get()
		->groupBy('type');
		$all_meal_plan_repeats_by_meal_type = MealPlanRepeat::whereIn('user_id', $house_user_ids)
		->get()
		->groupBy('type');

		$menu_dishes = MenuDish::select(['id'])
        ->selectRaw('
            name,
            DATE_FORMAT(date_time, "%Y-%m-%d") as date,
            CASE
                WHEN meal_type = "Breakfast" THEN 0
                WHEN meal_type = "Lunch" THEN 1
                WHEN meal_type = "Dinner" THEN 2
                WHEN meal_type = "Brunch" THEN 3
            END as meal_type_order,
            meal_type
        ')
        ->where('approved', 1)
        ->where('bfg_house_id', $house->id)
        ->whereBetween(
        	'date_time',
        	[date('Y-m-d 00:00:00', strtotime($start_date)), date('Y-m-d 23:59:59', strtotime($end_date))]
        )
        ->orderBy('date_time')
        ->orderBy('meal_type_order')
        ->orderBy('order')
        ->orderBy('id')
        ->get();

        $menu_dishes_grouped = $menu_dishes->groupBy('date');

        $menu_day_details = [];
        foreach($dates_to_load_for as $date_to_load) {
        	$has_dishes_for_date = $menu_dishes_grouped->has($date_to_load);
        	$menu_dishes_by_meal_type = $has_dishes_for_date ? $menu_dishes_grouped[$date_to_load]->groupBy('meal_type') : [];

        	$day = strtolower(date('l', strtotime($date_to_load)));

        	$date_formatted = date('Y-m-d H:i:s', strtotime($date_to_load));
        	$menu_day_details[$day] = [
        		'has_meal_service'=>$house->hasMealServiceOnDate($date_to_load),
        		'meal_type_details'=>[]
        	];
        	$meal_types = $house->getMealTypesOfferedOnDayOfWeek($day);
        	foreach($meal_types as $meal_type) {
				if(in_array($meal_type, $meal_types)) {
					$check_in_enabled = $house->hasSignupForMealType($day, $meal_type);
					$late_plate_enabled = $house->hasLatePlateForMealType($day, $meal_type);
					$signups_finalized = !!$house->getPastCutoffMessage($date_formatted, $meal_type, false);
					$late_plate_finalized = !!$house->getPastCutoffMessage($date_formatted, $meal_type, true);
					$check_in_count = 0;
					$late_plate_count = 0;
					$number_of_likes = 0;

					if($likes_by_meal_type && $likes_by_meal_type->has($meal_type)) {
						$likes = $likes_by_meal_type->get($meal_type);
						$likes_grouped_by_meal_date = $likes->groupBy('meal_date');
						$number_of_likes = $likes_grouped_by_meal_date->has($date_to_load) ? $likes_grouped_by_meal_date->get($date_to_load)->count() : 0;
					}

					if($all_meal_plans_by_meal_type->has($meal_type)) {
						$plans = $all_meal_plans_by_meal_type->get($meal_type);
						$plans_by_date = $plans->groupBy('date');

						if($plans_by_date->has($date_formatted)) {
							if($signups_finalized) {
								$check_in_count += $plans_by_date->get($date_formatted)->count();	
							}
							else {
								$check_in_count += $plans_by_date->get($date_formatted)->filter(
									function($value, $key) {
										return !$value['repeat'];
									}
								)
								->count();
							}
						}
					}

					if($all_meal_plan_repeats_by_meal_type->has($meal_type) && !$signups_finalized) {
						$repeats = $all_meal_plan_repeats_by_meal_type->get($meal_type);
						$repeats_by_date = $repeats->groupBy('time_type');

						if($repeats_by_date->has($day)) {
							$check_in_count += $repeats_by_date->get($day)->count();
						}
					}

					if($all_meal_plans_by_meal_type->has('Late Plate ' . $meal_type)) {
						$plans = $all_meal_plans_by_meal_type->get('Late Plate ' . $meal_type);
						$plans_by_date = $plans->groupBy('date');

						if($plans_by_date->has($date_formatted)) {
							if($late_plate_finalized) {
								$late_plate_count += $plans_by_date->get($date_formatted)->filter(
									function($value, $key) {
										return !$value['repeat'];
									}
								)->count();
							}
							else {
								$late_plate_count += $plans_by_date->get($date_formatted)->count();
							}
						}
					}

					if($all_meal_plan_repeats_by_meal_type->has('Late Plate ' . $meal_type) && !$late_plate_finalized) {
						$repeats = $all_meal_plan_repeats_by_meal_type->get('Late Plate ' . $meal_type);
						$repeats_by_date = $repeats->groupBy('time_type');

						if($repeats_by_date->has($day)) {
							$late_plate_count += $repeats_by_date->get($day)->count();
						}
					}

					$menu_day_details[$day]['meal_type_details'][] = [
						'meal'=>$meal_type,
						'has_signup'=>$check_in_enabled,
						'total_signup'=>$check_in_count,
						'signup_finalized'=>$signups_finalized,
						'has_late_plate'=>$late_plate_enabled,
						'total_late_plate'=>$late_plate_count,
						'late_plate_finalized'=>$late_plate_finalized,
						'number_of_likes' => $number_of_likes,
						'dish'=>$has_dishes_for_date && $menu_dishes_by_meal_type->has($meal_type) ? 
							implode(', ', $menu_dishes_by_meal_type->get($meal_type)->pluck('name')->toArray()) : 
							'No dishes for this meal'
					];
				}
        	}
        }

		return response()->json([
			'success'=>true,
			'house'=> $house->name,
			'menu_details_by_day'=>$menu_day_details
		]);
	}
}