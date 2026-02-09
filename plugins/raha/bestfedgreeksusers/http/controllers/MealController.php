<?php

namespace RAHA\BestFedGreeksUsers\Http\Controllers;

use Illuminate\Routing\Controller;
use RAHA\JWTAuth\Classes\AuthAdapter;
use RAHA\BestFedGreeksUsers\Models\House;
use RAHA\BestFedGreeksUsers\Models\MealRatings;
use RAHA\BFGMM\Models\MenuDish;
use RAHA\BestFedGreeksUsers\Models\MealPlan;
use RAHA\BestFedGreeksUsers\Models\MealPlanRepeat;
use RAHA\BestFedGreeksUsers\Models\MealLike;

class MealController extends Controller {
	public function loadMealPlanAvailability() {
		$auth = new AuthAdapter();
		$user = $auth->user();
		$house = $user->house;

		return [
			'meal_plan_availability_config'=>$house->getMealPlanServiceAvailability(true),
			'enable_meal_repeats'=>$house->enable_meal_repeats
		];
	}

	public function loadMealPlanTimeSlots() {
		$auth = new AuthAdapter();
		$user = $auth->user();

		$request = request();
		$data = $request->all();

		if(array_get($data, 'date') && array_get($data, 'meal_type')) {
			return [
				'success'=>true,
				'time_slots'=>$user->house->getTimeSlotSignupsForDate(array_get($data, 'date'), array_get($data, 'meal_type'))
			];
		}
		else {
			return [
				'success'=>false,
				'time_slots'=>[],
			];
		}
	}

	public function loadDayMeal() {
		$auth = new AuthAdapter();
		$user = $auth->user();
		$request = request();
		$data = $request->all();

		if(!array_key_exists('meal_type', $data) || !$data['meal_type']) {
			return response()->json([
				'success'=>false,
				'message'=>'We could not load the meal for the day. Please try another day'
			]);
		}

		$date = date('Y-m-d', strtotime($data['date']));
		$meal_type = ucfirst($data['meal_type']);
		$load_additional_info = array_key_exists('load_additional_info', $data) && $data['load_additional_info'];

		$house = $user->house;

		$has_time_slots = $house->hasTimeSlotsEnabledForDate($date, $meal_type);
		$time_slot_signups = $house->getTimeSlotSignupsForDate($date, $meal_type);
		$time_slot_signup = '';

		$has_meal_service = $house->hasMealServiceOnDate($date);
		$has_rated = false;
		$can_request_late_plate = false;
		$can_check_in = false;
		$can_cancel_late_plate = false;
		$can_cancel_check_in = false;
		$late_plate_cutoff_message = false;
		$check_in_cutoff_message = false;
		$has_check_in_repeat = false;
		$has_late_plate_repeat = false;
		$has_repeat = false;

		$menu_day_details = [];
		if($has_meal_service) {
			$day_of_week = strtolower(date('l', strtotime($date)));
			$meal_types = $house->getMealTypesOfferedOnDayOfWeek($day_of_week);

			$meal_plans_today = [];
			$meal_plan_repeats_today = [];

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
				$has_liked = !!MealLike::where('user_id', $user->id)
				->where('meal_date', $date)
				->where('meal_type', $meal_type)
				->first();

				$menu_day_details[] = [
					'meal'=>$meal_type,
					'late_plate'=>false,
					'checked_in'=>false,
					'liked'=> $has_liked,
					'dish'=>$menu_dishes_grouped->has($meal_type) ? 
						implode(', ', $menu_dishes_grouped->get($meal_type)->pluck('name')->toArray()) : 
						'No dishes for this meal'
				];
			}

			if($load_additional_info && $meal_type_enabled) {
				$has_rated = !!MealRatings::where('user_id', $user->id)
				->where('meal_date', $date)
				->where('meal_type', $meal_type)
				->first();

				$date_formatted = date('Y-m-d 00:00:00', strtotime($date));
				$check_in_enabled = $house->hasSignupForMealType($day_of_week, $meal_type);
				$late_plate_enabled = $house->hasLatePlateForMealType($day_of_week, $meal_type);
				$has_check_in = false;
				$has_late_plate = false;

				if($check_in_enabled) {
					$check_in = MealPlan::where('user_id', $user->id)
					->where('date', $date_formatted)
					->where('type', $meal_type)
					->first();
					$has_check_in = !!$check_in;
			
					$check_in_repeat = MealPlanRepeat::where('user_id', $user->id)
					->where('time_type', $day_of_week)
					->where('type', $meal_type)
					->first();
					$has_check_in_repeat = !!$check_in_repeat;

					if($has_check_in) {
						$time_slot_signup = $check_in->time_slot;
					}
					elseif($has_check_in_repeat) {
						$time_slot_signup = $check_in_repeat->time_slot;
					}

					$has_check_in = $has_check_in || $has_check_in_repeat;
				}

				if($late_plate_enabled) {
					$has_late_plate = !!MealPlan::where('user_id', $user->id)
					->where('date', $date_formatted)
					->where('type', 'Late Plate ' . $meal_type)
					->first();

					$has_late_plate_repeat = !!MealPlanRepeat::where('user_id', $user->id)
					->where('time_type', $day_of_week)
					->where('type', 'Late Plate ' . $meal_type)
					->first();
					$has_late_plate = $has_late_plate || $has_late_plate_repeat;
				}

				$has_repeat = $has_check_in_repeat || $has_late_plate_repeat;

				if($has_check_in) {
					$menu_day_details[0]['checked_in'] = true;
				}

				if($has_late_plate) {
					$menu_day_details[0]['late_plate'] = true;
				}

				if($has_repeat) {
					$menu_day_details[0]['repeated'] = true;
				}

				$can_check_in = $check_in_enabled && !$has_check_in && !$has_late_plate;
				$can_cancel_check_in = $check_in_enabled && $has_check_in;
				$can_request_late_plate = $late_plate_enabled && !$has_late_plate;
				$can_cancel_late_plate = $late_plate_enabled && $has_late_plate;

				if($late_plate_enabled) {
					$late_plate_cutoff_message = $house->getPastCutoffMessage($date_formatted, $meal_type, true);
				}

				if($check_in_enabled) {
					$check_in_cutoff_message = $house->getPastCutoffMessage($date_formatted, $meal_type, false);
				}
			}
		}

		return response()->json([
			'success'=>true,
			'has_meal_service'=>$has_meal_service,
			'has_rated'=>$has_rated,
			'menu_day_details'=>$menu_day_details,
			'can_request_late_plate'=>$can_request_late_plate,
			'can_check_in'=>$can_check_in,
			'can_cancel_late_plate'=>$can_cancel_late_plate,
			'can_cancel_check_in'=>$can_cancel_check_in,
			'late_plate_cutoff_message'=>$late_plate_cutoff_message,
			'check_in_cutoff_message'=>$check_in_cutoff_message,
			'has_time_slots'=>$has_time_slots,
			'time_slot_signups'=>$time_slot_signups,
			'time_slot_signup'=>$time_slot_signup ? $time_slot_signup : ''
		]);
	}

	public function loadWeeklyMenu() {
		$auth = new AuthAdapter();
		$user = $auth->user();
		$request = request();
		$data = $request->all();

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

		$likes_by_meal_type = MealLike::where('user_id', $user->id)
			->whereIn('meal_date', $dates_to_load_for)
			->get()
			->groupBy('meal_type');

		$all_meal_plans_by_meal_type = MealPlan::where('user_id', $user->id)
		->whereIn('date', $dates_formatted)
		->get()
		->groupBy('type');
		$all_meal_plan_repeats_by_meal_type = MealPlanRepeat::where('user_id', $user->id)
		->get()
		->groupBy('type');

		$house = $user->house;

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
					$checked_in = false;
					$late_plate = false;
					$has_repeat = false;
					$liked = false;
					$time_slot_signup = '';

					if($likes_by_meal_type->has($meal_type)) {
						$my_likes = $likes_by_meal_type->get($meal_type);
						$liked = $my_likes->groupBy('meal_date')->has($date_to_load);
					}

					if($all_meal_plans_by_meal_type->has($meal_type)) {
						$plans = $all_meal_plans_by_meal_type->get($meal_type);
						$checked_in = $plans->groupBy('date')->has($date_formatted);

						if($checked_in) {
							$check_in = $plans->groupBy('date')->get($date_formatted)->first();
							$time_slot_signup = $check_in->time_slot;
						}
					}

					if($all_meal_plan_repeats_by_meal_type->has($meal_type)) {
						$repeats = $all_meal_plan_repeats_by_meal_type->get($meal_type);
						$has_repeat = $repeats->groupBy('time_type')->has($day);
						$checked_in = $checked_in || $has_repeat;

						if($has_repeat) {
							$repeat_check_in = $repeats->groupBy('time_type')->get($day)->first();
							$time_slot_signup = $repeat_check_in->time_slot;
						}
					}

					$time_slot_signup = $time_slot_signup ? date('g:i A', strtotime($time_slot_signup)) : '';

					if($all_meal_plans_by_meal_type->has('Late Plate ' . $meal_type)) {
						$plans = $all_meal_plans_by_meal_type->get('Late Plate ' . $meal_type);
						$late_plate = $plans->groupBy('date')->has($date_formatted);
					}

					if($all_meal_plan_repeats_by_meal_type->has('Late Plate ' . $meal_type)) {
						$repeats = $all_meal_plan_repeats_by_meal_type->get('Late Plate ' . $meal_type);
						$has_repeat = $repeats->groupBy('time_type')->has($day);
						$late_plate = $late_plate || $has_repeat;
					}

					$menu_day_details[$day]['meal_type_details'][] = [
						'meal'=>$meal_type,
						'late_plate'=>$late_plate,
						'checked_in'=>$checked_in,
						'repeated'=>$has_repeat,
						'time_slot_signup'=>$time_slot_signup,
						'liked'=>$liked,
						'dish'=>$has_dishes_for_date && $menu_dishes_by_meal_type->has($meal_type) ? 
							implode(', ', $menu_dishes_by_meal_type->get($meal_type)->pluck('name')->toArray()) : 
							'No dishes for this meal'
					];
				}
        	}
        }

		return response()->json([
			'success'=>true,
			'house'=>$house->name,
			'menu_details_by_day'=>$menu_day_details
		]);
	}

	// Not entirely implemented yet, not a whole lot of value to be add the weekly menu doesn't have
	public function loadMealPlans() {
		$auth = new AuthAdapter();
		$user = $auth->user();

		$request = request();
		$data = $request->all();
		$start_date = $data['start_date'];
		$end_date = $data['end_date'];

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

		$all_meal_plans_by_meal_type = MealPlan::where('user_id', $user->id)
		->whereIn('date', $dates_formatted)
		->get()
		->groupBy('type');
		$all_meal_plan_repeats_by_meal_type = MealPlanRepeat::where('user_id', $user->id)
		->get()
		->groupBy('type');

		return response()->json([
			'success'=>$success
		]);
	}

	public function quickMenuDayAction() {
		$auth = new AuthAdapter();
		$user = $auth->user();

		$request = request();
		$data = $request->all();

		$action = $data['action'];
		$date = $data['date'];
		$date_time = date('Y-m-d 00:00:00', strtotime($date));
		$day_of_week = strtolower(date('l', strtotime($date)));
		$meal_type = ucfirst($data['meal_type']);
		$time_slot_signup = array_get($data, 'time_slot_signup', NULL);
		$user_id = $user->id;

		$success = true;
		if($action == 'cancel_check_in' || $action == 'cancel_late_plate') {
			$meal_time = $action == 'cancel_late_plate' ? 'Late Plate ' . $meal_type : $meal_type;
			$meal_plan = MealPlan::where('user_id', $user_id)
			->where('date', $date_time)
			->where('type', $meal_time)
			->first();

			// If adding a repeat for the date and there is already a time for the day the repeat is being requested.
			if($meal_plan) {
				$meal_plan->delete();
			}
			else {
				$meal_plan_repeat = MealPlanRepeat::where('user_id', $user_id)
				->where('time_type', $day_of_week)
				->where('type', $meal_time)
				->first();

				// If adding a repeat for the date and there is already a time for the day the repeat is being requested.
				if($meal_plan_repeat) {
					$meal_plan_repeat->delete();
				}
			}
		}
		elseif($action == 'check_in' || $action == 'request_late_plate') {
			return $this->saveMealPlan([ // Let it handle the response instead of us doing anything with it
				'meal_date'=>$date,
				'meal_day'=>$day_of_week,
				'meal_type'=>$meal_type,
				'time_slot_signup'=>$time_slot_signup,
				'late_plate'=>$action == 'request_late_plate',
				'bring_guest'=>0,
				'repeat'=>0
			]);
		}
		else {
			$success = false;
		}

		return response()->json([
			'success'=>$success
		]);
	}

	public function saveMealPlan($data=false) {
		$auth = new AuthAdapter();
		$user = $auth->user();

		if($data === false) {
			$request = request();
			$data = $request->all();
		}

		$date = $data['meal_date'];
		$day = strtolower($data['meal_day']);
		$meal_type = $data['meal_type'];
		$is_late_plate = !!$data['late_plate'];
		$repeat = !!$data['repeat'];
		$time_slot_signup = array_get($data, 'time_slot_signup', null);
		$bring_guest = array_key_exists('bring_guest', $data) && $data['bring_guest'] ? 1 : 0;
		$meal_time = $is_late_plate ? 'Late Plate ' . $meal_type : $meal_type;


		$house = $user->house;
		$user_id = $user->id;

		if($repeat && !$house->enable_meal_repeats) {
			return response()->json([
				'success'=>false,
				'message'=>'Meal plan repeats are disabled for your chapter. Simply pick "No" under the "Repeat This Plan" field to save your meal plan'
			]);
		}

		if(date('Y-m-d', strtotime($date)) != $date) {
			return response()->json([
				'success'=>false,
				'message'=>'Date must be in format yyyy-mm-dd'
			]);
		}

		$day_of_week = $repeat ? $day : strtolower(date('l', strtotime($date)));

		$meal_types = $house->getMealTypesOfferedOnDayOfWeek($day_of_week);

		if(!in_array($meal_type, $meal_types)) {
			return response()->json([
				'success'=>false,
				'message'=>'Date must be in format yyyy-mm-dd'
			]);
		}

		if($repeat && !$house->isMealPlanRepeatEnabled()) {
			return response()->json([
				'success'=>false,
				'message'=>'Meal plan repeat is not enabled for your house. Please select "No" for repeat.'
			]);
		}

		$cutoff_time = false;
		if(!$repeat) {
			$past_cutoff_message = $house->getPastCutoffMessage($date, $meal_type, $is_late_plate);

			if($past_cutoff_message) {
				return response()->json([
					'success'=>false,
					'message'=>$past_cutoff_message
				]);
			}

			$cutoff_time = $house->getCutoffTime($date, $meal_type, $is_late_plate);
		}

		$has_time_slots = $house->hasTimeSlotsEnabledForDate($date, $meal_type);

		if($has_time_slots && !$is_late_plate) {
			if(!$time_slot_signup) {
				return response()->json([
					'success'=>false,
					'message'=>'Please select a time slot to save your meal plan'
				]);
			}

			$time_slot_signups = $house->getTimeSlotSignupsForDate($date, $meal_type);
			$has_time_slot = false;
			foreach($time_slot_signups as $signup) {
				if($signup['value'] == $time_slot_signup) {
					$has_time_slot = $signup['max_signups'] ? intval($signup['current_signups']) < intval($signup['max_signups']) : true;
				}
			}

			if(!$has_time_slot) {
				return response()->json([
					'success'=>false,
					'message'=>'Cannot select time slot as it is full.'
				]);
			}
		}

		if($user->live_out_designation) {
			$reached_meal_limit = $user->reachedMealLimitThisWeek($repeat);

			if($reached_meal_limit) {
				return response()->json([
					'success'=>false,
					'message'=>$repeat ? 'You have reached the max repeats as a live out student' : 'You have reached the max meal signups this week'
				]);
			}
		}

		if($repeat) {
			$meal_plan_repeat = MealPlanRepeat::where('user_id', $user_id)
				->where('type', $meal_time)
				->where('time_type', strtolower(date('l', strtotime($date))))
				->first();

			if(!$meal_plan_repeat) {
				$opposite_meal_time = $is_late_plate ? $meal_type : 'Late Plate ' . $meal_type;

				$meal_plan_repeat = MealPlanRepeat::where('user_id', $user_id)
				->where('type', $opposite_meal_time)
				->where('time_type', $day_of_week)
				->first();		
			}

			if(!$meal_plan_repeat) {
				$meal_plan_repeat = new MealPlanRepeat([
					'user_id'=>$user_id,
					'type'=>$meal_time,
					'time_type'=>$day_of_week,
					'bring_guest'=>$bring_guest
				]);
			}

			$meal_types_to_check_for = [
				$meal_type,
				'Late Plate ' . $meal_type
			];

			$date_time = date('Y-m-d 00:00:00', strtotime($date));
			$meal_plan = MealPlan::where('user_id', $user_id)
			->whereIn('date', [$date_time, date('Y-m-d 00:00:00', strtotime('+1 week', strtotime($date_time)))])
			->whereIn('type', $meal_types_to_check_for)
			->first();

			// If adding a repeat for the date and there is already a time for the day the repeat is being requested.
			if($meal_plan) {
				$meal_plan->delete();
			}

			$meal_plan_repeat['time_slot'] = $time_slot_signup;
			// Override just in case it is found.
			$meal_plan_repeat['type'] = $meal_time;
			$meal_plan_repeat['bring_guest'] = $bring_guest;

			$meal_plan_repeat->save();
		}
		else {
			$meal_types_to_check_for = [
				$meal_type,
				'Late Plate ' . $meal_type
			];

			$meal_plan_repeat = MealPlanRepeat::where('user_id', $user_id)
				->whereIn('type', $meal_types_to_check_for)
				->where('time_type', $day_of_week)
				->first();

			if($meal_plan_repeat) {
				return response()->json([
					'success'=>false,
					'message'=>'There is already a meal planned & repeated for "' . $meal_time . '"" on ' . $day_of_week . '</b>. You can remove it by clicking the "X" button in your menu plan'
				]);
			}

			$meal_plan = MealPlan::where('user_id', $user_id)
				->where('type', $meal_time)
				->where('date', $date)
				->first();

			if(!$meal_plan) {
				$opposite_meal_time = $is_late_plate ? $meal_type : 'Late Plate ' . $meal_type;

				$meal_plan = MealPlan::where('user_id', $user_id)
				->where('type', $opposite_meal_time)
				->where('date', date('Y-m-d 00:00:00', strtotime($date)))
				->first();		
			}

			if(!$meal_plan) {
				$meal_plan = new MealPlan([
					'user_id'=>$user_id,
					'type'=>$meal_time,
					'date'=>$date,
					'cutoff_time'=>date('Y-m-d H:i:s', $cutoff_time),
					'bring_guest'=>$bring_guest,
					'created_at'=>date('Y-m-d H:i:s'),
					'updated_at'=>date('Y-m-d H:i:s')
				]);
			}

			$meal_plan['time_slot'] = $time_slot_signup;
			$meal_plan['cutoff_time'] = date('Y-m-d H:i:s', $cutoff_time);
			$meal_plan['type'] = $meal_time;
			$meal_plan['bring_guest'] = $bring_guest;
			$meal_plan['updated_at'] = date('Y-m-d H:i:s');

			$meal_plan->save();
		}

		return response()->json([
			'success'=>true,
			'message'=>'Successfully submitted meal plan'
		]);
	}

	public function likeMeal() {
		$auth = new AuthAdapter();
		$user = $auth->user();
		$house = $user->house;

		$request = request();
		$data = $request->all();

		if($house->disableMealLikes()) {
			return response()->json([
				'success'=>true,
				'error'=>true,
				'message'=>'Meal likes is disabled for your house. Please try updating your app or contact technical support.'
			]);
		}

		if(empty(strtotime($data['date']))) {
			return response()->json([
				'success'=>false,
				'error' => true,
				'message'=>'We could not determine the date of the meal you are liking. Please contact technical support with the steps you are taking to like a meal so we can investigate (Date: ' . $data['date'] . ')'
			]);
		}

		$day = strtolower($data['day']);
		$date = date('Y-m-d', strtotime($data['date']));
		$meal_type = $data['meal_type'];
		$like = !!$data['like'];

		$meal_like = MealLike::where('user_id', $user->id)
				->where('meal_date', $date)
				->where('meal_type', $meal_type)
				->first();

		if(!$like && $meal_like) {
			$meal_like->delete();
		}
		elseif($like && !$meal_like) {
			$meal_like = new MealLike([
				'bfg_house_id'=>$user->house->getKey(),
				'user_id'=>$user->getKey(),
				'meal_date'=>$date,
				'meal_type'=>$meal_type,
				'like_flag'=>1, // Always 1 for now. Reserve for different likes
				'created_at'=>date('Y-m-d H:i:s'),
				'updated_at'=>date('Y-m-d H:i:s')
			]);
			$meal_like->save();
		}

		return response()->json([
			'success'=>true,
			'message'=>'Successfully ' . ($like ? 'liked meal' : 'removed meal like')
		]);
	}

	public function removeRepeatMealPlan() {
		$auth = new AuthAdapter();
		$user = $auth->user();

		$request = request();
		$data = $request->all();

		$day = strtolower($data['day']);
		$date = date('Y-m-d 00:00:00', strtotime($data['date']));
		$meal_type = $data['meal_type'];
		$late_plate = !!$data['late_plate'];
		$has_check_in = false;
		$has_late_plate = false;

		$meal_time = ($late_plate ? 'Late Plate ' : '') . $meal_type;

		$meal_plan_repeat = MealPlanRepeat::where('user_id', $user->id)
				->where('type', $meal_time)
				->where('time_type', $day)
				->first();

		if($meal_plan_repeat) {
			$meal_plan_repeat->delete();
		}

		$has_check_in = MealPlan::where('user_id', $user->id)
		->where('type', $meal_type)
		->where('date', $date)
		->first();

		$has_late_plate = MealPlan::where('user_id', $user->id)
		->where('type', 'Late Plate ' . $meal_type)
		->where('date', $date)
		->first();

		return response()->json([
			'success'=>true,
			'checked_in'=>$has_check_in,
			'late_plate'=>$has_late_plate,
			'message'=>'Successfully removed meal plan repeat'
		]);
	}
}