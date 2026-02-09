<?php namespace RAHA\BFGMM\Controllers;

use BackendMenu;
use BackendAuth;
use Response;
use Backend\Classes\Controller;
use System\Classes\SettingsManager;

use Renatio\DynamicPDF\Classes\PDF;
use Cms\Classes\Controller as CMSController;

use Backend\Models\User;
use Backend\Models\UserRole;

use RAHA\BFGMM\Models\Recipe;
use RAHA\BFGMM\Models\RecipeCategory;
use RAHA\BFGMM\Models\Configurations;
use RAHA\BestFedGreeksUsers\Models\House;
use Raha\BestFedGreeksUsers\Models\HouseLocation;
use RAHA\BestFedGreeksUsers\Models\MealPlan;
use RAHA\BestFedGreeksUsers\Models\PushNotification;
use RAHA\BFGMM\Models\MenuDish;
use RAHA\BFGMM\Models\MenuDishApprovalHistory;
use RAHA\BFGMM\Models\Checklist;

class MenuBuilder extends Controller
{
    // public $implement = [
    //     \Backend\Classes\ControllerBehavior::class
    // ];

	public $bodyClass = 'compact-container';
    public $layout = 'menu_builder';

    public $requiredPermissions = ['raha.bfg_menu_management.menu_builder_access'];

    public function index() {
        $dir = dirname(dirname(__FILE__));

    	$this->addCss('/plugins/raha/bfgmm/assets/lib/jquery-ui.min.css');
        $this->addCss('/plugins/raha/bfgmm/assets/lib/jquery-ui.structure.min.css');
    	$this->addCss('/plugins/raha/bfgmm/assets/components/jquery.datepick.package-5.1.0/css/jquery.datepick.css');
    	$this->addCss('/plugins/raha/bfgmm/assets/fullcalendar.css');
    	$this->addCss('/plugins/raha/bfgmm/assets/semantic/dist/semantic.min.css');
    	$this->addCss('/plugins/raha/bfgmm/assets/menu_builder.css?mtime=' . filemtime($dir . '/assets/menu_builder.css'));

    	//$this->addJs('/plugins/raha/bfgmm/assets/lib/jquery-ui.min.js');
    	$this->addJs('/plugins/raha/bfgmm/assets/lib/moment.min.js');
    	$this->addJs('/plugins/raha/bfgmm/assets/fullcalendar.js');
        $this->addJs('/plugins/raha/bfgmm/assets/components/infinite-scroll/infinite-scroll.pkgd.min.js');
        $this->addJs('/plugins/raha/bfgmm/assets/components/jquery.datepick.package-5.1.0/js/jquery.plugin.min.js');
    	$this->addJs('/plugins/raha/bfgmm/assets/components/jquery.datepick.package-5.1.0/js/jquery.datepick.js');
    	$this->addJs('/plugins/raha/bfgmm/assets/semantic/dist/semantic.min.js');
    	$this->addJs('/plugins/raha/bfgmm/assets/menu_builder.js?mtime=' . filemtime($dir . '/assets/menu_builder.js'));

        $user = $this->user;
        $super_chef = $user->hasAccess('raha.bfg_menu_management.menu_builder_admin');

        $this->pageTitle = 'Menu Builder';

        $cutoff_date = $this->getCutoffDate();

        $input = \Input::all();
        $calendar_only = array_key_exists('calendar_only', $input) && $input['calendar_only'] ? true : false;

    	return $this->makePartial('menu_builder', [
            'calendar_only'=> $calendar_only,
            'config'=>[
                'without_approval'=>array_key_exists('without_approval', $input) ? $input['without_approval'] : false,
                'super_chef'=>$super_chef,
                'defaultView'=>array_key_exists('view', $input) ? $input['view'] : 'month',
                'defaultDate'=>array_key_exists('start_date', $input) ? date('Y-m-d', strtotime($input['start_date'])) : date('Y-m-d', strtotime('first monday of this month')),
                'base_url'=>\Backend::url('raha/bfgmm/menubuilder'),

                'bfg_house_id'=>array_key_exists('bfg_house_id', $input) ? $input['bfg_house_id'] : 0,

                'cutoff_enabled'=>Configurations::cutoffEnabled(),
                'cutoff_date'=>$cutoff_date,
                'cutoff_time'=>static::getCutoffTime(),
                'cutoff_day_numeric'=>date('N', strtotime(static::getCutoffDay()))
            ]
        ]);
    }

    public function print() {
        $input = \Input::all();
        $bfg_house_id = $input['bfg_house_id'];

        $user = $this->user;
        $menu_builder_admin = $user->hasAccess('raha.bfg_menu_management.menu_builder_admin');

        if(!$menu_builder_admin && !$this->userApartOfHouse($user, intval($bfg_house_id))) {
            throw new \Exception('Unable to load house calendar. Please contact administrator');
        }

        return MenuDish::viewMenu($bfg_house_id, $input['start'], $input['end'], $input['view_type']);
    }

    public function viewSignups() {
        $input = \Input::all();
        $bfg_house_id = $input['bfg_house_id'];

        $user = $this->user;
        $menu_builder_admin = $user->hasAccess('raha.bfg_menu_management.menu_builder_admin');

        if(!$menu_builder_admin && !$this->userApartOfHouse($user, intval($bfg_house_id))) {
            throw new \Exception('Unable to view signups. Please contact administrator');
        }

        return MealPlan::viewSignups($bfg_house_id, $input['date']);
    }

    public function onLoadStaticData() {
        $user = $this->user;
        $menu_builder_admin = $user->hasAccess('raha.bfg_menu_management.menu_builder_admin');

        $houses = \RAHA\BestFedGreeksUsers\Models\House::select()->get()->toArray();

        $user_house_ids = [];
        if(!$menu_builder_admin) {
            $user_houses = $user->houses->toArray();

            $houses_to_remove = [];

            foreach($user_houses as $user_house) {
                $houses_to_remove[] = $user_house['id'];
            }

            $user_house_ids = $houses_to_remove;

            foreach($houses as $idx=>$house) {
                if(in_array($house['id'], $houses_to_remove)) {
                    unset($houses[$idx]);
                }
            }

            $houses = array_merge($user_houses, array_values($houses));
        }

        if(!count($houses)) {
            throw new \Exception('Unable to find any houses for user #' . $user->id);
        }

    	return [
            'user_house_ids'=>$user_house_ids,
            'houses'=>$houses,
    		'categories'=>\RAHA\BFGMM\Models\RecipeCategory::select(['id', 'name'])->orderBy('name')->get()->toArray()
    	];
    }

    public function onLoadHouseSettings() {
        $input = \Input::all();
        $house_id = $input['bfg_house_id'];

        $response = [
            'success'=>true,
            'chef_user_id'=>0,
            'parent_bfg_house_id'=>0,
            'bfg_house_location_id'=>0,
            'other_chef_user_ids'=>[],
            'enable_meal_plan_signup_emails'=>0,
            'enable_meal_plan_signup'=>0,
            'enable_meal_repeats'=>1,

            'enable_chat_notification'=>0,
            'enable_menu_denied_notification'=>1,
            'enable_signup_cutoff_notification'=>1,
            'enable_menu_deadline_notification'=>1,
            'enable_budget_deadline_notification'=>1,
            'enable_signup_reminder_notification'=>1,

            'bring_guest_for_brunch'=>0,
            'meal_service_days'=>'',
            'house_name'=>'',
            'max_users'=>0,
            'max_live_out_meals_per_week'=>0
        ];

        if($house_id) {
            $house = House::find($house_id);
            $house_chefs = $house->chefs;

            $chef_user_id = $house->chef_user_id;
            $chef_user_ids = [];
            if($house_chefs->count() > 0) {
                $chef_user_ids = $house_chefs->pluck('id')->toArray();

                if(in_array($chef_user_id, $chef_user_ids)) {
                    $chef_user_ids_flipped = array_flip($chef_user_ids);
                    unset($chef_user_ids_flipped[$chef_user_id]);
                    $chef_user_ids = array_keys($chef_user_ids_flipped);
                }
            }

            $response = array_merge($response, [
                'success'=>true,
                'parent_bfg_house_id'=>$house->parent_bfg_house_id,
                'bfg_house_location_id'=>$house->bfg_house_location_id,
                'chef_user_id'=>$chef_user_id,
                'chef_user_ids'=>$chef_user_ids,
                'mail_domain'=>$house->mail_domain,
                'bring_guest_for_brunch'=>$house->bring_guest_for_brunch,
                'enable_meal_plan_signup_emails'=>$house->send_email,
                'enable_meal_plan_signup'=>$house->enable_meal_plan_signup,
                'enable_meal_repeats'=>$house->enable_meal_repeats,

                'enable_chat_notification'=>$house->enableChatNotification(),
                'enable_menu_denied_notification'=>$house->enableMenuDeniedNotification(),
                'enable_signup_cutoff_notification'=>$house->enableSignupCutoffNotification(),
                'enable_menu_deadline_notification'=>$house->enableMenuDeadlineNotification(),
                'enable_budget_deadline_notification'=>$house->enableBudgetDeadlineNotification(),
                'enable_signup_reminder_notification'=>$house->enableSignupReminderNotification(),

                'meal_service_days'=>$house->getMealPlanServiceAvailability(),
                'house_name'=>$house->name,
                'max_users'=>$house->max_users,
                'max_live_out_meals_per_week'=>$house->max_live_out_meals_per_week
            ]);
        }

        return $response;
    }

    public function onLoadMoreRecipes() {
    	$this->suppressLayout = true;

    	$inputs = \Input::all();

    	$items_per_page = 10;
    	$page = array_key_exists('page', $inputs) && $inputs['page'] >= 1 ? $inputs['page'] : 1;
    	$start = ($page - 1) * $items_per_page;

    	$user = $this->user;
    	$menu_builder_admin = $user->hasAccess('raha.bfg_menu_management.menu_builder_admin');
    	
    	$query = Recipe::query();
    	$query->where('status', 'Published');

        if(array_key_exists('categories', $inputs) && $inputs['categories']) {
            $categories = explode(',', strval($inputs['categories']));
            $query->whereIn('bfg_recipe_category_id', $categories);
        }

        if(array_key_exists('search', $inputs) && $inputs['search']) {
            $query->where('name', 'LIKE',  '%' . $inputs['search'] . '%');
        }

        $query->orderBy('name');

    	$recipes = $query->offset($start)->limit($items_per_page)->get();

    	return \Twig::parse($this->makePartial('recipes'), ['recipes'=>$recipes]);
    }

    public function onLoadAllRecipes() {

        $inputs = \Input::all();

        $user = $this->user;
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

    public function onSaveEvent() {
        $input = \Input::all();
        $user = $this->user;
        $menu_builder_admin = $user->hasAccess('raha.bfg_menu_management.menu_builder_admin');

        $start_date = date('Y-m-d H:i:s', strtotime($input['start_date']));
        $meal_type = $input['meal_type'];
        $recipe_id = $input['recipe_id'];
        $bfg_house_id = $input['bfg_house_id'];
        $menu_dish_id = array_key_exists('menu_dish_id', $input) && $input['menu_dish_id'] ? $input['menu_dish_id'] : 0;

        if(!$this->userApartOfHouse($user, intval($bfg_house_id))) {
            throw new \Exception('Unable to save event to house #' . $bfg_house_id);
        }

        $cutoff_date = $this->getCutoffDate();

        if(Configurations::cutoffEnabled() && !$menu_builder_admin && strtotime(date('Y-m-d', strtotime($start_date))) < strtotime($cutoff_date)) {
            throw new \Exception('Unable to save event as it is past cutoff time');
        }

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
                'historized_by'=>$this->user->id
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

    public function onCopyEvents() {
        $input = \Input::all();
        $user = $this->user;
        $menu_builder_admin = $user->hasAccess('raha.bfg_menu_management.menu_builder_admin');

        $copy_from_date = date('Y-m-d H:i:s', strtotime($input['copy_from_date']));
        $copy_to_date = date('Y-m-d H:i:s', strtotime($input['copy_to_date']));
        $bfg_house_id = $input['copy_to_house_id'];
        $copy_from_house_id = $input['copy_from_house_id'];

        if(!$this->userApartOfHouse($user, intval($bfg_house_id))) {
            throw new \Exception('Unable to save event to house #' . $bfg_house_id);
        }

        $cutoff_date = $this->getCutoffDate();

        if(Configurations::cutoffEnabled() && !$menu_builder_admin && strtotime(date('Y-m-d', strtotime($copy_to_date))) < strtotime($cutoff_date)) {
            throw new \Exception('Unable to save event as it is past cutoff time');
        }


        $date = date('Y-m-d 00:00:00', strtotime($copy_to_date));
        $menu_dishes = MenuDish::where('bfg_house_id', $bfg_house_id)
            ->where('date_time', $date)
            ->get();
        foreach($menu_dishes as $menu_dish) {
            $my_model = MenuDishApprovalHistory::create([
                'menu_dish_id'=>$menu_dish['id'],
                'approved'=>$menu_dish['approved'],
                'approved_by'=>$menu_dish['approved_by'],
                'approval_notes'=>$menu_dish['approval_notes'],
                'historized_by'=>$this->user->id
            ]);
            $my_model->save();
        }

        $query = MenuDish::where('date_time', $copy_from_date);
        $query->where('bfg_house_id', $copy_from_house_id);
        $menu_dishes = $query->get();

        foreach($menu_dishes as $menu_dish) {
            $new_menu_dish = new MenuDish([
                'name'=>$menu_dish['name'],
                'date_time'=>$copy_to_date,
                'meal_type'=>$menu_dish['meal_type'],
                'bfg_recipe_id'=>$menu_dish['bfg_recipe_id'],
                'order'=>0,
                'bfg_house_id'=>$bfg_house_id
            ]);

            $new_menu_dish->save();
        }

        MenuDish::where('bfg_house_id', $bfg_house_id)
        ->where('date_time', $date)
        ->update([
            'approved'=>0,
            'approval_notes'=>''
        ]);

        static::clearWeeklyMenuSubmit(House::find($bfg_house_id), static::getMondayOfDate($date));

        return [
            'success'=>true
        ];
    }

    public function onSaveEventOrder() {
        $input = \Input::all();
        $user = $this->user;
        $menu_builder_admin = $user->hasAccess('raha.bfg_menu_management.menu_builder_admin');
        $bfg_house_id = $input['bfg_house_id'];
        $ids_with_order = $input['ids_with_order'];

        if(!$this->userApartOfHouse($user, intval($bfg_house_id))) {
            throw new \Exception('Unable to save event to house #' . $bfg_house_id);
        }

        $menu_dishes = MenuDish::query()
            ->where('bfg_house_id', $bfg_house_id)
            ->whereIn('id', $ids_with_order)
            ->get();

        foreach($menu_dishes as $menu_dish) {
            $order = array_search($menu_dish['id'], $ids_with_order);

            $menu_dish['order'] = $order;
            $menu_dish->save();
        }

        return [
            'success'=>true
        ];
    }

    public function onLoadEvents() {
        $input = \Input::all();
        $user = $this->user;

        $bfg_house_id = $input['bfg_house_id'];
        $start_date = date('Y-m-d 00:00:00', strtotime($input['start']));
        $end_date = date('Y-m-d 23:59:59', strtotime($input['end']));

        /*
        if(!$this->userApartOfHouse($user, intval($bfg_house_id))) {
            throw new \Exception('Unable to load events for house #' . $bfg_house_id);
        }*/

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

        return [
            'events'=>$events
        ];
    }

    public function onDeleteEvent() {
        $input = \Input::all();
        $user = $this->user;
        $bfg_house_id = $input['bfg_house_id'];
        $id = $input['id'];
        $super_chef = $user->hasAccess('raha.bfg_menu_management.menu_builder_admin');

        if(!$this->userApartOfHouse($this->user, $bfg_house_id)) {
            throw new \Exception('Not apart of house #' . $bfg_house_id);
        }

        $query = MenuDish::query();
        $query->where('id', $id);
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
        ->where('id', $id)
        ->delete();

        return [
            'success'=>true
        ];
    }

    public function onApproveEvents() {
        $input = \Input::all();
        $bfg_house_id = $input['bfg_house_id'];
        $start = date('Y-m-d', strtotime($input['start']));
        $end = date('Y-m-d', strtotime($input['end']));

        $user = $this->user;
        $menu_builder_admin = $user->hasAccess('raha.bfg_menu_management.menu_builder_admin');

        if(!$menu_builder_admin) {
            throw new \Exception('Unable to approve menu for house');
        }

        $menu_dishes = MenuDish::where('bfg_house_id', $bfg_house_id)
            ->whereBetween('date_time', [$start, $end])
            ->get();
        foreach($menu_dishes as $menu_dish) {
            $my_model = MenuDishApprovalHistory::create([
                'menu_dish_id'=>$menu_dish['id'],
                'approved'=>$menu_dish['approved'],
                'approved_by'=>$menu_dish['approved_by'],
                'approval_notes'=>$menu_dish['approval_notes'],
                'historized_by'=>$this->user->id
            ]);
            $my_model->save();
        }

        MenuDish::where('bfg_house_id', $bfg_house_id)
        ->whereBetween('date_time', [$start, $end])
        ->update([
            'approved'=>1,
            'approved_on'=>date('Y-m-d H:i:s'),
            'approved_by'=>$this->user->id,
            'approval_notes'=>''
        ]);

        $house = House::find($bfg_house_id);
        $chef_user_id = $house->chef_user_id;

        if($chef_user_id) {
            $chef_user = \Backend\Models\User::find($chef_user_id);

            if($chef_user) {
                $to = $chef_user->email;

                $params = [
                    'week'=>date('m/d/Y', strtotime($start)) . ' - ' . date('m/d/Y', strtotime($end)),
                    'house'=>$house->name
                ];

                // \Mail::send('raha.bestfedgreeksusers::mail.menu.approved', $params, function($message) use ($to) {
                //     $message->to($to);
                // });
            }
        }

        $menu_dishes_to_copy = MenuDish::where('bfg_house_id', $bfg_house_id)
        ->whereBetween('date_time', [$start, $end])
        ->get();
        $child_houses = House::where('parent_bfg_house_id', $house->id)->get();
        foreach($child_houses as $child_house) {
            MenuDish::where('bfg_house_id', $child_house->id)
            ->whereBetween('date_time', [$start, $end])
            ->delete();

            foreach($menu_dishes_to_copy as $to_copy) {
                $new_dish = $to_copy->replicate();
                $new_dish->bfg_house_id = $child_house->id;
                $new_dish->save();
            }
        }

        return [
            'success'=>true
        ];
    }

    public function onDenyEvents() {
        $user = $this->user;
        $input = \Input::all();
        $bfg_house_id = $input['bfg_house_id'];
        $start = date('Y-m-d', strtotime($input['start']));
        $end = date('Y-m-d', strtotime($input['end']));
        $notes = array_key_exists('notes', $input) ? $input['notes'] : '';

        $menu_builder_admin = $user->hasAccess('raha.bfg_menu_management.menu_builder_admin');

        if(!$menu_builder_admin) {
            throw new \Exception('Unable to approve menu for house');
        }

        $house = House::find($bfg_house_id);
        $chef_user_id = $house->chef_user_id;

        if($chef_user_id) {
            $chef_user = \Backend\Models\User::find($chef_user_id);

            if($chef_user) {
                $to = $chef_user->email;

                $params = [
                    'week'=>date('m/d/Y', strtotime($start)) . ' - ' . date('m/d/Y', strtotime($end)),
                    'house'=>$house->name,
                    'backend_url'=>\Backend::url('raha/bfgmm/dashboard/index'),
                    'notes'=>$notes
                ];

                PushNotification::sendMenuDeniedNotification($house, date('m/d/Y', strtotime($start)) . ' - ' . date('m/d/Y', strtotime($end)));

                // \Mail::send('raha.bestfedgreeksusers::mail.menu.changes-needed', $params, function($message) use ($to) {
                //     $message->to($to);
                // });
            }
        }

        $menu_dishes = MenuDish::where('bfg_house_id', $bfg_house_id)
        ->whereBetween('date_time', [$start, $end])
        ->get();

        foreach($menu_dishes as $menu_dish) {
            $my_model = MenuDishApprovalHistory::create([
                'menu_dish_id'=>$menu_dish['id'],
                'approved'=>$menu_dish['approved'],
                'approved_by'=>$menu_dish['approved_by'],
                'approval_notes'=>$menu_dish['approval_notes'],
                'historized_by'=>$user->id
            ]);
            $my_model->save();
        }

        MenuDish::where('bfg_house_id', $bfg_house_id)
        ->whereBetween('date_time', [$start, $end])
        ->update([
            'approved'=>2,
            'approved_on'=>date('Y-m-d H:i:s'),
            'approved_by'=>$this->user->id,
            'approval_notes'=>$notes
        ]);

        static::clearWeeklyMenuSubmit(House::find($bfg_house_id), static::getMondayOfDate($start));


        return [
            'success'=>true
        ];
    }

    public function onSubmitMenuForApproval() {
        $dashboard_controller = new \RAHA\BFGMM\Controllers\Dashboard();
        $inputs = \Input::all();

        return $dashboard_controller->onSubmitWeeklyMenu([
            'start_date'=>$inputs['start'],
            'end_date'=>$inputs['end'],
            'bfg_house_id'=>$inputs['bfg_house_id']
        ]);
    }

    protected function userApartOfHouse($user, int $house_id) {
        $user = $this->user;
        $menu_builder_admin = $user->hasAccess('raha.bfg_menu_management.menu_builder_admin');

        $apart = false;
        $houses = [];
        if($menu_builder_admin) {
            $houses = \RAHA\BestFedGreeksUsers\Models\House::select()->get()->toArray();
        }
        else {
            $houses = $user->houses->toArray(); // Only their houses
        }

        foreach($houses as $house) {
            $my_house_id = intval($house['id']);

            if($my_house_id === $house_id) {
                $apart = true;
                break;
            }
        }

        return $apart;
    }

    public function onSaveQuickRecipe() {
        $input = \Input::all();

        $bfg_house_id = $input['bfg_house_id'];
        $name = $input['name'];
        $bfg_recipe_category_id = $input['bfg_recipe_category_id'];

        $user = $this->user;
        $created_by = $user->id;

        $menu_builder_admin = $user->hasAccess('raha.bfg_menu_management.menu_builder_admin');

        if(!$this->userApartOfHouse($user, intval($bfg_house_id))) {
            throw new \Exception('Unable to save event to house #' . $bfg_house_id);
        }

        $now = strtotime('now');

        $recipe = new Recipe();
        $recipe['name'] = $name;
        $recipe['bfg_recipe_category_id'] = $bfg_recipe_category_id;
        $recipe['ingredients'] = [];
        $recipe['created_by'] = $created_by;
        $recipe['updated_by'] = $created_by;
        $recipe['created_at'] = $now;
        $recipe['updated_at'] = $now;
        $recipe['status'] = 'Published';

        $recipe->save();

        return $recipe->toArray();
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

    public static function getMondayOfDate($date) {
        $time = strtotime($date);
        return date('w', $time) == 1 ? date('Y-m-d', $time) : date('Y-m-d', strtotime('last monday', $time));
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
}