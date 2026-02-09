<?php

namespace RAHA\BestFedGreeksUsers\Http\Controllers;

use Illuminate\Http\Response;

use RAHA\JWTAuth\Classes\AuthBackendAdapter;
use RAHA\BestFedGreeksUsers\Models\House;
use RAHA\BFGMM\Models\Configurations;
use Raha\BFGMM\Controllers\MenuBuilder;
use RAHA\BFGMM\Models\Checklist;
use RAHA\BFGMM\Models\MenuDish;

class MenuController extends BackendController {
	public function loadSummary() {
		return response()->json([
			'success'=>true,
            'houseLocations'=>$this->getHouseLocations(),
			'houses'=>$this->getHouseMenuWeeksWithStatus()
		]);
	}

	protected function getHouseMenuWeeksWithStatus($num_weeks=4, $monday_of_week=false) {
        $houses = $this->getHouses();
        $house_locations = $this->getHouseLocations();

        $house_menu_weeks_with_status = [];
        foreach($houses as $house) {
            list($weeks, $date_to_week) = $this->getWeekMenuDates($house);

            $weeks = array_slice($weeks, 0, $num_weeks);

            list($start_date, $end_date) = $this->getStartEndDateOfWeeks($weeks);

            $menu_dishes = MenuDish::where('bfg_house_id', $house->id)
            ->whereBetween('date_time', [date('Y-m-d 00:00:00', strtotime($start_date)), date('Y-m-d 23:59:59', strtotime($end_date))])
            ->get();

            $day_x_menu_dishes = [];
            foreach($menu_dishes as $menu_dish_rec) {
                $menu_dish = $menu_dish_rec->toArray();
                $date = date('Y-m-d', strtotime($menu_dish['date_time']));

                if(!array_key_exists($date, $day_x_menu_dishes)) {
                    $day_x_menu_dishes[$date] = [];
                }

                $day_x_menu_dishes[$date][] = $menu_dish;
            }

            $weeks_with_statuses = [];
            foreach($weeks as $week) {
                $week_menu_dishes = [];
                foreach($week['days'] as $day) {
                    $week_menu_dishes = array_merge($week_menu_dishes, array_key_exists($day, $day_x_menu_dishes) ? $day_x_menu_dishes[$day] : []);
                }

                $weeks_with_statuses[] = $this->getHouseWeekMenuStatus($house, $week, $week_menu_dishes);
            }

            //echo "<pre>" . print_r($house->getOptions(),true) . "</pre>";exit;

            $house_menu_weeks_with_status[] = [
                'id'=>$house->id,
                'name'=>$house->name,
                'upcoming_weeks_menu_status'=>$weeks_with_statuses[0]['menu_status'],
                'upcoming_weeks_monday_date'=>$weeks_with_statuses[0]['monday_of_week'],
                'weeks'=>$weeks_with_statuses
            ];
        }

        return $house_menu_weeks_with_status;
    }

	protected function getWeekMenuDates($house) {
        $current_processing_date = date('Y-m-d');
        $weeks = [];
        for($i = 1; $i <= 4; $i++) {
            $start_time = strtotime('-1 day', strtotime('next monday', strtotime($current_processing_date)));

            $week = [];
            for($j = 1; $j <= 7; $j++) {
                $current_processing_date = date('Y-m-d', strtotime('+ ' . $j . ' days', $start_time));
                $week[] = $current_processing_date;
                $date_to_week[$current_processing_date] = $i - 1;
            }

            $weeks[] = [
                'monday_of_week'=>date('Y-m-d', strtotime('+1 day', $start_time)),
                'display'=>date('m/d/Y', strtotime($week[0])) . ' - ' . date('m/d/Y', strtotime($week[count($week) - 1])),
                'menu_status'=>'In Progress',
                'days'=>$week
            ];
        }

        return [$weeks, $date_to_week];
    }

	protected function getStartEndDateOfWeeks($weeks) {
        $min_date_time = strtotime('+1 year');
        $max_date_time = strtotime('-1 year');
        foreach($weeks as $week) {
            foreach($week['days'] as $date) {
                $date_time = strtotime($date);

                if($min_date_time > $date_time) {
                    $min_date_time = $date_time;
                }

                if($max_date_time < $date_time) {
                    $max_date_time = $date_time;
                }
            }
        }

        return [date('Y-m-d', $min_date_time), date('Y-m-d', $max_date_time)];
    }

    protected function getHouseWeekMenuStatus($house, $week, $week_menu_dishes, $include_details=false) {
        $days_of_week_with_service = $house->getDaysOfWeekOfferingMealService();
        $dates_with_service = [];

        foreach($week['days'] as $date) {
            if(in_array(strtolower(date('l', strtotime($date))), $days_of_week_with_service)) {
                $dates_with_service[] = $date;
            }
        }

        $days_without_menu_type_dishes = [];
        $distinct_menu_reject_messages = [];
        $all_menu_dishes_approved = true;
        $day_of_week_menu_dishes = [];
        foreach($week_menu_dishes as $week_menu_dish) {
            $day_of_week = strtolower(date('l', strtotime($week_menu_dish['date_time'])));

            if(!array_key_exists($day_of_week, $day_of_week_menu_dishes)) {
                $day_of_week_menu_dishes[$day_of_week] = [];
            }

            $day_of_week_menu_dishes[$day_of_week][] = $week_menu_dish;
            $all_menu_dishes_approved = $all_menu_dishes_approved && $week_menu_dish['approved'] == 1;

            if($week_menu_dish['approved'] == 2) {
                $distinct_menu_reject_messages[$week_menu_dish['approval_notes']] = true;
            }
        }

        $meal_date_statuses = [];
        $meal_type_statuses = [];
        foreach($dates_with_service as $date_with_service) {
            $day_of_week = strtolower(date('l', strtotime($date_with_service)));
            $meal_types_offered = $house->getMealTypesOfferedOnDayOfWeek($day_of_week);

            // Shouldn't happen but just in case
            if(!$meal_types_offered) continue;

            $distinct_comments = [];
            $distinct_approval_statuses = [];
            $menu_dish_meal_types = [];
            $menu_dishes = array_key_exists($day_of_week, $day_of_week_menu_dishes) ? $day_of_week_menu_dishes[$day_of_week] : [];
            foreach($menu_dishes as $menu_dish) {
                $menu_dish_meal_types[$menu_dish['meal_type']] = true;
                $distinct_approval_statuses[$menu_dish['approved']] = true;

                if($menu_dish['approval_notes']) {
                    $distinct_comments[$menu_dish['approval_notes']] = true;
                } 
            }

            $menu_dish_meal_types = array_keys($menu_dish_meal_types);
            $meal_type_diff = array_diff($meal_types_offered, $menu_dish_meal_types);
            $meal_type_intersect = array_intersect($meal_types_offered, $menu_dish_meal_types);

            $approval_statuses = array_keys($distinct_approval_statuses);
            $meal_date_statuses[$date_with_service] = [
                'date'=>date('m/d/Y', strtotime($date_with_service)),
                'meal_types_missing'=>array_values($meal_type_diff),
                'comments'=>array_keys($distinct_comments),
                'all_approved'=>$approval_statuses && count($approval_statuses) == 1 && in_array(1, $approval_statuses),
                'changes_needed'=>$approval_statuses && in_array(2, $approval_statuses)
            ];

            foreach($meal_type_intersect as $meal_type) {
                if(!array_key_exists($meal_type, $meal_type_statuses)) {
                    $meal_type_statuses[$meal_type] = [
                        'total_days'=>0,
                        'days_added'=>0
                    ]; 
                }

                $meal_type_statuses[$meal_type]['total_days']++;
                $meal_type_statuses[$meal_type]['days_added']++;
            }

            foreach($meal_type_diff as $meal_type) {
                if(!array_key_exists($meal_type, $meal_type_statuses)) {
                    $meal_type_statuses[$meal_type] = [
                        'meal_type'=>$meal_type,
                        'total_days'=>0,
                        'days_added'=>0
                    ]; 
                }

                $meal_type_statuses[$meal_type]['total_days']++;
            }

            if(count($meal_type_diff) > 0) {
                $days_without_menu_type_dishes[] = $date_with_service;
            }
        }

        $monday_of_week = $week['monday_of_week'];
        $chef_user_ids = $house->chefs->pluck('id')->toArray();

        $submitted = !!Checklist::whereIn('backend_user_id', $chef_user_ids)
        ->where('type', 'next_weeks_menu_submitted')
        ->where('date_for_item', date('Y-m-d', strtotime($monday_of_week)))
        ->first();

        if(count($distinct_menu_reject_messages) > 0) {
            $week['menu_status'] = 'Changes Needed';
        }
        elseif(count($days_without_menu_type_dishes) > 0) {
            $week['menu_status'] = 'In Progress';
        }
        elseif($submitted && !$all_menu_dishes_approved) {
            $week['menu_status'] = 'Submitted';
        }
        elseif($all_menu_dishes_approved) {
            $week['menu_status'] = 'Approved';
        }
        else {
            $week['menu_status'] = 'Can Submit';
        }

        if($include_details) {
            $date_of_cutoff = MenuBuilder::getActualDateTimeOfCutoff($week['monday_of_week']);

            $time = strtotime($date_of_cutoff);
            $current_time = strtotime('now');
            $week['deadline'] = $time < $current_time ? 'Past Due' : date('m/d/Y h:i A', $time);
            $week['past_due'] = $time < $current_time;
            $week['distinct_comments'] = array_keys($distinct_menu_reject_messages);

            foreach($meal_type_statuses as $meal_type=>&$status) {
                $all_dishes_added = $status['total_days'] == $status['days_added'] ? true : false;
                $missing = ($status['total_days'] - $status['days_added']);
                $status['message'] = $missing === 0 ? $meal_type . ' Dishes Added To All Days' : $meal_type . ' Dishes Missing On ' . $missing . ' day' . ($missing > 1 ? 's' : '');
                $status['status_level'] = $status['total_days'] == $status['days_added'] ? 'completed' : 'error';
            }

            unset($status);

            $week['meal_type_statuses'] = array_values($meal_type_statuses);
            $week['meal_date_statuses'] = array_values($meal_date_statuses);
        }

        return $week;
    }
}