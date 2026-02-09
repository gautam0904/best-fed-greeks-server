<?php

namespace RAHA\BestFedGreeksUsers\Http\Controllers;

use Illuminate\Routing\Controller;
use RAHA\JWTAuth\Classes\AuthAdapter;
use RAHA\BestFedGreeksUsers\Models\House;
use RAHA\BFGMM\Models\MenuDish;
use RAHA\BestFedGreeksUsers\Models\MealLike;
use RAHA\BestFedGreeksUsers\Models\MealPlan;
use RAHA\BestFedGreeksUsers\Models\MealPlanRepeat;

class DashboardController extends Controller {
	public function load() {
		$auth = new AuthAdapter();
		$user = $auth->user();

		$house = $user->house;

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

			foreach($meal_types as $meal_type) {
				$has_liked = !!MealLike::where('user_id', $user->id)
				->where('meal_date', $today)
				->where('meal_type', $meal_type)
				->first();

				$check_in_enabled = $house->hasSignupForMealType($day_of_week, $meal_type);
				$late_plate_enabled = $house->hasLatePlateForMealType($day_of_week, $meal_type);
				$has_check_in = false;
				$has_late_plate = false;
				$has_repeated = false;
				$time_slot_signup = '';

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

					$time_slot_signup = $time_slot_signup ? date('g:i A', strtotime($time_slot_signup)) : '';
					$has_check_in = $has_check_in || $has_check_in_repeat;
				}

				if($late_plate_enabled && !$has_check_in) {
					$has_late_plate = !!MealPlan::where('user_id', $user->id)
					->where('date', $date_formatted)
					->where('type', 'Late Plate ' . $meal_type)
					->first();
					$has_late_plate = $has_late_plate || MealPlanRepeat::where('user_id', $user->id)
					->where('time_type', $day_of_week)
					->where('type', 'Late Plate ' . $meal_type)
					->first();
				}

				if($check_in_enabled && $has_check_in) {
					$has_repeated = MealPlanRepeat::where('user_id', $user->id)
					->where('time_type', $day_of_week)
					->where('type', $meal_type)
					->first();
				}

				if($late_plate_enabled && $has_late_plate) {
					$has_repeated = MealPlanRepeat::where('user_id', $user->id)
					->where('time_type', $day_of_week)
					->where('type', 'Late Plate ' . $meal_type)
					->first();
				}

				$menu_day_details[] = [
					'meal'=>$meal_type,
					'late_plate'=>$has_late_plate,
					'checked_in'=>$has_check_in,
					'repeated'=>$has_repeated,
					'time_slot_signup'=>$time_slot_signup,
					'liked'=>$has_liked,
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
			'house'=>$house->name,
			'has_meal_service_today'=>$meal_service_today,
			'menu_day_details'=>$menu_day_details
		]);
	}
}