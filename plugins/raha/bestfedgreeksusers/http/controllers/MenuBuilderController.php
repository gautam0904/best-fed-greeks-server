<?php

namespace RAHA\BestFedGreeksUsers\Http\Controllers;

use Illuminate\Http\Response;

use RAHA\JWTAuth\Classes\AuthBackendAdapter;
use RAHA\BestFedGreeksUsers\Models\House;
use RAHA\BFGMM\Models\Configurations;
use Raha\BFGMM\Controllers\MenuBuilder;
use RAHA\BFGMM\Models\Checklist;
use RAHA\BFGMM\Models\MenuDish;
use RAHA\BFGMM\Models\Recipe;
use RAHA\BFGMM\Models\RecipeCategory;
use RAHA\BFGMM\Models\MenuDishApprovalHistory;

class MenuBuilderController extends BackendController {
	public function loadMenuList() {
        $request = request();
        $bfg_house_id = $request->get('bfg_house_id');

        if(!$this->userApartOfHouse($bfg_house_id)) {
            return response()->json(
                ['error' => 'not_apart_of_house'],
                Response::HTTP_UNAUTHORIZED
            );
        }

        $house = House::find($bfg_house_id);

		return response()->json([
			'success'=>true,
            'house_name' => $house->name,
            'menus_summary' => $this->getHouseMenuWeeksWithStatus($house)[0]
		]);
	}

    public function loadMenuSummary() {
        $request = request();
        $bfg_house_id = $request->get('bfg_house_id');
        $monday_date_of_week = $request->get('monday_of_week');

        if(!$this->userApartOfHouse($bfg_house_id)) {
            return response()->json(
                ['error' => 'not_apart_of_house'],
                Response::HTTP_UNAUTHORIZED
            );
        }

        $house = House::find($bfg_house_id);

        return response()->json([
            'success'=>true,
            'menu_summary' => $this->getMenuSummary($house, $monday_date_of_week)
        ]);
    }

    public function loadMenu() {
        $request = request();
        $bfg_house_id = $request->get('bfg_house_id');
        $monday_date_of_week = $request->get('monday_of_week');

        if(!$this->userApartOfHouse($bfg_house_id)) {
            return response()->json(
                ['error' => 'not_apart_of_house'],
                Response::HTTP_UNAUTHORIZED
            );
        }

        $house = House::find($bfg_house_id);

        return response()->json([
            'success'=>true,
            'meal_plan_service_availability' => $house->getMealPlanServiceAvailability(),
            'menu_dishes' => $this->onLoadEvents(),
            'recipes' => $this->getAllRecipes()
        ]);
    }

    public function saveMenuDish() {
        $request = request();
        $bfg_house_id = $request->get('bfg_house_id');
        $monday_date_of_week = $request->get('monday_of_week');
        $user = $this->getUser();
        $menu_builder_admin = $user->hasAccess('raha.bfg_menu_management.menu_builder_admin');

        if(!$this->userApartOfHouse($bfg_house_id)) {
            return response()->json(
                ['error' => 'not_apart_of_house'],
                Response::HTTP_UNAUTHORIZED
            );
        }


        if(Configurations::cutoffEnabled() && !$menu_builder_admin && strtotime(date('Y-m-d', strtotime($start_date))) < strtotime($cutoff_date)) {
            return response()->json(
                ['error' => 'past_cutoff_time'],
                Response::HTTP_UNAUTHORIZED
            );
        }

        $house = House::find($bfg_house_id);

        $this->doSaveMenuDish();

        return response()->json([
            'success'=>true
        ]);
    }

    public function saveQuickRecipe() {
        $input = \Input::all();

        $bfg_house_id = $input['bfg_house_id'];
        $name = $input['name'];
        $mealType = $input['mealType'];

        $user = $this->getUser();
        $created_by = $user->id;

        $menu_builder_admin = $user->hasAccess('raha.bfg_menu_management.menu_builder_admin');

        if(!$this->userApartOfHouse(intval($bfg_house_id))) {
            throw new \Exception('Unable to save event to house #' . $bfg_house_id);
        }

        $now = strtotime('now');

        $myRecipe = Recipe::where('name', $name)->first();

        // Protect from duplicates
        if($myRecipe) {
            return $myRecipe->toArray();
        }
        else {
            $bfg_recipe_category = RecipeCategory::where('name', $mealType)->first();

            $recipe = new Recipe();
            $recipe['name'] = $name;
            $recipe['bfg_recipe_category_id'] = $bfg_recipe_category ? $bfg_recipe_category->id : 0;
            $recipe['ingredients'] = [];
            $recipe['created_by'] = $created_by;
            $recipe['updated_by'] = $created_by;
            $recipe['created_at'] = $now;
            $recipe['updated_at'] = $now;
            $recipe['status'] = 'Published';

            $recipe->save();

            return $recipe->toArray();
        }
    }

    public function removeMenuDish() {
        $input = \Input::all();
        $user = $this->getUser();
        $bfg_house_id = $input['bfg_house_id'];
        $recipe_id = $input['recipe_id'];
        $date = $input['date'];
        $date_time = $date . ' 00:00:00';
        $meal_type = $input['meal_type'];
        $super_chef = $user->hasAccess('raha.bfg_menu_management.menu_builder_admin');

        if(!$this->userApartOfHouse($bfg_house_id)) {
            throw new \Exception('Not apart of house #' . $bfg_house_id);
        }

        $query = MenuDish::query();
        $query->where('bfg_house_id', $bfg_house_id);
        $query->where('bfg_recipe_id', $recipe_id);
        $query->where('date_time', $date_time);
        $query->where('meal_type', $meal_type);
        $menu_dish = $query->first();

        if(!$menu_dish) {
            return [
                'success'=>false
            ];
        }
        
        $approved = $menu_dish->approved;
        if($approved == 1 && !$super_chef) {
            return [
                'success'=>false,
                'message'=>'You cannot remove an approved dish.'
            ];
        }

        MenuDish::where('bfg_house_id', $bfg_house_id)
        ->where('id', $menu_dish->id)
        ->delete();

        return [
            'success'=>true
        ];
    }

    public function submitMenu() {
        $dashboard_controller = new \RAHA\BFGMM\Controllers\Dashboard();
        $inputs = \Input::all();

        return $dashboard_controller->onSubmitWeeklyMenu([
            'start_date'=>$inputs['start'],
            'end_date'=>$inputs['end'],
            'bfg_house_id'=>$inputs['bfg_house_id']
        ]);
    }

    public function printMenu() {
        $dashboard_controller = new \RAHA\BFGMM\Controllers\Dashboard();
        $inputs = \Input::all();

        $input = \Input::all();
        $bfg_house_id = $input['bfg_house_id'];

        $user = $this->getUser();
        $menu_builder_admin = $user->hasAccess('raha.bfg_menu_management.menu_builder_admin');

        if(!$menu_builder_admin && !$this->userApartOfHouse(intval($bfg_house_id))) {
            throw new \Exception('Unable to load house calendar. Please contact administrator');
        }

        return MenuDish::viewMenu($bfg_house_id, date('Y-m-d', strtotime($input['start'])), date('Y-m-d', strtotime($input['end'])), 'agendaWeek');
    }

    //--- Protected Methods---//

    protected function onLoadEvents() {
        $input = \Input::all();
        $user = $this->getUser();


        $bfg_house_id = $input['bfg_house_id'];
        $start_date = date('Y-m-d 00:00:00', strtotime($input['monday_of_week']));
        $end_date = date('Y-m-d 23:59:59', strtotime('+6 days', strtotime($input['monday_of_week'])));

        $menu_dishes = MenuDish::where('bfg_house_id', $bfg_house_id)
            ->whereBetween('date_time', [$start_date, $end_date])
            ->orderBy('date_time')
            ->orderBy('order')
            ->orderBy('id')
            ->get()
            ->toArray();

        $now = strtotime('now');
        $today = date('N', strtotime('now'));

        $cutoff_date = $this->getCutoffDate();

        $bg_events = [];
        $events = [];
        foreach($menu_dishes as $menu_dish) {
            $date = date('Y-m-d', strtotime($menu_dish['date_time']));

            $event = [
                'menuDishId'=>$menu_dish['id'],
                'recipe_id' => $menu_dish['bfg_recipe_id'],
                'title'=>$menu_dish['name'],
                'start'=>$date,
                'mealType'=>$menu_dish['meal_type'],
                'mealTime'=>$menu_dish['meal_type'] == 'Breakfast' ? '1' : ($menu_dish['meal_type'] == 'Lunch' ? '2' : ($menu_dish['meal_type'] == 'Dinner' ? '3' : ($menu_dish['meal_type'] == 'Brunch' ? 4 : 0))),
                'order'=>$menu_dish['order'],
                'allDay'=>true,
                'approved'=>$menu_dish['approved'],
                'denied'=>$menu_dish['approved'] == 2,
                'denied_message'=>$menu_dish['approval_notes'],
                'url'=>\Backend::url('raha/bfgmm/recipes/preview/' . $menu_dish['bfg_recipe_id'])
            ];


            if($menu_dish['meal_type'] == 'Breakfast') {
                $event['backgroundColor'] = "#32b44a";
            }
            else if($menu_dish['meal_type'] == 'Lunch') {
                $event['backgroundColor'] = '#2d84c6';
            }
            else if($menu_dish['meal_type'] == 'Dinner') {
                $event['backgroundColor'] = '#ed2024';
            }
            else {
                $event['backgroundColor'] = '#f99e26';
                $event['textColor'] = 'black';
            }

            $events[] = $event;

            if($menu_dish['approved'] == 1 && !array_key_exists($date, $bg_events)) {
                $events[] = [
                    'rendering'=>'background',
                    'date'=>$date,
                    'backgroundColor'=>'green'
                ];

                $bg_events[$date] = true;
            }
            elseif($menu_dish['approved'] == 2 && !array_key_exists($date, $bg_events)) {
                $events[] = [
                    'rendering'=>'background',
                    'date'=>$date,
                    'backgroundColor'=>'red'
                ];
                $bg_events[$date] = true;
            }
        }

        // $events[] = [
        //     'rendering'=>'background',
        //     'date'=>$cutoff_date,
        //     'backgroundColor'=>'#d800ff'
        // ];

        return $events;
    }

    protected function getCutoffDate() {
        $now = strtotime('now');
        $today = strtolower(date('l', strtotime('now')));
        $cutoff_date = '';

        if($today == static::getCutoffDay() && $now < strtotime('today ' . static::getCutoffTime())) {
            $cutoff_date = date('Y-m-d', strtotime('sunday', strtotime('now')));
        }
        else {
            $cutoff_date = date('Y-m-d', strtotime('sunday', strtotime('next ' . static::getCutoffDay() . ' ' . static::getCutoffTime())));
        }

        return $cutoff_date;
    }

    public static function getActualDateTimeOfCutoff($monday_of_week) {
        return date('Y-m-d', strtotime('last ' . static::getCutoffDay(), strtotime($monday_of_week))) . ' ' . static::getCutoffTime();
    }

    public static function clearWeeklyMenuSubmit($house, $date) {
        $monday_of_date = static::getMondayOfDate($date);

        $chefs = $house->chefs;

        $chef_user_ids = $chefs->pluck('id');

        Checklist::whereIn('backend_user_id', $chef_user_ids)
        ->where('date_for_item', $monday_of_date)
        ->where('type', 'next_weeks_menu_submitted')
        ->delete();

        return true;
    }

    protected static function getCutoffTime() {
        return '05:00 PM';
    }

    protected static function getCutoffDay() {
        return 'tuesday';
    }

    protected function doSaveMenuDish() {
        $input = \Input::all();
        $user = $this->getUser();

        $start_date = date('Y-m-d H:i:s', strtotime($input['start_date']));
        $meal_type = $input['meal_type'];
        $recipe_id = $input['recipe_id'];
        $bfg_house_id = $input['bfg_house_id'];
        $menu_dish_id = array_key_exists('menu_dish_id', $input) && $input['menu_dish_id'] ? $input['menu_dish_id'] : 0;

        $cutoff_date = $this->getCutoffDate();


        if($menu_dish_id) {
            $menu_dish = MenuDish::findOrFail($menu_dish_id);
        }
        else {
            $menu_dish = new MenuDish();
        }

        $recipe = Recipe::findOrFail($recipe_id);

        $menu_dish['date_time'] = $start_date;
        $menu_dish['name'] = $recipe['name'];
        $menu_dish['meal_type'] = $meal_type;
        $menu_dish['bfg_recipe_id'] = $recipe_id;
        $menu_dish['bfg_house_id'] = $bfg_house_id;

        $query = MenuDish::query();
        $query->where('date_time', $start_date);
        $query->where('bfg_house_id', $bfg_house_id);
        $max_order = $query->max('order');

        $menu_dish['order'] = $max_order + 1;

        $menu_dish->save();


        $menu_dishes = MenuDish::where('bfg_house_id', $bfg_house_id)
        ->where('date_time', $start_date)
        ->get();
        foreach($menu_dishes as $menu_dish) {
            $my_model = MenuDishApprovalHistory::create([
                'menu_dish_id'=>$menu_dish['id'],
                'approved'=>$menu_dish['approved'],
                'approved_by'=>$menu_dish['approved_by'],
                'approval_notes'=>$menu_dish['approval_notes'],
                'historized_by'=>$this->getUser()->id
            ]);
            $my_model->save();
        }

        MenuDish::where('bfg_house_id', $bfg_house_id)
        ->where('date_time', $start_date)
        ->update([
            'approved'=>0,
            'approval_notes'=>''
        ]);

        static::clearWeeklyMenuSubmit(House::find($bfg_house_id), static::getMondayOfDate($start_date));

        return $menu_dish->toArray();
    }

    public static function getMondayOfDate($date) {
        $time = strtotime($date);
        return date('w', $time) == 1 ? date('Y-m-d', $time) : date('Y-m-d', strtotime('last monday', $time));
    }

    protected function getAllRecipes() {

        $inputs = \Input::all();

        $user = $this->getUser();
        $menu_builder_admin = $user->hasAccess('raha.bfg_menu_management.menu_builder_admin');
        
        $query = Recipe::query();
        $query->where('status', 'Published');

        $query->orderBy('name');

        $recipes = $query->get();

        $query = RecipeCategory::query();
        $categories = $query->get();

        $recipe_categories = [];
        foreach($categories as $category) {
            $recipe_categories[$category['id']] = $category['name'];
        }

        foreach($recipes as &$recipe) {
            $recipe['title'] = $recipe['name'];
            $recipe['category'] = array_key_exists($recipe['bfg_recipe_category_id'], $recipe_categories) ? $recipe_categories[$recipe['bfg_recipe_category_id']] : 'N/A';
        }
        unset($recipe);

        return $recipes ?: [];
    }

    protected function getMenuSummary() {
        $user = $this->getUser();

        $menu_builder_admin = $user->hasAccess('raha.bfg_menu_management.menu_builder_admin');
        $input = \Input::all();

        if(!array_key_exists('bfg_house_id', $input) || !array_key_exists('monday_of_week', $input)) {
            return [
                'success'=>false
            ];
        }

        $house_id = intval($input['bfg_house_id']);
        $monday_of_week = $input['monday_of_week'];

        if(!$this->userApartOfHouse($house_id)) {
            return [
                'success'=>false
            ];
        }

        $house = House::find($house_id);

        $start_date = date('Y-m-d', strtotime($monday_of_week));
        $end_date = date('Y-m-d', strtotime('+6 days', strtotime($monday_of_week)));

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

        list($weeks, $date_to_week) = $this->getWeekMenuDates($house);

        $this_week = false;
        foreach($weeks as $week) {
            if($week['monday_of_week'] == $monday_of_week) {
                $this_week = $week;
                break;
            }
        }

        if(!$this_week) {
            throw new \Exception('Oops. Something went wrong');
        }

        $week_menu_dishes = [];
        foreach($this_week['days'] as $day) {
            $week_menu_dishes = array_merge($week_menu_dishes, array_key_exists($day, $day_x_menu_dishes) ? $day_x_menu_dishes[$day] : []);
        }

        $week_with_details = $this->getHouseWeekMenuStatus($house, $this_week, $week_menu_dishes, true);

        return [
            'success'=>true,
            'house_name' => $house->name,
            'week_with_details'=>$week_with_details
        ];
    }

    protected function getHouseMenuWeeksWithStatus($house, $num_weeks=4, $monday_of_week=false) {
        list($weeks, $date_to_week) = $this->getWeekMenuDates($house, $monday_of_week);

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

        $house_menu_weeks_with_status[] = [
            'id'=>$house->id,
            'name'=>$house->name,
            'upcoming_weeks_menu_status'=>$weeks_with_statuses[0]['menu_status'],
            'upcoming_weeks_monday_date'=>$weeks_with_statuses[0]['monday_of_week'],
            'weeks'=>$weeks_with_statuses
        ];

        return $house_menu_weeks_with_status;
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

    protected function getWeekMenuDates($house, $current_date=false) {
        $current_processing_date = $current_date ? date('Y-m-d', strtotime($current_date)) : date('Y-m-d');

        $weeks = [];
        $start_time = 0;
        for($i = 1; $i <= 4; $i++) {
            $starting_day_of_week = strtolower(date('l', strtotime($current_processing_date)));

            if($current_date) {
                $start_time = $starting_day_of_week == 'monday' ? strtotime($current_processing_date) : strtotime('last monday', strtotime($current_processing_date));
                $start_time = strtotime('-1 day', $start_time);
            }
            else {
                $start_time = strtotime('-1 day', strtotime('next monday', strtotime($current_processing_date)));
            }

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
}