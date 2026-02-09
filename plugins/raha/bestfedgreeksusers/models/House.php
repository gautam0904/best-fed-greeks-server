<?php namespace RAHA\BestFedGreeksUsers\Models;

use RAHA\BFGMM\Models\Checklist;
use RAHA\BFGMM\Models\ChecklistSetup;
use Model;

/**
 * House Model
 */
class House extends Model
{
    use \October\Rain\Database\Traits\SoftDelete;

    protected $dates = ['deleted_at'];

    protected $_options_decoded = NULL;
    /**
     * @var string The database table used by the model.
     */
    public $table = 'bfg_houses';

    /**
     * @var array Guarded fields
     */
    protected $guarded = ['bfg_house_id'];

    /**
     * @var array Fillable fields
     */
    protected $fillable = [];

    public $timestamps = false;

    /**
     * @var array Relations
     */
    public $hasOne = [];
    public $hasMany = [
        'user'=>['RAHA\BestFedGreeksUsers\Models\User', 'key'=>'bfg_house_id'],
        'checklist_setups'=>['RAHA\BFGMM\Models\ChecklistSetup', 'key'=>'bfg_house_id']
    ];
    public $hasManyThrough = [
        // This relationship hasn't been tested
        // 'meal_plan_repeat'=>[
        //     'RAHA\BestFedGreeksUsers\Models\MealPlanRepeat',
        //     'through'=>'RAHA\BestFedGreeksUsers\Model\User'
        // ]
    ];
    public $belongsTo = [];
    public $belongsToMany = [
        'chefs'=>[
            'Backend\Models\User',
            'table'=>'bfg_backend_user_houses',
            'key'=>'bfg_house_id',
            'otherKey'=>'backend_user_id'
        ]
    ];
    public $morphTo = [];
    public $morphOne = [];
    public $morphMany = [];
    public $attachOne = [];
    public $attachMany = [];

    public function hasMealServiceOnDate($date) {
        $day_of_week = strtolower(date('l', strtotime($date)));
        $availability = $this->getMealPlanServiceAvailability();

        return array_key_exists($day_of_week, $availability) && count(array_keys($availability[$day_of_week])) > 0;
    }

    public function getDaysOfWeekOfferingMealService() {
        $options = $this->getOptions();
        return array_keys($options['meal_plan_availability']);
    }

    public function getMealTypesOfferedOnDayOfWeek($day_of_week) {
        $options = $this->getOptions();
        return array_key_exists($day_of_week, $options['meal_plan_availability']) ? array_keys($options['meal_plan_availability'][$day_of_week]) : [];
    }

    public function hasTimeSlotsEnabledForDate($date, $meal_type) {
        $day_of_week = strtolower(date('l', strtotime($date)));
        $options = $this->getOptions();

        return array_get($options, 'meal_plan_availability.' . $day_of_week . '.' . ucfirst($meal_type) . '.has_signup_slots', false);
    }

    public function getChecklistSetupItems() {
        $is_monday = date('w') == 1;
        $monday_str = ($is_monday ? 'this monday' : 'last monday');
        $date = date('Y-m-d', strtotime('+7 days', strtotime($monday_str)));

        $checklist_items = Checklist::where('bfg_house_id', $this->id)
            ->where('date_for_item', $date)
            ->where('frequency_type', 'weekly')
            ->whereIn('type', [
                'next_weeks_menu_submitted',
                'next_weeks_budget',
                'next_weeks_food_order'
            ])
            ->get()
            ->keyBy('bfg_checklist_setup_id');

        $items = ChecklistSetup::query()
        ->where('bfg_house_id', $this->id)
        ->get()
        ->map(function($item) use ($checklist_items) {
            $due_display = ucwords($item['day_of_week']) . ' ' . date('g A', strtotime($item['time_of_day']));
            $item['due_display'] = $due_display;

            if($checklist_items->has($item['id'])) {
                $item['completed'] = true;
            }
            else {
                $item['completed'] = false;
            }

            return $item;
        });
        
        return $items->toArray();
    }

    public function getTimeSlotsForDate($date, $meal_type) {
        $time_slot_value_displays = [];
        if($this->hasTimeSlotsEnabledForDate($date, $meal_type)) {
            $options = $this->getOptions();
            $day_of_week = strtolower(date('l', strtotime($date)));
            $time_slots_str = array_get($options, 'meal_plan_availability.' . $day_of_week . '.' . ucfirst($meal_type) . '.signup_slots', '');
            $time_slots = explode(',', $time_slots_str);
            sort($time_slots);

            foreach($time_slots as $time_slot) {
                $date = date('Y-m-d ' . $time_slot, strtotime($date));
                $time_slot_display = date('g:i A', strtotime($date));
                $time_slot_value_displays[$time_slot . ':00'] = $time_slot_display;
            }
        }

        return $time_slot_value_displays;
    }

    public function getTimeSlotSignupsForDate($date, $meal_type) {
        $day_of_week = strtolower(date('l', strtotime($date)));
        $time_slot_value_displays = $this->getTimeSlotsForDate($date, $meal_type);
        $date_formatted = date('Y-m-d 00:00:00', strtotime($date));
        $signups_finalized = !!$this->getPastCutoffMessage($date_formatted, $meal_type, false);

        $time_slot_signups = [];
        if($time_slot_value_displays) {
            $options = $this->getOptions();
            $max_signups = array_get($options, 'meal_plan_availability.' . $day_of_week . '.' . ucfirst($meal_type) . '.max_signups_per_slot', '');

            $date_formatted = date('Y-m-d H:i:s', strtotime($date));
            $user_ids = $this->getUsers()->pluck('id');

            $check_in_counts = MealPlan::whereIn('user_id', $user_ids)
            ->where('date', $date_formatted)
            ->where('type', $meal_type)
            ->whereNotNull('time_slot')
            ->get()
            ->groupBy('time_slot');

            $repeat_check_in_counts = MealPlanRepeat::whereIn('user_id', $user_ids)
            ->where('time_type', $day_of_week)
            ->where('type', $meal_type)
            ->whereNotNull('time_slot')
            ->get()
            ->groupBy('time_slot');

            foreach($time_slot_value_displays as $value=>$display) {
                $check_in_count = 0;
                $repeat_check_in_count = 0;

                if($check_in_counts->has($value)) {
                    $check_in_count = $check_in_counts->get($value)->count();
                }

                if(!$signups_finalized && $repeat_check_in_counts->has($value)) {
                    $repeat_check_in_count = $repeat_check_in_counts->get($value)->count();   
                }

                $time_slot_signups[] = [
                    'value'=>$value,
                    'display'=>$display,
                    'current_signups'=>$check_in_count + $repeat_check_in_count,
                    'max_signups'=>$max_signups ? $max_signups : $this->max_users
                ];
            }
        }

        return $time_slot_signups;
    }

    public function getUsers() {
        return $this->user()->where('is_activated', 1)->orderBy('name')->get();
    }

    public function getMealTypesOffered() {
        $days = [
            'sunday',
            'monday',
            'tuesday',
            'wednesday',
            'thursday',
            'friday',
            'saturday'
        ];

        $distinct_meal_types = [];
        foreach($days as $day) {
            $meal_types = $this->getMealTypesOfferedOnDayOfWeek($day);
            $distinct_meal_types = array_merge($distinct_meal_types, $meal_types);
        }

        $meal_x_order = [
            'Breakfast'=>0,
            'Brunch'=>1,
            'Lunch'=>2,
            'Dinner'=>3
        ];
        $distinct_meal_types = array_unique($distinct_meal_types);
        uasort($distinct_meal_types, function($a, $b) use ($meal_x_order) {
            return $meal_x_order[$a] < $meal_x_order[$b] ? -1 : ($meal_x_order[$a] > $meal_x_order[$b] ? 1 : 0);
        });

        return array_values($distinct_meal_types);
    }

    public function getCutoffTime($date, $meal_type, $late_plate=false) {
        $day_of_week = strtolower(date('l', strtotime($date)));
        $meal_type_options = $this->getMealTypeOptions($day_of_week, $meal_type);

        $cutoff_time = 0;

        if($late_plate) {
            $cutoff_time = strtotime($this->getDateTimeFromCutoff(
                $meal_type_options['late_plate_cutoff_day'],
                $meal_type_options['late_plate_cutoff_time'],
                $date
            ));
        }
        else {
            $cutoff_time = strtotime($this->getDateTimeFromCutoff(
                $meal_type_options['signup_cutoff_day'],
                $meal_type_options['signup_cutoff_time'],
                $date
            ));
        }

        return $cutoff_time;
    }

    public function getPastCutoffMessage($date, $meal_type, $late_plate=false, $now=true) {
        if($now === true) {
            $now = strtotime('NOW');
        }

        $cutoff_time = $this->getCutoffTime($date, $meal_type, $late_plate);

        $message = false;
        if($now > $cutoff_time) {
            $message = 'Cutoff time for ' . ($late_plate ? 'Late Plate ' : '') . $meal_type . ' was ' . date('M d, Y @ h:i A', $cutoff_time);
        }

        return $message;
    }

    public function getMealTimesOfferedTodayOrTomorrow($date=false) {
        $meal_time_cutoff_or_offered_today = [];
        $date = $date ? $date : date('Y-m-d');
        $date_time = strtotime($date);
        $dates_to_try = [
            date('Y-m-d', $date_time),
            date('Y-m-d', strtotime('+1 day', $date_time))
        ];

        $cutoff_datetime_str = false;
        $datetime_str = false;
        foreach($dates_to_try as $date_to_try) {
            $day_of_week = intval(date('w', strtotime($date_to_try)));
            $meal_times = $this->getMealTimes($date_to_try);

            foreach($meal_times as $meal_time) {
                $meal_time_cutoff_or_offered_today[] = [
                    'meal_time'=>$meal_time['display'],
                    'cutoff_datetime'=>$meal_time['cutoff_datetime'],
                    'meal_datetime'=>date('Y-m-d H:i:s', strtotime($date_to_try))
                ];
            }
        }

        return $meal_time_cutoff_or_offered_today;
    }

    public function getCutoffsWithinDay($date=false) {
        $meal_time_cutoff_or_offered_today = [];
        $date = $date ? $date : date('Y-m-d');
        $date_time = strtotime($date);
        $tomorrow = date('Y-m-d', strtotime('+1 day', $date_time));
        $dates_to_try = [
            date('Y-m-d', $date_time),
            date('Y-m-d', strtotime('+1 day', $date_time)),
            date('Y-m-d', strtotime('+2 day', $date_time))
        ];

        $cutoff_datetime_str = false;
        $datetime_str = false;
        foreach($dates_to_try as $date_to_try) {
            $day_of_week = intval(date('w', strtotime($date_to_try)));
            $meal_times = $this->getMealTimes($date_to_try);

            foreach($meal_times as $meal_time) {
                if(date('Y-m-d', strtotime($meal_time['cutoff_datetime'])) == $tomorrow) {
                    $meal_time_cutoff_or_offered_today[] = [
                        'meal_time'=>$meal_time['display'],
                        'cutoff_datetime'=>$meal_time['cutoff_datetime'],
                        'meal_datetime'=>date('Y-m-d H:i:s', strtotime($date_to_try))
                    ];
                }
            }
        }

        return $meal_time_cutoff_or_offered_today;
    }

    public function isMealPlanRepeatEnabled() {
        $options = $this->getOptions();
        // Negation logic since we wanted to selectively disable repeats
        return !array_get($options, 'disable_repeats', false);
    }

    public function getMealPlanServiceAvailability() {
        $options = $this->getOptions();
        $availability = $options['meal_plan_availability'];
        foreach($availability as $day=>&$meal_type_options) {
            foreach($meal_type_options as $meal_type=>&$options) {            
                if($this->bring_guest_for_brunch && $day == 'sunday' && $meal_type == 'Brunch') {
                    $options['can_bring_guest'] = true;
                }
                else {
                    $options['can_bring_guest'] = false;
                }
            }

            unset($options);
        }

        unset($meal_type_options);

        return $availability;
    }

    public function hasLatePlateForMealType($day_of_week, $meal_type) {
        $meal_type_options = $this->getMealTypeOptions($day_of_week, $meal_type);

        return $meal_type_options && $meal_type_options['has_late_plate'];
    }

    public function hasSignupForMealType($day_of_week, $meal_type) {
        $meal_type_options = $this->getMealTypeOptions($day_of_week, $meal_type);
        return $meal_type_options && $meal_type_options['require_signup'];
    }

    public function setMealPlanAvailability($meal_plan_availability) {
        $options = $this->getOptions();
        $options['meal_plan_availability'] = $meal_plan_availability;
        $this->_options_decoded = $options;
        $this['options'] = json_encode($options);
    }

    public function copyOptions($house) {
        $this->setOptions($house->getOptions());
    }

    public function disableMealRatings($val=NULL) {
        $options = $this->getOptions();

        if($val !== NULL) {
            $options['app_functions']['disable_meal_ratings'] = $val;
            $this->setOptions($options);
            return $val;
        }

        return $options['app_functions']['disable_meal_ratings'] ?? false;
    }

    public function disableChefRatings($val=NULL) {
        $options = $this->getOptions();

        if($val !== NULL) {
            $options['app_functions']['disable_chef_ratings'] = $val;
            $this->setOptions($options);
            return $val;
        }

        return $options['app_functions']['disable_chef_ratings'] ?? false;
    }

    public function disableRequestsComments($val=NULL) {
        $options = $this->getOptions();

        if($val !== NULL) {
            $options['app_functions']['disable_requests_comments'] = $val;
            $this->setOptions($options);
            return $val;
        }

        return $options['app_functions']['disable_requests_comments'] ?? false;
    }

    public function disableMealLikes($val=NULL) {
        $options = $this->getOptions();

        if($val !== NULL) {
            $options['app_functions']['disable_meal_likes'] = $val;
            $this->setOptions($options);
            return $val;
        }

        // Default to off so super chef can turn this function on and the ratings off
        return $options['app_functions']['disable_meal_likes'] ?? true;
    }

    public function disableChat($val=NULL) {
        $options = $this->getOptions();

        if($val !== NULL) {
            $options['app_functions']['disable_chat'] = $val;
            $this->setOptions($options);
            return $val;
        }

        return $options['app_functions']['disable_chat'] ?? false;
    }

    public function disableChatInteractions($val=NULL) {
        $options = $this->getOptions();

        if($val !== NULL) {
            $options['app_functions']['disable_chat_interactions'] = $val;
            $this->setOptions($options);
            return $val;
        }

        return $options['app_functions']['disable_chat_interactions'] ?? true;
    }

    public function enableChatNotification($val=NULL) {
        $options = $this->getOptions();

        if($val !== NULL) {
            $options['push_notifications']['enable_chat_notification'] = $val;
            $this->setOptions($options);
            return $val;
        }

        return $options['push_notifications']['enable_chat_notification'];
    }

    public function enableMenuDeniedNotification($val=NULL) {
        $options = $this->getOptions();

        if($val !== NULL) {
            $options['push_notifications']['enable_menu_denied_notification'] = $val;
            $this->setOptions($options);
            return $val;
        }

        return $options['push_notifications']['enable_menu_denied_notification'];
    }

    public function enableSignupCutoffNotification($val=NULL) {
        $options = $this->getOptions();

        if($val !== NULL) {
            $options['push_notifications']['enable_signup_cutoff_notification'] = $val;
            $this->setOptions($options);
            return $val;
        }

        return $options['push_notifications']['enable_signup_cutoff_notification'];
    }

    public function enableMenuDeadlineNotification($val=NULL) {
        $options = $this->getOptions();

        if($val !== NULL) {
            $options['push_notifications']['enable_menu_deadline_notification'] = $val;
            $this->setOptions($options);
            return $val;
        }

        return $options['push_notifications']['enable_menu_deadline_notification'];   
    }

    public function enableBudgetDeadlineNotification($val=NULL) {
        $options = $this->getOptions();

        if($val !== NULL) {
            $options['push_notifications']['enable_budget_deadline_notification'] = $val;
            $this->setOptions($options);
            return $val;
        }

        return $options['push_notifications']['enable_budget_deadline_notification'];
    }

    public function enableSignupReminderNotification($val=NULL) {
        $options = $this->getOptions();

        if($val !== NULL) {
            $options['push_notifications']['enable_signup_reminder_notification'] = $val;
            $this->setOptions($options);
            return $val;
        }

        return array_get($options, 'push_notifications.enable_signup_reminder_notification', true);
    }

    protected function setOptions($options) {
        $this['options'] = json_encode($options);
    }

    protected function getOptions() {
        if(!is_array($this['options'])) {
            $this->_options_decoded = @json_decode($this['options'],true) ?: [];

            if($this->_options_decoded && (!array_key_exists('meal_plan_availability', $this->_options_decoded) || !$this->_options_decoded['meal_plan_availability'])) {
                $this->_options_decoded['meal_plan_availability'] = [
                    'monday'=>[
                        'Breakfast'=>[],
                        'Lunch'=>[],
                        'Dinner'=>[]
                    ],
                    'tuesday'=>[
                        'Breakfast'=>[],
                        'Lunch'=>[],
                        'Dinner'=>[]
                    ],
                    'wednesday'=>[
                        'Breakfast'=>[],
                        'Lunch'=>[],
                        'Dinner'=>[]
                    ],
                    'thursday'=>[
                        'Breakfast'=>[],
                        'Lunch'=>[],
                        'Dinner'=>[]
                    ],
                    'friday'=>[
                        'Breakfast'=>[],
                        'Lunch'=>[],
                        'Dinner'=>[]
                    ],
                    'saturday'=>[
                        'Breakfast'=>[],
                        'Lunch'=>[],
                        'Dinner'=>[]
                    ],
                    'sunday'=>[
                        'Breakfast'=>[],
                        'Brunch'=>[],
                        'Lunch'=>[],
                        'Dinner'=>[]
                    ]
                ];
            }

            if($this->_options_decoded && !array_key_exists('push_notifications', $this->_options_decoded)) {
                $this->_options_decoded['push_notifications'] = [
                    'enable_chat_notification'=>false,
                    'enable_menu_denied_notification'=>true,
                    'enable_signup_cutoff_notification'=>true,
                    'enable_menu_deadline_notification'=>true,
                    'enable_budget_deadline_notification'=>true,
                    'enable_signup_reminder_notification'=>true,
                ];
            }
        }

        return $this->_options_decoded;
    }

     // Meal times are Late Plate Lunch, Lunch etc. It a more full list of meal types
    protected function getMealTimes($date) {
        $options = $this->getOptions();
        $day_of_week = strtolower(date('l', strtotime($date)));
        $meal_types = $this->getMealTypesOfferedOnDayOfWeek($day_of_week);
        $meal_times = [];

        foreach($meal_types as $meal_type) {
            $meal_type_options = $this->getMealTypeOptions($day_of_week, $meal_type);
            if(!$meal_type_options) continue;

            if($meal_type_options['require_signup']) {
                $meal_times[] = [
                    'display'=>$meal_type,
                    'cutoff_datetime'=>$this->getDateTimeFromCutoff(
                        $meal_type_options['signup_cutoff_day'],
                        $meal_type_options['signup_cutoff_time'],
                        $date
                    )
                ];
            }

            if($meal_type_options['has_late_plate']) {
                $meal_times[] = [
                    'display'=>'Late Plate ' . $meal_type,
                    'cutoff_datetime'=>$this->getDateTimeFromCutoff(
                        $meal_type_options['late_plate_cutoff_day'],
                        $meal_type_options['late_plate_cutoff_time'],
                        $date
                    )
                ];
            }
        }

        return $meal_times;
    }

    protected function getMealTypeOptions($day_of_week, $meal_type) {
        $day_of_week = strtolower($day_of_week);
        $availability = $this->getMealPlanServiceAvailability();

        return is_array($availability) && array_key_exists($day_of_week, $availability) && $availability[$day_of_week][$meal_type] && array_key_exists('enabled', $availability[$day_of_week][$meal_type]) && $availability[$day_of_week][$meal_type]['enabled'] ? $availability[$day_of_week][$meal_type] : false;
    }

    // day is same_day or prior_day currently.
    // Can pass date in to detect cutoff from a different pivot than today
    protected function getDateTimeFromCutoff($cutoff_day_arg, $cutoff_time_arg, $date='NOW') {
        $pivot_datetime = strtotime($date);
        $cutoff_datetime = $pivot_datetime;
        $adjust_date_arg = $cutoff_day_arg == 'prior_day' ? '-1 day' : '';

        if($adjust_date_arg) {
            $cutoff_datetime = strtotime($adjust_date_arg, $pivot_datetime);
        }

        return date('Y-m-d H:i:s', strtotime(date('Y-m-d', $cutoff_datetime) . ' ' . $cutoff_time_arg));
    }
}