<?php namespace RAHA\BFGMM\Controllers;

use Auth;
use Lang;
use Flash;
use Response;
use BackendMenu;
use BackendAuth;
use Backend\Classes\Controller;
use Backend\Models\User;
use Backend\Models\UserRole;
use System\Classes\SettingsManager;
use RAHA\BestFedGreeksUsers\Models\User as StudentUser;

use RAHA\BestFedGreeksUsers\Utility\add_houses_admin;
use Raha\BestFedGreeksUsers\Models\House;
use Raha\BestFedGreeksUsers\Models\HouseLocation;
use RAHA\BestFedGreeksUsers\Models\Comment;
use RAHA\BestFedGreeksUsers\Models\MealPlan;
use RAHA\BestFedGreeksUsers\Models\MealPlanRepeat;
use RAHA\BestFedGreeksUsers\Models\MealPlanSummaryEmail;
use RAHA\BestFedGreeksUsers\Models\ChefRatings;
use RAHA\BestFedGreeksUsers\Models\MealRatings;
use RAHA\BestFedGreeksUsers\Models\PushNotification;
use Raha\BFGMM\Controllers\MenuBuilder;
use RAHA\BFGMM\Models\Configurations;
use RAHA\BFGMM\Models\Checklist;
use RAHA\BFGMM\Models\ChecklistSetup;
use RAHA\BFGMM\Models\MenuDish;
use RAHA\BFGMM\Models\MenuDishApprovalHistory;

function pp($data) {
    echo "<pre>".print_r($data,true)."</pre>";exit;
}

class Dashboard extends Controller
{
    public $requiredPermissions = ['raha.bfg_menu_management.dashboard_access'];
    protected $_houses = [];

    public function index() {
        $dir = dirname(dirname(__FILE__));
        $this->addCss('/plugins/raha/bfgmm/assets/semantic/dist/semantic.min.css');
        $this->addCss('/plugins/raha/bfgmm/assets/dashboard.css?mtime=' . filemtime($dir . '/assets/dashboard.css'));

    	
    	$this->addJs('/plugins/raha/bfgmm/assets/semantic/dist/semantic.min.js');
    	$this->addJs('/plugins/raha/bfgmm/assets/dashboard.js?mtime=' . filemtime($dir . '/assets/dashboard.js'));

        $user = $this->user;
        $super_chef = $user->hasAccess('raha.bfg_menu_management.menu_builder_admin');

        $announcements = $this->getAnnouncements();
        $rich_editor = null;
        if($super_chef) {
            $form_field = new \Backend\Classes\FormField('announcements', 'Announcements');
            $form_field->value = strpos($announcements, "<p>") === false ? str_replace("\n", '<br/>', $announcements) : $announcements;
            // Needed so it doesn't error out!
            $mock_model = new \stdClass();
            $mock_model->exists = false;
            $rich_editor = new \Backend\FormWidgets\RichEditor($this, $form_field, [
                'model'=>$mock_model,
                'toolbarButtons'=>'align|color|fontFamily|fontSize|insertLink|fullscreen'
            ]);

            $this->_houses = House::get();
        }
        else {
            $this->_houses = $user->houses;
        }

        if($this->_houses->count() == 0) {
            return \Twig::parse($this->makePartial('dashboard_no_access', [
            ]));
        }

        $distinct_bfg_house_locations = [];
        foreach($this->_houses as $house) {
            if($house->bfg_house_location_id) {
                $distinct_bfg_house_locations[$house->bfg_house_location_id] = true;
            }
        }

        $house_locations = HouseLocation::whereIn('id', array_keys($distinct_bfg_house_locations))
        ->orderBy('id')
        ->get()->toArray();

        $input = \Input::all();
        $bfg_house_location_id = array_key_exists('bfg_house_location_id', $input) ? $input['bfg_house_location_id'] : (count($house_locations) > 0 ? $house_locations[0]['id'] : 0);

        $all_houses = $this->_houses;
        $houses = collect([]);
        foreach($all_houses as $house) {
            if($house->bfg_house_location_id == $bfg_house_location_id) {
                $houses->push($house);
            }
        }

        $this->_houses = $houses;

        $this->pageTitle = 'Dashboard';

        $is_monday = date('w') == 1;
        $monday_str = ($is_monday ? 'this monday' : 'last monday');

        return \Twig::parse($this->makePartial('dashboard', [ // This allows using PHP directly instead of twig
            'richEditorField'=>$rich_editor ? $rich_editor : null,
            'config'=>[ // Not data, just configurations
                'menu_builder_url'=>\Backend::url('raha/bfgmm/menubuilder/index'),
                'menu_print_url'=>\Backend::url('raha/bfgmm/menubuilder/print'),
                'house_locations'=>$house_locations,
                'bfg_house_location_id'=>$bfg_house_location_id,
                'super_chef'=>$super_chef,
                'settings'=>[
                    'menu_cutoff_enabled'=>Configurations::cutoffEnabled(),
                    'enable_push_notifications'=>Configurations::enablePushNotifications(),
                    'late_plate_email_system_enabled'=>Configurations::latePlateEmailSystemEnabled()
                ]
            ]
        ]),[ // This array is twig variables
            'super_chef'=>$super_chef,
            'user'=>$user,
            'house_locations'=>$house_locations,
            'bfg_house_location_id'=>$bfg_house_location_id,
            'announcements'=>$announcements,
            'this_weeks_date_range'=>date('m/d/Y', strtotime($monday_str)) . ' to ' . date('m/d/Y', strtotime('+6 days', strtotime($monday_str))),
            'houses'=>$this->_houses->toArray(),
            'house_menu_weeks_with_status'=>$this->getHouseMenuWeeksWithStatus(),
            'house_meal_plans_summary'=>$this->getHouseMealPlansSummary(),
            'check_list_items'=>$this->getChecklistItems()
        ]);
    }

    public function onSaveSettings() {
        $user = $this->user;
        $menu_builder_admin = $user->hasAccess('raha.bfg_menu_management.menu_builder_admin');
        $input = \Input::all();

        if(!$menu_builder_admin) {
            return [
                'success'=>false
            ];
        }

        $enable_menu_cutoff = $input['enable_menu_cutoff'];
        $enable_push_notifications = array_key_exists('enable_push_notifications', $input) ? $input['enable_push_notifications'] : true;
        $enable_late_plate_email_system = array_key_exists('enable_late_plate_email_system', $input) ? $input['enable_late_plate_email_system'] : true;

        Configurations::updateOrCreate([
            'key'=>'enable_menu_cutoff'
        ], [
            'value'=>$enable_menu_cutoff
        ]);

        Configurations::enablePushNotifications($enable_push_notifications);

        Configurations::updateOrCreate([
            'key'=>'enable_late_plate_email_system'
        ], [
            'value'=>$enable_late_plate_email_system
        ]);

        Configurations::updateOrCreate([
            'key'=>'chef_push_chat_notification_start_time'
        ], [
            'value'=>!empty($input['chef_push_chat_notification_start_time']) ? $input['chef_push_chat_notification_start_time'] : '09:00'
        ]);

        Configurations::updateOrCreate([
            'key'=>'chef_push_chat_notification_end_time'
        ], [
            'value'=>!empty($input['chef_push_chat_notification_end_time']) ? $input['chef_push_chat_notification_end_time'] : '17:00'
        ]);

        return [
            'success'=>true
        ];
    }

    public function onLoadHouseSettings() {
        $user = $this->user;
        $menu_builder_admin = $user->hasAccess('raha.bfg_menu_management.menu_builder_admin');
        $input = \Input::all();
        $bfg_house_location_id = array_key_exists('bfg_house_location_id', $input) ? intval($input['bfg_house_location_id']) : 0;

        if(!$menu_builder_admin) {
            return [
                'success'=>false
            ];
        }

        $house_id = $input['bfg_house_id'];

        $role_ids = UserRole::whereIn('code', ['super-chef', 'chef'])->pluck('id');
        $chefs = User::whereIn('role_id', $role_ids)
            ->selectRaw('id, CONCAT(first_name, " ", last_name) as name')
            ->orderBy('name')
            ->get()
            ->toArray();

        $houses_query = House::query()->
        where('bfg_house_location_id', $bfg_house_location_id)->
        select(['id', 'name']);

        if($house_id) {
            $houses_query->where('id', '!=', $house_id);
        }

        $houses = $houses_query->get()->toArray();
        $house_locations = HouseLocation::query()->select(['id', 'name'])->get()->toArray();

        $response = [
            'success'=>true,
            'chef_user_id'=>0,
            'parent_bfg_house_id'=>0,
            'bfg_house_location_id'=>0,
            'other_chef_user_ids'=>[],
            'access_code'=>'',
            'live_out_access_code'=>'',
            'enable_meal_plan_signup_emails'=>0,
            'enable_meal_plan_signup'=>0,
            'enable_meal_repeats'=>1,

            'enable_chat_notification'=>0,
            'enable_menu_denied_notification'=>1,
            'enable_signup_cutoff_notification'=>1,
            'enable_menu_deadline_notification'=>1,
            'enable_budget_deadline_notification'=>1,
            'enable_signup_reminder_notification'=>1,

            'disable_meal_ratings'=>0,
            'disable_chef_ratings'=>0,
            'disable_requests_comments'=>0,
            'disable_meal_likes'=>1,
            'disable_chat'=>0,
            'disable_chat_interactions'=>1,

            'checklist_setup_items' => [],

            'bring_guest_for_brunch'=>0,
            'meal_service_days'=>'',
            'house_name'=>'',
            'max_users'=>0,
            'max_live_out_meals_per_week'=>0,
            'test_user_email'=>'',
            'test_user_pass'=>'',
            'chefs'=>$chefs,
            'houses'=>$houses,
            'house_locations'=>$house_locations,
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
                'access_code'=>$house->access_code,
                'live_out_access_code'=>$house->live_out_access_code,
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

                'disable_meal_ratings'=>boolval($house->disableMealRatings()),
                'disable_chef_ratings'=>boolval($house->disableChefRatings()),
                'disable_requests_comments'=>boolval($house->disableRequestsComments()),
                'disable_meal_likes'=>boolval($house->disableMealLikes()),
                'disable_chat'=>boolval($house->disableChat()),
                'disable_chat_interactions'=>boolval($house->disableChatInteractions()),

                'checklist_setup_items'=>$house->getChecklistSetupItems(),

                'meal_service_days'=>$house->getMealPlanServiceAvailability(),
                'house_name'=>$house->name,
                'max_users'=>$house->max_users,
                'max_live_out_meals_per_week'=>$house->max_live_out_meals_per_week,
                'test_user_email'=>$house->test_user_email,
                'test_user_pass'=>$house->test_user_pass
            ]);
        }

        return $response;
    }

    public function onDeactivateHouse() {
        $user = $this->user;
        $menu_builder_admin = $user->hasAccess('raha.bfg_menu_management.menu_builder_admin');

        if(!$menu_builder_admin) {
            return [
                'success'=>false
            ];
        }

        $input = \Input::all();
        $house_id = $input['bfg_house_id'];
        $house = House::findOrFail($house_id);

        $users = $house->user()->get();
        foreach($users as $user) {
            $user->delete();
        }

        $house->delete();

        return [
            'success'=>true,
            'message'=>'Successfully deactivated house. Reloading now'
        ];
    }

    public function onSaveHouseSettings() {
        $user = $this->user;
        $menu_builder_admin = $user->hasAccess('raha.bfg_menu_management.menu_builder_admin');
        $input = \Input::all();
        $parent_house_id = array_key_exists('parent_bfg_house_id', $input) ? intval($input['parent_bfg_house_id']) : 0;
        $bfg_house_location_id = array_key_exists('bfg_house_location_id', $input) ? intval($input['bfg_house_location_id']) : 0;
        $enable_meal_repeats = array_key_exists('enable_meal_repeats', $input) ? !!$input['enable_meal_repeats'] : 1;

        if(!$menu_builder_admin) {
            return [
                'success'=>false
            ];
        }

        $house_id = $input['bfg_house_id'];

        $invalid_input_message = '';

        if(!array_key_exists('house_name', $input) || !$input['house_name']) {
            $invalid_input_message = 'Must enter a name';
        }

        if((!array_key_exists('chef_user_id', $input) || !$input['chef_user_id']) && !$parent_house_id) {
            $invalid_input_message = 'Must select a chef';
        }

        if((!array_key_exists('meal_plan_availability', $input) || !$input['meal_plan_availability']) && !$parent_house_id) {
            $invalid_input_message = 'Must have meal plan service setup.';
        }

        if(!$bfg_house_location_id) {
            $invalid_input_message = 'Must select a location';
        }

        $meal_plan_service = json_decode($input['meal_plan_availability'], true);
        $checklist_setup_items = json_decode($input['checklist_setup_items'], true);
        $has_atleast_one = false;

        foreach($meal_plan_service as $day=>$services) {
            $meal_types = array_keys($services);
            $has_atleast_one = $has_atleast_one || $meal_types;  
        }

        if(!$has_atleast_one && !$parent_house_id) {
            $invalid_input_message = 'Must have meal plan service setup with at least one service day';
        }

        if($invalid_input_message) {
            return [
                'success'=>false,
                'message'=>$invalid_input_message
            ];
        }

        $parent_house = false;
        if($parent_house_id) {
            $parent_house = House::find($parent_house_id);
            $input['chef_user_id'] = $parent_house->chef_user_id;
            $input['chef_user_ids'] = $parent_house->chefs()->pluck('id')->toArray();
            $input['bring_guest_for_brunch'] = $parent_house->bring_guest_for_brunch;
            $input['enable_meal_plan_signup_emails'] = $parent_house->enable_meal_plan_signup_emails;
        }

        $new_house = false;
        // This is truthy if some value other than empty string or null is passed
        if($house_id) {
            $house = House::find($house_id);
        }
        else {
            $new_house = true;
            $house = House::create([
                'has_meal_plan_signup'=> 1,
                'mail_domain'=>'ku.edu',  // Default for now, eventually have it set
                'access_code'=>$this->generateAccessCode()
            ]);
        }


        $existing_cs_item_ids = [0];
        if($checklist_setup_items) {
            foreach($checklist_setup_items as $checklist_setup_item) {
                if(!empty($checklist_setup_item['id'])) {
                    $existing_cs_item_ids[] = $checklist_setup_item['id'];

                    $setup_item = ChecklistSetup::find($checklist_setup_item['id']);
                    $setup_item->type = $checklist_setup_item['type'];
                    $setup_item->display = ChecklistSetup::typeToDisplay($checklist_setup_item['type']);
                    $setup_item->frequency_type = 'weekly';
                    $setup_item->day_of_week = $checklist_setup_item['day_of_week'];
                    $setup_item->time_of_day = $checklist_setup_item['time_of_day'];

                    $setup_item->save();
                }
                else {
                    $setup_item = ChecklistSetup::create([
                        'bfg_house_id'=>$house->getKey(),
                        'type'=>$checklist_setup_item['type'],
                        'display'=>ChecklistSetup::typeToDisplay($checklist_setup_item['type']),
                        'frequency_type'=>'weekly',
                        'day_of_week'=>$checklist_setup_item['day_of_week'],
                        'time_of_day'=>$checklist_setup_item['time_of_day']
                    ]);

                    $existing_cs_item_ids[] = $setup_item->getKey();
                }
            }
        }

        ChecklistSetup::where('bfg_house_id', $house->getKey())
        ->whereNotIn('id', $existing_cs_item_ids)
        ->delete();

        if($bfg_house_location_id) {
            $house->bfg_house_location_id = $bfg_house_location_id;
        }
        else {
            $house->bfg_house_location_id = 0;
        }

        if($house_id) {
            // Clear our meal repeats if the case
            if($house->enable_meal_repeats && !$enable_meal_repeats) {
                $house_user_ids = $house->user()->pluck('id');

                $meal_plan_repeat_query = MealPlanRepeat::query();
                $meal_plan_repeat_query->whereIn('user_id', $house_user_ids);
                $meal_plan_repeat_query->delete();
            }
        }

        $house->enable_meal_repeats = $enable_meal_repeats ? 1 : 0;

        if(!$house->live_out_access_code) {
            $house->live_out_access_code = $this->generateLiveOutAccessCode();
        }

        if($parent_house) {
            $house->parent_bfg_house_id = $parent_house->id;
        }
        else {
            $house->parent_bfg_house_id = 0;
        }

        $house->chefs()->detach();

        $primary_chef_user_id = $input['chef_user_id'];
        if($primary_chef_user_id) {
            $chef_user = User::findOrFail($primary_chef_user_id);

            $house->chefs()->attach($chef_user);

            $house->chef_user_id = $chef_user->id;
            $house->chef_name = $chef_user->first_name . ' ' . $chef_user->last_name;
            $house->chef_email = $chef_user->email;
        }

        if(array_key_exists('chef_user_ids', $input) && $input['chef_user_ids']) {
            $chef_user_ids = is_array($input['chef_user_ids']) ? $input['chef_user_ids'] : explode(',', $input['chef_user_ids']);
            foreach($chef_user_ids as $chef_user_id) {
                if($primary_chef_user_id == $chef_user_id) continue;
          
                $chef_user = User::findOrFail($chef_user_id);

                $house->chefs()->attach($chef_user);
            }
        }

        if($parent_house && $new_house) {
            $house->copyOptions($parent_house);
        }
        else {
            $house->setMealPlanAvailability(json_decode($input['meal_plan_availability'],true));
        }

        $house->name = $input['house_name'];

        if(array_key_exists('max_users', $input)) {
            $house->max_users = $input['max_users'];
        }

        if(array_key_exists('max_live_out_meals_per_week', $input)) {
            $house->max_live_out_meals_per_week = $input['max_live_out_meals_per_week'];
        }

        //$house->mail_domain = $input['mail_domain'];
        $house->bring_guest_for_brunch = intval($input['bring_guest_for_brunch']) ? 1 : 0;
        $house->send_email = intval($input['enable_meal_plan_signup_emails']) ? 1 : 0;

        if(array_key_exists('enable_chat_notification', $input)) {
            $house->enableChatNotification($input['enable_chat_notification'] ? true : false);
        }

        if(array_key_exists('enable_menu_denied_notification', $input)) {
            $house->enableMenuDeniedNotification($input['enable_menu_denied_notification'] ? true : false);
        }

        if(array_key_exists('enable_signup_cutoff_notification', $input)) {
            $house->enableSignupCutoffNotification($input['enable_signup_cutoff_notification'] ? true : false);
        }

        if(array_key_exists('enable_menu_deadline_notification', $input)) {
            $house->enableMenuDeadlineNotification($input['enable_menu_deadline_notification'] ? true : false);
        }

        if(array_key_exists('enable_budget_deadline_notification', $input)) {
            $house->enableBudgetDeadlineNotification($input['enable_budget_deadline_notification'] ? true : false);
        }

        if(array_key_exists('enable_signup_reminder_notification', $input)) {
            $house->enableSignupReminderNotification($input['enable_signup_reminder_notification'] ? true : false);
        }

        $house->disableMealRatings(isset($input['disable_meal_ratings']) ? boolval($input['disable_meal_ratings']) : false);
        $house->disableChefRatings(isset($input['disable_chef_ratings']) ? boolval($input['disable_chef_ratings']) : false);
        $house->disableRequestsComments(isset($input['disable_requests_comments']) ? boolval($input['disable_requests_comments']) : false);
        $house->disableMealLikes(isset($input['disable_meal_likes']) ? boolval($input['disable_meal_likes']) : true);
        $house->disableChat(isset($input['disable_chat']) ? boolval($input['disable_chat']) : false);
        $house->disableChatInteractions(isset($input['disable_chat_interactions']) ? boolval($input['disable_chat_interactions']) : false);

        if(!$house->test_user_id) {
            $student_test_email = strtolower(str_replace(' ', '', $house->name)) . uniqid() . '@test.tmp';
            $test_student = StudentUser::where('email', $student_test_email)->first();

            if($test_student) {
                $house->test_user_id = $test_student->id;
                $house->test_user_email = $test_student->email;
                $house->test_user_pass = 12345; // Assume this was the password
            }
            else {
                $test_student = StudentUser::create([
                    'name'=>$house->name . ' Testing User',
                    'email'=>$student_test_email,
                    'username'=>$student_test_email,
                    'password'=>'12345',
                    'password_confirmation'=>'12345',
                    'bfg_house_id'=>$house->id,
                    'is_activated'=>1,
                    'activated_at'=>date('Y-m-d H:i:s')
                ]);
                $test_student->is_activated = 1;
                $test_student->activated_at = date('Y-m-d H:i:s');
                $test_student->save();

                $house->test_user_id = $test_student->id;
                $house->test_user_email = $test_student->email;
                $house->test_user_pass = 12345; // Assume this was the password
            }
        }

        $house->save();

        $this->clearInvalidHouseMealPlans($house);

        $child_houses = House::where('parent_bfg_house_id', $house->id)->get();
        foreach($child_houses as $child_house) {
            $child_house->chefs()->detach();

            if($house->chef_user_id) {
                $chef_user = User::findOrFail($house->chef_user_id);

                $child_house->chefs()->attach($chef_user);

                $child_house->chef_user_id = $chef_user->id;
                $child_house->chef_name = $chef_user->first_name . ' ' . $chef_user->last_name;
                $child_house->chef_email = $chef_user->email;
            }

            $parent_chefs = $house->chefs()->pluck('id')->toArray();
            if($parent_chefs) {
                $chef_user_ids = $parent_chefs;
                foreach($chef_user_ids as $chef_user_id) {
                    if($house->chef_user_id == $chef_user_id) continue;

                    $chef_user = User::findOrFail($chef_user_id);

                    $child_house->chefs()->attach($chef_user);
                }
            }

            $child_house->bring_guest_for_brunch = $house->bring_guest_for_brunch;
            $child_house->send_email = $house->send_email;

            $child_house->save();

            $this->clearInvalidHouseMealPlans($child_house);
        }

        return [
            'success'=>true
        ];
    }

    protected function clearInvalidHouseMealPlans($house) {
        $service_availability = $house->getMealPlanServiceAvailability();

        $house_user_ids = $house->user()->pluck('id');

        $meal_plans_query = MealPlan::query();
        $meal_plans_query->whereIn('user_id', $house_user_ids);
        $meal_plans_query->where('sent', 0);
        $meal_plans = $meal_plans_query->get();

        $meal_plan_repeat_query = MealPlanRepeat::query();
        $meal_plan_repeat_query->whereIn('user_id', $house_user_ids);
        $meal_plan_repeats = $meal_plan_repeat_query->get();

        foreach($meal_plan_repeats as $meal_plan_repeat) {
            $delete = false;

            $my_key = $meal_plan_repeat->time_type . '.' . $meal_plan_repeat->type . '.enabled';
            if(!array_get($service_availability, $my_key, false)) {
                $delete = true;
            }

            // Simple checks first
            if(!$delete) {
                $my_config = array_get($service_availability, $meal_plan_repeat->time_type . '.' . $meal_plan_repeat->type);
                $time_slots_str = array_get($my_config, 'signup_slots', '');

                if($time_slots_str) {
                    $time_slots = array_map(function($a) {
                        return $a . ':00';
                    }, explode(',', $time_slots_str));

                    $delete = !in_array($meal_plan_repeat->time_slot, $time_slots);
                }
                elseif($meal_plan_repeat->time_slot != '00:00:00') {
                    $meal_plan_repeat->time_slot = '00:00:00';
                    $meal_plan_repeat->save();
                }
            }

            if($delete) {
                $meal_plan_repeat->delete();
            }
        }

        foreach($meal_plans as $meal_plan) {
            $day_of_week = strtolower(date('l', strtotime($meal_plan->date)));

            $delete = false;
            $my_key = $day_of_week . '.' . $meal_plan->type . '.enabled';
            if(!array_get($service_availability, $my_key, false)) {
                $delete = true;
            }

            // Simple checks first
            if(!$delete) {
                $my_config = array_get($service_availability, $day_of_week . '.' . $meal_plan->type);
                $time_slots_str = array_get($my_config, 'signup_slots', '');

                if($time_slots_str) {
                    $time_slots = array_map(function($a) {
                        return $a . ':00';
                    }, explode(',', $time_slots_str));

                    $delete = !in_array($meal_plan->time_slot, $time_slots);
                }
                elseif($meal_plan->time_slot != '00:00:00') {
                    $meal_plan->time_slot = '00:00:00';
                    $meal_plan->save();
                }
            }

            if($delete) {
                $meal_plan->delete();
            }
        }
    }

    public function onLoadHouseRoster() {
        $user = $this->user;
        $inputs = [];

        if(!$inputs) {
            $inputs = \Input::all();
        }

        $house_id = array_get($inputs, 'bfg_house_id');
        if(!$this->userApartOfHouse($user, $house_id)) {
            throw new \Exception('Unable to submit menu for house');
        }

        $house = House::find($house_id);
        $house_user_ids = $house->user->pluck('id')->all();

        return [
            'success'=>true,
            'users'=>$house->user()->where('is_activated', 1)->orderBy('name')->get()->toArray(),
            'test_user_id'=>$house->test_user_id,
            'test_user_email'=>$house->test_user_email,
            'test_user_pass'=>$house->test_user_pass
        ];
    }

    public function onLoadRatingsSummary() {
        $user = $this->user;
        $inputs = [];

        if(!$inputs) {
            $inputs = \Input::all();
        }

        $house_id = array_get($inputs, 'bfg_house_id');
        if(!$this->userApartOfHouse($user, $house_id)) {
            throw new \Exception('Unable to load ratings for house');
        }

        $view_users = $user->hasAccess('raha.bfg_menu_management.view_comments_and_rating_users');

        $house = House::find($house_id);
        $meal_ratings = [];
        $chef_ratings = [];

        $meal_types = $house->getMealTypesOffered();

        $chef_ratings = ChefRatings::with('user')->where('bfg_house_id', $house_id)->orderBy('created_at', 'DESC')->get()
        ->map(function($a) use ($view_users) {
            $new_arr = $a->toArray();
            $new_arr['user'] = $view_users && $a['user'] ? $a['user']->name : 'N/A';
            return $new_arr;
        });
        $meal_ratings = MealRatings::with('user')->where('bfg_house_id', $house_id)->orderBy('created_at', 'DESC')->get();

        $meal_ratings_grouped = $meal_ratings->groupBy('meal_type');
        $meal_ratings_by_type = [];

        foreach($meal_types as $meal_type) {
            $meal_type_ratings = $meal_ratings_grouped->has($meal_type) ? $meal_ratings_grouped[$meal_type] : collect([]);

            $meal_type_ratings = $meal_type_ratings->map(function($a) use ($view_users) {
                $new_arr = $a->toArray();
                $new_arr['meal_date'] = date('m/d/Y', strtotime($a['meal_date']));
                $new_arr['user'] = $view_users && $a['user'] ? $a['user']->name : 'N/A';
                return $new_arr;
            });

            $total_meal_ratings = $meal_type_ratings->count();
            $total = $total_meal_ratings > 0 ? round(array_sum($meal_type_ratings->pluck('score')->toArray()) / $total_meal_ratings, 2) : 0;
            $total_possible = $total_meal_ratings * 5;

            $meal_ratings_by_type[] = [
                'meal_type'=>$meal_type,
                'score'=>$total_meal_ratings > 0 ? $total . '/5 (' . number_format(($total / 5) * 100, 2) . '%)'  : 'N/A',
                'total'=>$total_meal_ratings,
                'details'=>$meal_type_ratings
            ];
        }

        $total_chef_ratings = $chef_ratings->count();
        $total = $total_chef_ratings > 0 ? round(array_sum($chef_ratings->pluck('score')->toArray()) / $total_chef_ratings, 2) : 0;
        $total_possible = $total_chef_ratings * 5;

        $requests = Comment::with('user')->where('bfg_house_id', $house_id)->orderBy('created_at', 'DESC')->get()->map(function($a) use ($view_users) {
            $new_arr = $a->toArray();
            $new_arr['created_at_formatted'] = date('m/d/y', strtotime($a['created_at']));
            $new_arr['user'] = $view_users && $a['user'] ? $a['user']->name : 'N/A';
            return $new_arr;
        });
        $request_total = $requests->count();

        return [
            'success'=>true,
            'meal_ratings_by_type'=>$meal_ratings_by_type,
            'chef_ratings'=>[
                'score'=>$total_chef_ratings > 0 ? $total . '/5 (' . number_format(($total / 5) * 100, 2) . '%)'  : 'N/A',
                'total'=>$total_chef_ratings,
                'details'=>$chef_ratings
            ],
            'requests'=>[
                'total'=>$request_total,
                'requests'=>$requests
            ]
        ];
    }

    protected function generateAccessCode($try=0) {
        $access_code = strtoupper($this->generateRandomString(6));

        $house = House::where('access_code', $access_code)->first();
        if($try > 3) {
            throw new \Exception('Cannot generate a random access code');
        }
        elseif($house) {
            $access_code = $this->generateAccessCode($try + 1);
        }

        return $access_code;
    }

    protected function generateLiveOutAccessCode($try=0) {
        $access_code = strtoupper($this->generateRandomString(6));

        $house = House::where('live_out_access_code', $access_code)->first();
        if($try > 3) {
            throw new \Exception('Cannot generate a random access code');
        }
        elseif($house) {
            $access_code = $this->generateAccessCode($try + 1);
        }

        return $access_code;
    }

    protected function generateRandomString($length = 6) {
        $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $charactersLength = strlen($characters);
        $randomString = '';
        for ($i = 0; $i < $length; $i++) {
            $randomString .= $characters[rand(0, $charactersLength - 1)];
        }
        return $randomString;
    }

    public function onSaveChefAnnouncements() {
        $user = $this->user;

        $menu_builder_admin = $user->hasAccess('raha.bfg_menu_management.menu_builder_admin');
        $input = \Input::all();

        if(!$menu_builder_admin) {
            return [
                'success'=>false,
                'message'=>'Unable to save chef announcements'
            ];
        }

        Configurations::updateOrCreate([
            'key'=>'chef_announcements'
        ], [
            'value'=>$input['announcements']
        ]);

        return [
            'success'=>true
        ];
    }

    protected function getAnnouncements() {
        $cutoff_config = Configurations::where('key', 'chef_announcements')->first();
        return $cutoff_config ? $cutoff_config['value'] : '';
    }

    public function onLoadWeekMenuDetails() {
        $user = $this->user;

        $menu_builder_admin = $user->hasAccess('raha.bfg_menu_management.menu_builder_admin');
        $input = \Input::all();

        if(!array_key_exists('bfg_house_id', $input) || !array_key_exists('monday_of_week', $input)) {
            return [
                'success'=>false
            ];
        }

        $house_id = intval($input['bfg_house_id']);
        $monday_of_week = $input['monday_of_week'];

        if(!$this->userApartOfHouse($user, $house_id)) {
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
            'week_with_details'=>$week_with_details
        ];
    }

    public function onSaveChecklistItem() {
        $user = $this->user;
        $input = \Input::all();

        $checklist_setup_id = intval($input['checklist_setup_id']);

        $checklist_setup_item = ChecklistSetup::find($checklist_setup_id);

        $is_monday = date('w') == 1;
        $monday_str = ($is_monday ? 'this monday' : 'last monday');
        // For now we are always in the future when doing this.
        $date = date('Y-m-d', strtotime('+7 days', strtotime($monday_str)));
        $type = $input['type'];
        $frequency_type = 'weekly'; // Only weekly right now
        $completed = intval($input['completed']);

        if(!$this->userApartOfHouse($user, $checklist_setup_item->bfg_house_id)) {
            throw new \Exception('User is not apart of the house');
        }

        $checklist_item = Checklist::where('bfg_checklist_setup_id', $checklist_setup_item->getKey())
        ->first();

        $response = [
            'success'=>true
        ];
        // Only do normal logic on trying to complete.
        if($type == 'next_weeks_menu_submitted') {
            $houses = $user->houses;
            $house = House::find($checklist_setup_item->bfg_house_id);
            $this->_houses = [$house];

            $house_week_menu_status = $this->getHouseMenuWeeksWithStatus(1);
            $week = $house_week_menu_status[0]['weeks'][0];

            $response = $this->onSubmitWeeklyMenu([
                'bfg_house_id'=>$house->getKey(),
                'monday_of_week'=>$week['monday_of_week']
            ]);

            if($completed) {
                return $response;
            }
        }

        // Only create if completed
        if(!$checklist_item && $completed) {
            $checklist_item = Checklist::create([
                'bfg_checklist_setup_id'=>$checklist_setup_item->getKey(),
                'bfg_house_id'=>$checklist_setup_item->bfg_house_id,
                'backend_user_id'=>$user->id, // Assume user is chef of house. Right now relationship is one to one, once it can be many chefs this may need to change
                'date_for_item'=>$date,
                'frequency_type'=>$frequency_type,
                'type'=>$type
            ]);
        }

        if($completed) {
            $checklist_item->save();
        }
        elseif(!$completed && $checklist_item) {
            $checklist_item->delete();
        }

        return $response;
    }

    public function onSubmitWeeklyMenu($inputs=[]) {
        $user = $this->user;
        $menu_builder_admin = $user->hasAccess('raha.bfg_menu_management.menu_builder_admin');
        $success = false;
        $submitted = false;
        $message = '';

        if(!$inputs) {
            $inputs = \Input::all();
        }

        $bfg_house_id = array_get($inputs, 'bfg_house_id');
        if(!$this->userApartOfHouse($user, $bfg_house_id)) {
            throw new \Exception('Unable to submit menu for house');
        }

        $house = House::find($bfg_house_id);
        $this->_houses = [$house];

        $house_week_menu_status = $this->getHouseMenuWeeksWithStatus(4);

        $week = [];

        if(array_key_exists('monday_of_week', $inputs)) {
            $inputs['start_date'] = $inputs['monday_of_week'];
        }

        if(array_key_exists('start_date', $inputs)) {
            $start_date = date('Y-m-d', strtotime($inputs['start_date']));


            foreach($house_week_menu_status[0]['weeks'] as $week_menu_status) {            
                if($start_date == $week_menu_status['monday_of_week']) {
                    $week = $week_menu_status;
                    break;
                }
            }
        }

        if(!$week) {
            $week = $house_week_menu_status[0]['weeks'][0];
        }

        switch($week['menu_status']) {
            case 'In Progress':
                $message = 'Unable to submit. Your menu still requires some changes.';
            break;
            case 'Changes Needed': // We can assume that check list item has been cleared out because of rejection.
                $bfg_house_id = $house->id;
                $start = date('Y-m-d 00:00:00', strtotime($week['monday_of_week']));
                $end = date('Y-m-d 23:59:59', strtotime('+6 days', strtotime($week['monday_of_week'])));

                $menu_dishes = MenuDish::where('bfg_house_id', $bfg_house_id)
                ->whereBetween('date_time', [$start, $end])
                ->where('approved', 2)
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
                ->where('approved', 2)
                ->update([
                    'approved'=>0,
                    'approved_on'=>date('Y-m-d H:i:s'),
                    'approved_by'=>$this->user->id,
                    'approval_notes'=>''
                ]);

                $checklist_item = Checklist::create([
                    'backend_user_id'=>$house->chefs[0]->id,
                    'date_for_item'=>date('Y-m-d', strtotime($week['monday_of_week'])),
                    'frequency_type'=>'weekly',
                    'type'=>'next_weeks_menu_submitted'
                ]);
                $checklist_item->save();

                $submitted = true;
                $success = true;
                $message = 'Successfully submitted menu.';
            break;
            case 'Approved':
                $date = date('Y-m-d', strtotime($week['monday_of_week']));
                $checklist_item = Checklist::where('backend_user_id', $house->chefs[0]->id)
                ->where('date_for_item', $date)
                ->where('type', 'next_weeks_menu_submitted')
                ->where('frequency_type', 'weekly')
                ->first();

                if(!$checklist_item) {
                    $checklist_item = Checklist::create([
                        'backend_user_id'=>$house->chefs[0]->id,
                        'date_for_item'=>$date,
                        'frequency_type'=>'weekly',
                        'type'=>'next_weeks_menu_submitted'
                    ]);
                    $checklist_item->save();

                    $success = true;
                    $message = 'Menu has already been approved.';
                }
                else {
                    $success = true;
                    $message = 'Menu has already been approved and submitted.';
                }
            break;
            case 'Submitted':
                $message ='You have already submitted the menu.';
            break;
            case 'Can Submit':
                $checklist_setup_item = ChecklistSetup::where('bfg_house_id', $house->getKey())
                ->where('type', 'next_weeks_menu_submitted')
                ->first();

                if($checklist_setup_item) {
                    $checklist_item = Checklist::create([
                        'bfg_checklist_setup_id'=>$checklist_setup_item->getKey(),
                        'bfg_house_id'=>$house->getKey(),
                        'backend_user_id'=>$house->chef_user_id,
                        'date_for_item'=>date('Y-m-d', strtotime($week['monday_of_week'])),
                        'frequency_type'=>'weekly',
                        'type'=>'next_weeks_menu_submitted'
                    ]);
                    $checklist_item->save();
                }

                $submitted = true;
                $success = true;
                $message = 'Successfully submitted menu.';
            break;
            default:
                $message = 'Unknown status processed';
            break;
        }

        if($success) {
            $house_week_menu_status = $this->getHouseMenuWeeksWithStatus(4);

            if(array_key_exists('start_date', $inputs)) {
                $start_date = date('Y-m-d', strtotime($inputs['start_date']));


                foreach($house_week_menu_status[0]['weeks'] as $week_menu_status) {            
                    if($start_date == $week_menu_status['monday_of_week']) {
                        $week = $week_menu_status;
                        break;
                    }
                }
            }

            if(!$week) {
                $week = $house_week_menu_status[0]['weeks'][0];
            }

            if($submitted && $week) {
                $house = House::find($bfg_house_id);
                $chef_user_id = $house->chef_user_id;

                if($chef_user_id) {
                    $chef_user = \Backend\Models\User::find($chef_user_id);

                    if($chef_user) {
                        $to = \Config::get('app.contact_email');
                        $from = $chef_user->email;
                        $name = $chef_user->first_name . ' ' . $chef_user->last_name;

                        $params = [
                            'week'=>$week['display'],
                            'house'=>$house->name,
                            'chef'=>$name,
                            'backend_url'=>\Backend::url('raha/bfgmm/dashboard/index')
                        ];

                        // \Mail::send('raha.bestfedgreeksusers::mail.menu.submitted', $params, function($message) use ($name, $to, $from) {
                        //     $message->to($to);
                        //     $message->replyTo($from, $name);
                        // });
                    }
                }
            }
        }

        return [
            'success'=>$success,
            'message'=>$message,
            'submitted'=>$submitted,
            'menu_status'=>$week['menu_status'],
            'bfg_house_id'=>$bfg_house_id,
            'monday_of_week'=>$week['monday_of_week']
        ];
    }

    public function onLoadHouseMealPlanDetails() {
        $user = $this->user;
        $menu_builder_admin = $user->hasAccess('raha.bfg_menu_management.menu_builder_admin');
        $success = false;
        $submitted = false;
        $message = '';
        $inputs = [];

        if(!$inputs) {
            $inputs = \Input::all();
        }

        $house_id = array_get($inputs, 'bfg_house_id');
        if(!$this->userApartOfHouse($user, $house_id)) {
            throw new \Exception('Unable to submit menu for house');
        }

        $house = House::find($house_id);
        $house_user_ids = $house->user->pluck('id')->all();

        $meal_time = $inputs['meal_time'];
        $meal_datetime = $inputs['meal_datetime'];
        $meal_cutofftime = $inputs['meal_cutofftime'];

        $meal_plan_summary_email = MealPlanSummaryEmail::where('bfg_house_id', $house_id)
            ->where('type', $meal_time)
            ->where('cutoff_time', $meal_cutofftime)
            ->first();

        $count = 0;
        $users_w_meal_plans = [];
        $users_w_bring_guest = [];
        $users_w_repeats = [];
        $finalized = !!$meal_plan_summary_email;
        if($finalized) {
            $meal_plans = MealPlan::where('type', $meal_time)
            ->whereIn('user_id', $house_user_ids)
            ->where('cutoff_time', $meal_cutofftime)
            ->get();

            foreach($meal_plans as $meal_plan) {
                $users_w_meal_plans[] = $meal_plan->user_id;

                if($meal_plan['repeat']) {
                    $users_w_repeats[] = $meal_plan->user_id;
                }

                if($meal_plan['bring_guest']) {
                    $users_w_bring_guest[] = $meal_plan->user_id;
                }
            }
        }
        else {
            $meal_plans = MealPlan::where('type', $meal_time)
            ->whereIn('user_id', $house_user_ids)
            ->where('cutoff_time', $meal_cutofftime)
            ->get();

            foreach($meal_plans as $meal_plan) {
                $users_w_meal_plans[] = $meal_plan->user_id;

                if($meal_plan['bring_guest']) {
                    $users_w_bring_guest[] = $meal_plan->user_id;
                }
            }

            $meal_plan_repeats = MealPlanRepeat::where('type', $meal_time)
            ->whereIn('user_id', $house_user_ids)
            ->where('time_type', date('l', strtotime($meal_datetime)))
            ->get();

            foreach($meal_plan_repeats as $meal_plan_repeat) {
                $users_w_meal_plans[] = $meal_plan_repeat->user_id;
                $users_w_repeats[] = $meal_plan_repeat->user_id;

                if($meal_plan_repeat['bring_guest']) {
                    $users_w_bring_guest[] = $meal_plan_repeat->user_id;
                }
            }
        }

        $users = StudentUser::whereIn('id', $users_w_meal_plans)->orderBy('name')->get();

        $summary = [
            'allergies'=>0,
            'count'=>0,
            'guests'=>0,
            'repeats'=>0
        ];
        $user_records = [];
        foreach($users as $user) {
            if(in_array($user->id, $users_w_bring_guest)) {
                $summary['guests']++;
            }

            if(in_array($user->id, $users_w_repeats)) {
                $summary['repeats']++;
            }

            if(trim($user->allergies)) {
                $summary['allergies']++;
            }

            $summary['count']++;

            $user_records[] = [
                'name'=>$user->name . (in_array($user->id, $users_w_bring_guest) ? ' +1 Guest' : ''),
                'allergies'=>trim($user->allergies),
                'dietary_preferences'=>trim($user->dietary_preferences),
                'repeat'=>in_array($user->id, $users_w_repeats)
            ];
        }

        $users_w_meal_plans = array_unique($users_w_meal_plans);
        $users_w_bring_guest = array_unique($users_w_bring_guest);

        return [
            'success'=>true,
            'finalized'=>$finalized,
            'summary'=>$summary,
            'users'=>$user_records
        ];
    }

    public function onApproveWeeklyMenu($inputs=[]) {
        $user = $this->user;
        $menu_builder_admin = $user->hasAccess('raha.bfg_menu_management.menu_builder_admin');
        $success = false;
        $submitted = false;
        $message = '';

        if(!$inputs) {
            $inputs = \Input::all();
        }

        $bfg_house_id = array_get($inputs, 'bfg_house_id');
        if(!$menu_builder_admin) {
            throw new \Exception('Unable to approve menu for house');
        }

        $house = House::find($bfg_house_id);
        $this->_houses = [$house];

        $house_week_menu_status = $this->getHouseMenuWeeksWithStatus(1, $inputs['monday_of_week']);

        list($start_date, $end_date) = $this->getStartEndDateOfWeeks($house_week_menu_status[0]['weeks']);

        $start = date('Y-m-d 00:00:00', strtotime($start_date));
        $end = date('Y-m-d 23:59:59', strtotime($end_date));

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

        if($menu_dishes->count() == 0) {
            return [
                'success'=>false,
                'message'=>'Must have at least one menu dish added'
            ];
        }

        MenuDish::where('bfg_house_id', $bfg_house_id)
        ->whereBetween('date_time', [$start, $end])
        ->update([
            'approved'=>1,
            'approved_on'=>date('Y-m-d H:i:s'),
            'approved_by'=>$this->user->id,
            'approval_notes'=>''
        ]);

        $house_week_menu_status = $this->getHouseMenuWeeksWithStatus(1, $inputs['monday_of_week']);
        $week = $house_week_menu_status[0]['weeks'][0];

        $house = House::find($bfg_house_id);
        $chef_user_id = $house->chef_user_id;

        if($chef_user_id) {
            $chef_user = \Backend\Models\User::find($chef_user_id);

            if($chef_user) {
                $to = $chef_user->email;

                $params = [
                    'week'=>$week['display'],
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
            'success'=>true,
            'menu_status'=>$week['menu_status'],
            'message'=>'Successfully approved menu'
        ];
    }

    public function onDenyWeeklyMenu($inputs=[]) {
        $user = $this->user;
        $menu_builder_admin = $user->hasAccess('raha.bfg_menu_management.menu_builder_admin');
        $success = false;
        $submitted = false;
        $message = '';

        if(!$inputs) {
            $inputs = \Input::all();
        }

        $bfg_house_id = array_get($inputs, 'bfg_house_id');
        if(!$menu_builder_admin) {
            throw new \Exception('Unable to approve menu for house');
        }

        $reason = array_key_exists('reason', $inputs) ? $inputs['reason'] : '';
        $house = House::find($bfg_house_id);
        $this->_houses = [$house];

        $house_week_menu_status = $this->getHouseMenuWeeksWithStatus(1, $inputs['monday_of_week']);

        list($start_date, $end_date) = $this->getStartEndDateOfWeeks($house_week_menu_status[0]['weeks']);

        $start = date('Y-m-d 00:00:00', strtotime($start_date));
        $end = date('Y-m-d 23:59:59', strtotime($end_date));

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

        if($menu_dishes->count() == 0) {
            return [
                'success'=>false,
                'message'=>'Must have at least one menu dish added'
            ];
        }

        MenuDish::where('bfg_house_id', $bfg_house_id)
        ->whereBetween('date_time', [$start, $end])
        ->update([
            'approved'=>2,
            'approved_on'=>date('Y-m-d H:i:s'),
            'approved_by'=>$this->user->id,
            'approval_notes'=>$reason
        ]);

        $house_week_menu_status = $this->getHouseMenuWeeksWithStatus(1, $inputs['monday_of_week']);
        $week = $house_week_menu_status[0]['weeks'][0];

        MenuBuilder::clearWeeklyMenuSubmit(House::find($bfg_house_id), MenuBuilder::getMondayOfDate($inputs['monday_of_week']));

        $house = House::find($bfg_house_id);
        $chef_user_id = $house->chef_user_id;

        if($chef_user_id) {
            $chef_user = \Backend\Models\User::find($chef_user_id);

            if($chef_user) {
                $to = $chef_user->email;

                $params = [
                    'week'=>$week['display'],
                    'house'=>$house->name,
                    'backend_url'=>\Backend::url('raha/bfgmm/dashboard/index'),
                    'notes'=>$reason
                ];

                PushNotification::sendMenuDeniedNotification($house, $week['display']);

                // \Mail::send('raha.bestfedgreeksusers::mail.menu.changes-needed', $params, function($message) use ($to) {
                //     $message->to($to);
                // });
            }
        }

        return [
            'success'=>true,
            'menu_status'=>$week['menu_status'],
            'message'=>'Successfully denied menu'
        ];
    }

    protected function getHouseMenuWeeksWithStatus($num_weeks=4, $monday_of_week=false) {
        $houses = $this->_houses;

        $house_menu_weeks_with_status = [];
        foreach($houses as $house) {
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
        }

        return $house_menu_weeks_with_status;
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

    protected function getHouseMealPlansSummary() {
        $houses = $this->_houses;

        $house_meal_plans_with_status = [];
        foreach($houses as $house) {
            if(!$house->enable_meal_plan_signup) continue;
            $house_user_ids = $house->user->pluck('id')->all();
            $house_id = $house->id;
            $meal_times_offered = $house->getMealTimesOfferedTodayOrTomorrow();

            foreach($meal_times_offered as &$meal_time_offered) {
                $meal_plan_summary_email = MealPlanSummaryEmail::where('bfg_house_id', $house_id)
                ->where('type', $meal_time_offered['meal_time'])
                ->where('cutoff_time', $meal_time_offered['cutoff_datetime'])
                ->first();

                $count = 0;
                $finalized = !!$meal_plan_summary_email;
                if($meal_plan_summary_email) {
                    $meal_plans = MealPlan::where('type', $meal_time_offered['meal_time'])
                    ->whereIn('user_id', $house_user_ids)
                    ->where('cutoff_time', $meal_time_offered['cutoff_datetime'])
                    ->get();

                    foreach($meal_plans as $meal_plan) {
                        $count++;

                        if($meal_plan['bring_guest']) {
                            $count++;
                        }
                    }
                }
                else {
                    $meal_plans = MealPlan::where('type', $meal_time_offered['meal_time'])
                    ->whereIn('user_id', $house_user_ids)
                    ->where('cutoff_time', $meal_time_offered['cutoff_datetime'])
                    ->get();

                    foreach($meal_plans as $meal_plan) {
                        $count++;

                        if($meal_plan['bring_guest']) {
                            $count++;
                        }
                    }

                    $meal_plan_repeats = MealPlanRepeat::where('type', $meal_time_offered['meal_time'])
                    ->whereIn('user_id', $house_user_ids)
                    ->where('time_type', date('l', strtotime($meal_time_offered['meal_datetime'])))
                    ->get();

                    foreach($meal_plan_repeats as $meal_plan_repeat) {
                        $count++;

                        if($meal_plan_repeat['bring_guest']) {
                            $count++;
                        }
                    }
                }

                $meal_time_offered['finalized'] = strtotime('NOW') >= strtotime($meal_time_offered['cutoff_datetime']);
                $meal_time_offered['count'] = $count;
            }

            unset($meal_time_offered);

            $meal_times_offered_grouped = [];
            $todays_date = date('Y-m-d');
            foreach($meal_times_offered as &$meal_time_offered) {
                $date = date('Y-m-d', strtotime($meal_time_offered['meal_datetime']));
                $meal_time_offered['meal_datetime_formatted'] = date('m/d/Y', strtotime($date));

                if(!array_key_exists($date, $meal_times_offered_grouped)) {
                    $meal_times_offered_grouped[$date] = [
                        'display' => ($date == $todays_date ? 'Today ' : 'Tomorrow ') . date('m/d/Y', strtotime($date)),
                        'meal_times'=>[]
                    ];
                }

                $meal_times_offered_grouped[$date]['meal_times'][] = $meal_time_offered;
            }

            unset($meal_time_offered);

            uksort($meal_times_offered_grouped, function($a, $b) {
                return strtotime($a) < strtotime($b) ? -1 : 1;
            });

            $house_meal_plans_with_status[] = [
                'name'=>$house->name,
                'id'=>$house->id,
                'meal_plans'=>$meal_times_offered,
                'meal_plans_grouped'=>$meal_times_offered_grouped
            ];
        }

        return $house_meal_plans_with_status;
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

    protected function getChecklistItems() {
        $user = $this->user;

        $checklist_setup_items_by_house = [];
        $houses = House::where('chef_user_id', $user->getKey())
        ->get();

        foreach($houses as $house) {
            $items = $house->getChecklistSetupItems($user);
            $checklist_setup_items_by_house[] = [
                'house' => $house->name,
                'items' => $items
            ];
        }

        return $checklist_setup_items_by_house;
    }
}