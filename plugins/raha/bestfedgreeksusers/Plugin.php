<?php

namespace RAHA\BestFedGreeksUsers;

use RAHA\BestFedGreeksUsers\Models\House;
use RAHA\BestFedGreeksUsers\Models\MealPlan;
use RAHA\BestFedGreeksUsers\Models\MealPlanRepeat;
use RAHA\BestFedGreeksUsers\Models\MealPlanSummaryEmail;
use RAHA\BestFedGreeksUsers\Models\PushNotification;
use RAHA\BestFedGreeksUsers\Models\KeyValue;
use RAHA\BFGMM\Models\Configurations;
use RAHA\BFGMM\Models\Checklist;
use RainLab\User\Models\User;

class Plugin extends \System\Classes\PluginBase
{
    public $require = ['RainLab.User'];

    public function boot()
    {
        User::extend(function($model) {
            if(!is_array($model->belongsTo)) {
                $model->belongsTo = [];
            }

            $model->belongsTo['house'] = [
                House::class,
                'key'=>'bfg_house_id'
            ];
        });
    }

    public function pluginDetails()
    {
        return [
            'name' => 'Best Fed Greeks Plugin',
            'description' => 'User login and other features for best fed greeks',
            'author' => 'RAHA Digital',
            'icon' => 'icon-leaf'
        ];
    }

    public function registerComponents()
    {
        return [
            
        ];
    }

    public function registerMailLayouts() {
        return [
            'bfg'    => 'raha.bestfedgreeksusers::mail.layouts.bfg'
        ];
    }

    public function registerMailTemplates()
    {
        return [
            'raha.bestfedgreeksusers::mail.plan'   => 'Plans sent to chefs',
            'raha.bestfedgreeksusers::mail.comment'    => 'Comments to chef and point of contact',
            'raha.bestfedgreeksusers::mail.technical_support'    => 'Technical support from app',
            'raha.bestfedgreeksusers::mail.contact'    => 'Public contact'
        ];
    }

    public function registerSchedule($schedule) {
        $me = $this;
        $schedule->call(function () use ($me) {
            $me->runMealSummaryProcess();

        })
        ->everyThirtyMinutes();
        //->everyMinute();
        //->sendOutputTo(storage_path('raha/schedules/temp.log'))
        //->emailOutputTo('kelvin@rahadigital.com');

        $me = $this;
        $schedule->call(function () use ($me) {
            $me->runChecklistDeadlineProcess();
        })
        //->everyMinute();
        ->hourly();

        $me = $this;
        $schedule->call(function () use ($me) {
            $me->runMealPlanSignupReminder();
        })
        ->dailyAt('20:00');
        //->everyMinute();
    }

    //---24 hour reminder if no repeat or meal plan registered---//
    protected function runMealPlanSignupReminder() {
        $push_notifications_enabled = Configurations::enablePushNotifications();

        // No reason to run at this point then
        if(!$push_notifications_enabled) {
            return false;
        }

        set_time_limit(1200);

        $current_date = date('Y-m-d H:i:s');

        $houses = House::get();

        echo 'Processing houses meal plan signup reminders @ ' . $current_date . PHP_EOL;

        foreach($houses as $house) {
            if(!$house->enableSignupReminderNotification()) continue;

            $current_date = date('Y-m-d H:i:s');

            echo 'Starting processing for house #' . $house['id'] . PHP_EOL;
            $meal_times = $house->getCutoffsWithinDay($current_date);

            $all_house_user_ids = $house->user()
                ->where('is_activated', 1)
                ->where('live_out_designation', 0) // Don't send signup reminders to live out students since they are limited. Easier this way until it becomes a problem
            ->get()->pluck('id')->toArray();

            foreach($meal_times as $meal_time) {
                // Other meal type takes care of this
                if(strpos($meal_time['meal_time'], 'Late Plate') !== false) continue;

                $all_valid_house_user_ids = $all_house_user_ids;

                $all_keys_to_look_for = [];
                foreach($all_house_user_ids as $user_id) {
                    $all_keys_to_look_for[] = 'house.' . $house['id'] . '.' . strtolower($meal_time['meal_time']) . '-' . str_replace([' ', ':'], '-', $meal_time['meal_datetime']) . '-signup-reminder-sent-to.student.' . $user_id;
                }

                // Value is user id in this case. bit of a hack
                $looked_up_user_ids = KeyValue::whereIn('key', $all_keys_to_look_for)->get()->pluck('value')->toArray();
                $all_valid_house_user_ids = array_diff($all_valid_house_user_ids, array_map('intval', $looked_up_user_ids));

                if(count($all_valid_house_user_ids) > 0) {
                    $meal_plans = MealPlan::whereIn('user_id', $all_valid_house_user_ids)
                    ->where('date', $meal_time['meal_datetime'])
                    ->whereIn('type', [$meal_time['meal_time'], 'Late Plate ' . $meal_time['meal_time']])
                    ->get()
                    ->groupBy('user_id');
                    $meal_plan_repeats = MealPlanRepeat::whereIn('user_id', $all_valid_house_user_ids)
                    ->whereIn('type', [$meal_time['meal_time'], 'Late Plate ' . $meal_time['meal_time']])
                    ->where('time_type', strtolower(date('l', strtotime($meal_time['meal_datetime']))))
                    ->get()
                    ->groupBy('user_id');

                    foreach($all_valid_house_user_ids as $user_id) {
                        if($meal_plans->has($user_id) || $meal_plan_repeats->has($user_id)) {
                            continue;
                        }

                        echo 'Sending notification to user ' . $user_id . ' for meal time ' . $meal_time['meal_time'] . PHP_EOL;

                        PushNotification::sendSignupReminderToStudent($house, $user_id, $meal_time['meal_time'], $meal_time['meal_datetime']);
                        KeyValue::create([
                            'key'=>'house.' . $house['id'] . '.' . strtolower($meal_time['meal_time']) . '-' . str_replace([' ', ':'], '-', $meal_time['meal_datetime']) . '-signup-reminder-sent-to.student.' . $user_id,
                            'value'=>$user_id
                        ]);
                    }
                }
                else {
                    echo 'No valid users to send notification to for ' . $meal_time['meal_time'] . ' on ' . $meal_time['meal_datetime'] . PHP_EOL;
                }
            }
        }

        echo 'Ending processing houses meal plan signup reminders @ ' . $current_date . PHP_EOL;
    }

    //---MEAL SUMMARY METHODS---//
    protected function runMealSummaryProcess() {
        $system_contact = \Config::get('app.contact_email');
        $current_date = date('Y-m-d H:i:s');

        $current_time = strtotime($current_date);
        $time_type = strtolower(date('l', $current_time));
        $day_of_week = date('w', $current_time);
        $date = date('Y-m-d', $current_time);

        $late_plate_email_enabled = Configurations::latePlateEmailSystemEnabled();
        $push_notifications_enabled = Configurations::enablePushNotifications();
        // No reason to run at this point then
        if(!$late_plate_email_enabled && !$push_notifications_enabled) {
            return false;
        }

        $houses = House::get();

        echo 'Processing houses meal plan summary emails @ ' . $current_date . PHP_EOL;

        foreach($houses as $house) {
            echo 'Starting processing for house #' . $house['id'] . PHP_EOL;
            $meal_times = $house->getMealTimesOfferedTodayOrTomorrow($current_date);

            uasort($meal_times, function($a, $b) {
                return (
                    strpos($a['meal_time'], 'Late Plate') !== false && strpos($b['meal_time'], 'Late Plate') === false 
                    ? -1
                    : strpos($a['meal_time'], 'Late Plate') === false && strpos($b['meal_time'], 'Late Plate') !== false ? 1 
                             : 0
                );
            });

            foreach($meal_times as $meal_time) {
                if(!$this->shouldSendSummary($house, $meal_time, $current_date)) {
                    echo 'Not sending summary email for "' . $meal_time['meal_time'] . '"' . PHP_EOL;
                    continue;
                }

                $time_type = strtolower(date('l', strtotime($meal_time['meal_datetime'])));

                $meal_plan_summary_email = new MealPlanSummaryEmail([
                    'bfg_house_id'=>$house['id'],
                    'type'=>$meal_time['meal_time'],
                    'time_type'=>$time_type,
                    'cutoff_time'=>date('Y-m-d H:i:s', strtotime($meal_time['cutoff_datetime'])),
                    'contents'=>'' // No contents until we gather it
                ]);

                $meal_plan_summary_email->save();

                $this->insertMealPlanRepeats($house, $meal_time, $time_type);

                if(strpos($meal_time['meal_time'], 'Late Plate') === false) {
                    // Remove if already have late plate dinner planned before.
                    $this->removeDuplicateMealsBasedOnLatePlates($meal_time, $house);
                }

                $meal_plan_summary_email['contents'] = $this->sendMealSummary($house, $meal_time, $meal_plan_summary_email, $late_plate_email_enabled, $push_notifications_enabled);

                $meal_plan_summary_email->save();
            }

            echo 'Done with house #' . $house['id'] . PHP_EOL;
        }

        echo 'Done with summary email process' . PHP_EOL;
    }

    protected function shouldSendSummary($house, $meal_time, $current_date) {
        // Don't send a summary email if cutoff time still in the future!
        if(strtotime($meal_time['cutoff_datetime']) > strtotime($current_date)) return false;

        $summary_email = MealPlanSummaryEmail::where('bfg_house_id', $house['id'])
            ->where('type', $meal_time['meal_time'])
            ->where('time_type', strtolower(date('l', strtotime($meal_time['meal_datetime']))))
            ->where('cutoff_time', date('Y-m-d H:i:s', strtotime($meal_time['cutoff_datetime'])))
            ->first();

        return !$summary_email;
    }

    protected function removeDuplicateMealsBasedOnLatePlates($meal_time, $house) {
        $user_ids = $house->user->pluck('id')->all();

        $late_plate_meal = 'Late Plate ' . $meal_time['meal_time'];
        $date_time = date('Y-m-d 00:00:00', strtotime($meal_time['meal_datetime']));
        $late_plate_meals = MealPlan::where('date', $date_time)
        ->where('type', $late_plate_meal)
        ->whereIn('user_id', $user_ids)
        ->get();

        $users_w_late_plate_meals = [];
        foreach($late_plate_meals as $late_plate_meal) {
            $users_w_late_plate_meals[] = $late_plate_meal->user_id;
        }

        // So we don't duplicate if they get around the interface of meal planning. Always take late plate dinner precedence
        if($users_w_late_plate_meals) {
            $meals = MealPlan::where('date', $date_time)
            ->where('type', $meal_time['meal_time'])
            ->whereIn('user_id', $users_w_late_plate_meals)
            ->get();

            foreach($meals as $meal) {
                $meal->delete();
            }
        }
    }

    protected function insertMealPlanRepeats($house, $meal_time, $time_type) {
        $user_ids = $house->user->pluck('id')->all();

        $live_out_student_user_ids = $house->user()
        ->where('live_out_designation', 1)
        ->get()->pluck('id')->toArray();

        $meal_datetime = strtotime($meal_time['meal_datetime']);
        $date = date('Y-m-d 00:00:00', $meal_datetime);
        $cutoff_date = date('Y-m-d H:i:s', strtotime($meal_time['cutoff_datetime']));

        $max_live_out_meals_per_week = $house->max_live_out_meals_per_week;
        if(count($live_out_student_user_ids) > 0) {
            $str_to_time_arg = strtolower(date('l', $meal_datetime)) === 'monday' ? 'this monday' : 'last monday';
            $monday_date_time = strtotime($str_to_time_arg, $meal_datetime);

            $dates = [];
            for($i = 0; $i < 7; $i++) {
                $dates[] = date('Y-m-d 00:00:00', strtotime($i ? '+' . $i . ' days' : 'now', $monday_date_time));
            }

            $live_out_student_meal_plans = MealPlan::whereIn('user_id', $live_out_student_user_ids)
            ->whereIn('date', $dates)
            ->get()
            ->groupBy('user_id');

            $max_meal_user_ids = [];

            foreach($live_out_student_user_ids as $live_out_student_user_id) {
                if($live_out_student_meal_plans->has($live_out_student_user_id) && $live_out_student_meal_plans->get($live_out_student_user_id)->count() >= $max_live_out_meals_per_week) {
                    $max_meal_user_ids[] = $live_out_student_user_id;
                }
            }

            $user_ids = array_diff($user_ids, $max_meal_user_ids);
        }

        //---First Populate Any Repeats---//
        $meal_plan_repeats = MealPlanRepeat::with(['user.house'])
            ->where('time_type', $time_type)
            ->where('type', $meal_time['meal_time'])
            ->whereIn('user_id', $user_ids)
            ->get();

        $meal_plan_repeat_users = $meal_plan_repeats->pluck('user_id')->all();

        $repeat_user_meal_plans = MealPlan::where('date', $date)
            ->where('type', $meal_time['meal_time'])
            ->whereIn('user_id', $meal_plan_repeat_users)
            ->get();

        $repeat_user_keyed_meal_plans = $repeat_user_meal_plans->groupBy('user_id');
        foreach($meal_plan_repeats as $meal_plan_repeat) {
            $user = $meal_plan_repeat->user;
            $house = $user->house;

            $existing_meal_plans = collect([]);

            if($repeat_user_keyed_meal_plans->has($user['id'])) {
                $existing_meal_plans = $repeat_user_keyed_meal_plans[$user['id']]; 
            }

            $existing_meal_plan_times = $existing_meal_plans->groupBy('type');

            try {
                if($existing_meal_plan_times->has($meal_plan_repeat['type'])) {
                    continue;
                }

                $meal_plan_repeat = new MealPlan([
                    'user_id'=>$meal_plan_repeat['user_id'],
                    'type'=>$meal_plan_repeat['type'],
                    'cutoff_time'=>date('Y-m-d H:i:s', strtotime($meal_time['cutoff_datetime'])),
                    'date'=>date('Y-m-d 00:00:00', strtotime($meal_time['meal_datetime'])),
                    'time_slot'=>$meal_plan_repeat['time_slot'],
                    'repeat'=>1,
                    'bring_guest'=>$meal_plan_repeat['bring_guest']
                ]);
                $meal_plan_repeat->save();
            }
            catch(\Exception $e) {
                echo $e->getMessage();
            }
        }
    }

    protected function sendMealSummary($house, $meal_time, $meal_plan_summary_email, $late_plate_email_enabled, $push_notifications_enabled) {
        $contents = 'No meal plans found';

        $system_contact = \Config::get('app.contact_email');

        $user_ids = $house->user->pluck('id')->all();

        //---Now get all meal plans from the table based on cutoff_time--//
        $records = MealPlan::query()
            ->whereIn('user_id', $user_ids)
            ->where('sent', 0)
            ->where('type', $meal_time['meal_time'])
            ->where('date', date('Y-m-d 00:00:00', strtotime($meal_time['meal_datetime'])))
            ->where('cutoff_time', '=', date('Y-m-d H:i:s', strtotime($meal_time['cutoff_datetime'])))
            ->orderBy('created_at', 'asc')
            ->get();

        $meal_plan_ids_to_mark_sent = [];
        $house_id_x_house = [];
        $grouped_records = [];
        foreach($records as $record) {
            $house = $record->user->house;

            if(!array_key_exists($house['id'], $grouped_records)) {
                $grouped_records[$house['id']] = [];
            }

            if(!array_key_exists($record['meal_time'] . $record['date'], $grouped_records[$house['id']])) {
                $grouped_records[$house['id']][$record['meal_time'] . $record['date']] = [
                    'date'=>$record['date'],
                    'meal_time'=>$record['type'],
                    'meal_plans'=>[]
                ];
            }

            if(!array_key_exists($house['id'], $house_id_x_house)) {
                $house_id_x_house[$house['id']] = $house;
            }

            $grouped_records[$house['id']][$record['meal_time'] . $record['date']]['meal_plans'][$record['user_id']] = $record;

            $meal_plan_ids_to_mark_sent[] = $record['id'];
        }

        $flattened_grouped_records = [];
        foreach($grouped_records as $id=>$bfg_meal_times) {
            foreach($bfg_meal_times as $meal_time_key=>$meal_time_data) {
                $flattened_grouped_records[] = [
                    'house_id'=>$id,
                    'chef_email'=>$house_id_x_house[$id]['chef_email'],
                    'house_name'=>$house_id_x_house[$id]['name'],
                    'meal_time'=>$meal_time_data['meal_time'],
                    'date'=>$meal_time_data['date'],
                    'meal_plans'=>array_values($meal_time_data['meal_plans'])
                ];
            }
        }

        // Should only be one at this point because of query above. Didn't want to change it.
        foreach($flattened_grouped_records as $grouped_record) {
            $to = [
                $grouped_record['chef_email']
            ];

            $message = '';
            $person_count = 0;
            if($grouped_record['meal_plans']) {
                $summary_parts = [];
                $list_parts = [];
                $person_count = count($grouped_record['meal_plans']);
                $allergy_count = 0;
                $dietary_preferences_count = 0;
                $guests_attending = 0;
                $repeats = 0;

                $i = 1;
                foreach($grouped_record['meal_plans'] as $meal_plan) {
                    $list_parts[] = "<span>$i) " . $meal_plan->user['name'] . ($meal_plan['bring_guest'] ? ' <b>+1 Guest</b>' : '') . ($meal_plan['repeat'] ? ' - <span style="color:red; font-weight:bold">Marked as Repeat</span>' : '') . "</span><br/>";


                    if($meal_plan->user['allergies']) {
                        $list_parts[] = '<span><b><i>Allergies:</i></b><br/>' . str_replace(array("\r\n", "\n"), "<br/>", $meal_plan->user['allergies']) . '</span>';
                        $allergy_count++;
                    }

                    $list_parts[] = '<br/>';

                    if($meal_plan->user['dietary_preferences']) {
                        $list_parts[] = '<span><b><i>Dietary Preferences:</i></b><br/>' . str_replace(array("\r\n", "\n"), "<br/>", $meal_plan->user['dietary_preferences']) . '</span>';
                        $dietary_preferences_count++;
                    }

                    if($meal_plan['bring_guest']) {
                        $guests_attending++;
                        $person_count++;
                    }

                    if($meal_plan['repeat']) {
                        $repeats++;
                    }

                    $i++;
                }

                $message .= '<h3>Summary</h3>';
                $message .= '<b>Person Count (Including Guests):</b> ' . $person_count . '<br/>';
                $message .= '<b>People With Allergies:</b> ' . $allergy_count . '<br/>';
                $message .= '<b>People With Dietary Preferences:</b> ' . $dietary_preferences_count . '<br/>';
                $message .= '<b>Guests Attending:</b> ' . $guests_attending . '<br/>';
                $message .= '<b>Repeats :</b> ' . $repeats;

                $message .= '<br/><br/>';
                $message .= '<h3>Roster</h3>';
                $message .= implode('', $list_parts);
            }
            else {
                $message .= "No people signed up for this meal plan.";
            }
            
            $params = [
                'house_name'=>$grouped_record['house_name'],
                'date'=>date('m/d/Y', strtotime($grouped_record['date'])),
                // 'person_name'=>$user['name'],
                'meal_time'=>$grouped_record['meal_time'],
                'meal_plan_message'=>$message
                // 'repeat'=>$meal_time == 'I\'ll Be At Dinner' ? '' : ($repeat ? 'Yes' : 'No'),
                // 'bring_guest'=>$meal_time != 'Brunch' ? '' : ($bring_guest ? 'Yes' : 'No'),
                // 'food_allergies'=>str_replace(["\r\n", "\n"], "<br/>", $user['allergies'])
            ];

            $house_name = $grouped_record['house_name'];
            $date = date('m/d/Y', strtotime($grouped_record['date']));
            $meal_time = $grouped_record['meal_time'];
            $subject = "$meal_time Meal Plan Summary For $house_name On $date";

            $contents = "Dear Chef,<br/>
            Here is a breakdown of the meal plan $meal_time on the date $date for $house_name.<br/>
            $message
            ";

            if($house['send_email'] && $late_plate_email_enabled) {
                \Mail::raw(['html'=>$contents], function($message) use ($subject, $to) {
                    $message->subject($subject);
                    $message->to($to);
                });
            }

            if($house->enableSignupCutoffNotification() && $push_notifications_enabled) {
                PushNotification::sendSignupCutoff($house, $date, $meal_time, $person_count, $meal_plan_summary_email);
            }

            break;
        }

        MealPlan::query()
            ->whereIn('id', $meal_plan_ids_to_mark_sent)
            ->update(['sent'=>1]);

        return $contents;
    }

    //---DEADLINE NOTIFICATION METHODS---//

    protected function runChecklistDeadlineProcess() {
        $houses = House::where('parent_bfg_house_id', 0)
        ->with('checklist_setups')
        ->get();

        $is_sunday = date('w') == 0;
        $is_monday = date('w') == 1;
        $is_tuesday = date('w') == 2;
        $is_wednesday = date('w') == 3;
        $is_thursday = date('w') == 4;
        $is_friday = date('w') == 5;
        $is_saturday = date('w') == 6;

        $types_to_send_notification_for = ['next_weeks_menu_submitted', 'next_weeks_budget'];
        $hour_of_now = date('G');
        $now = date('Y-m-d');
        $monday_str = ($is_monday ? 'this monday' : 'last monday');
        $monday_date = date('Y-m-d', strtotime('+7 days', strtotime($monday_str)));
        $last_monday_date = date('Y-m-d', strtotime('-7 days', strtotime($monday_date)));
        $end_date = date('Y-m-d', strtotime('+13 days', strtotime($monday_str)));
        $week_display = date('m/d/Y', strtotime($monday_date)) . ' - ' . date('m/d/Y', strtotime($end_date));
        foreach($houses as $house) {
            if(!$house->checklist_setups) continue;
            if($house->checklist_setups->count() == 0) continue;

            $valid_checklist_setups = collect([]);
            $valid_types = [];
            foreach($house->checklist_setups as $checklist_setup) {
                $datetime = date('Y-m-d ' . $checklist_setup->time_of_day);
                $hour_of_day = date('G', strtotime($datetime));

                if($hour_of_day == $hour_of_now && in_array($checklist_setup->type, $types_to_send_notification_for)) {
                    $valid_checklist_setups->push($checklist_setup);
                }
            }

            if($valid_checklist_setups->count() == 0) continue;

            $valid_types = $valid_checklist_setups->pluck('type')->unique()->toArray();
            $setup_ids = $valid_checklist_setups->pluck('id')->toArray();

            $checklist_items = Checklist::where('bfg_house_id', $house->id)
            ->whereIn('bfg_checklist_setup_id', $setup_ids)
            ->where('date_for_item', $monday_date)
            ->where('frequency_type', 'weekly')
            ->whereIn('type', $valid_types)
            ->get();

            $types_found = $checklist_items->pluck('type')->toArray();

            if(!in_array('next_weeks_menu_submitted', $types_found)) {
                $my_setups = $valid_checklist_setups->where('type', 'next_weeks_menu_submitted');
                $my_day_of_week_now = strtolower(date('l'));

                foreach($my_setups as $my_setup) {
                    $my_day_of_week = $my_setup['day_of_week'];
                    $now_day_of_week = strtolower(date('l', strtotime($now)));
                    $time_str = 'this ' . $my_day_of_week;

                    $target_date = date('Y-m-d', strtotime($time_str, strtotime($last_monday_date)));

                    if(strtotime($now) > strtotime($target_date)) {
                        continue;
                    }

                    $diff = intval(date_diff(date_create($now), date_create($target_date), true)->format('%d'));

                    $timeframe = '';
                    if($diff == 0) {
                        $timeframe = 'today';
                    }
                    elseif($diff == 1) {
                        $timeframe = 'in 1 day';
                    }
                    elseif($diff == 2) {
                        $timeframe = 'in 2 days';
                    }

                    if($timeframe) {
                        PushNotification::sendMenuDueNotification($house, $week_display, $timeframe);
                    }
                }
            }

            if(!in_array('next_weeks_budget', $types_found)) {
                $my_setups = $valid_checklist_setups->where('type', 'next_weeks_budget');
                $my_day_of_week_now = strtolower(date('l'));

                foreach($my_setups as $my_setup) {
                    $my_day_of_week = $my_setup['day_of_week'];
                    $now_day_of_week = strtolower(date('l', strtotime($now)));
                    $time_str = 'this ' . $my_day_of_week;

                    $target_date = date('Y-m-d', strtotime($time_str, strtotime($last_monday_date)));

                    if(strtotime($now) > strtotime($target_date)) {
                        continue;
                    }

                    $diff = intval(date_diff(date_create($now), date_create($target_date), true)->format('%d'));

                    $timeframe = '';
                    if($diff == 0) {
                        $timeframe = 'today';
                    }
                    elseif($diff == 1) {
                        $timeframe = 'in 1 day';
                    }
                    elseif($diff == 2) {
                        $timeframe = 'in 2 days';
                    }

                    if($timeframe) {
                        $due_display = ucwords($my_setup['day_of_week']) . ' ' . date('g A', strtotime($my_setup['time_of_day']));
                        $display = $my_setup['display'] . ' | ' . $due_display;
                        PushNotification::sendBudgetDueNotification($house, $week_display, $timeframe, $display);
                    }
                }
            }
        }
    }
}