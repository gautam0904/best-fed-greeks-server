<?php namespace RAHA\BestFedGreeksUsers\Models;

use Model;

use RAHA\BestFedGreeksUsers\Models\KeyValue;
use RAHA\BFGMM\Models\Configurations;

use Kreait\Firebase;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Exception\Messaging\InvalidMessage;

/**
 * Push notification
 */
class PushNotification extends Model
{
    /**
     * @var string The database table used by the model.
     */
    public $table = 'bfg_push_notifications';


    /**
     * @var array Fillable fields
     */
    protected $fillable = [
        'id',
        'type',
        'associated_id',
        'other_key',
        'topic',
        'bfg_house_id',
        'backend_user_id',
        'user_id',
        'message_data'
    ];

    /**
     * @var array Relations
     */
    public $hasOne = [];
    public $hasMany = [];
    public $belongsTo = [];
    public $belongsToMany = [];
    public $morphTo = [];
    public $morphOne = [];
    public $morphMany = [];
    public $attachOne = [];
    public $attachMany = [];

    public static function getTopicsForChef($user) {
        // May check more permissions in future. For now, get users houses and check against primary chef
        $houses = $user->houses;
        $topics = [];

        $is_debug = \Config::get('app.debug');

        $debug = '';
        // Don't broadcast when testing! Will be handy for future
        if($is_debug) {
            $debug = '.debug';
        }

        if($houses && $houses->count() > 0) {
            foreach($houses as $house) {
                if($house->chef_user_id != $user->id) continue;

                $bfg_house_id = $house->id;

                $topics['house.' . $bfg_house_id . '.chat-message-sent-by-student' . $debug] = [
                    'enabled'=>$house->enableChatNotification()
                ];

                $topics['house.' . $bfg_house_id . '.menu-denied' . $debug] = [
                    'enabled'=>$house->enableMenuDeniedNotification()
                ];

                $topics['house.' . $bfg_house_id . '.signup-cutoff' . $debug] = [
                    'enabled'=>$house->enableSignupCutoffNotification()
                ];

                $topics['house.' . $bfg_house_id . '.menu-due' . $debug] = [
                    'enabled'=>$house->enableMenuDeadlineNotification()
                ];

                $topics['house.' . $bfg_house_id . '.budget-due' . $debug] = [
                    'enabled'=>$house->enableBudgetDeadlineNotification()
                ];
            }
        }

        return $topics;
    }

    public static function getTopicsForStudent($user) {
        $house = $user->house;

        if(!$house) return [];

        $is_debug = \Config::get('app.debug');

        $debug = '';
        // Don't broadcast when testing! Will be handy for future
        if($is_debug) {
            $debug = '.debug';
        }

        return array_merge(
            [
                'house.' . $house->id . '.chat-message-sent-by-chef' . $debug =>[
                    'enabled'=>true // Student can unsubscribe in app. May need to generalize more if student has more notifications eventually
                ],
                'student.' . $user->id . '.meal-signup-reminder' . $debug =>[
                    'enabled'=>true
                ],
                'student.' . $user->id . '.general-message' . $debug => [
                    'enabled'=>true
                ]
            ],
            $is_debug ? [
                'general-bfg-message-for-student.debug'=>[
                    'enabled'=>true
                ]
            ] : []
        );
    }

    public static function sendPickupNotificationToStudent($house, $chef_user_who_sent, $meal_type, $time_slot, $students) {
        $bfg_house_id = is_object($house) ? $house->id : $house;
        $notification_key = strtolower('house.' . $bfg_house_id . '.' . $meal_type . '.' . $time_slot . '.signup-pickup-notification-sent');
        $notification_sent = KeyValue::where(
            'key',
            $notification_key
        )->first();

        if(!!$notification_sent) return false;

        set_time_limit(120);

        KeyValue::create([
            'key'=>$notification_key,
            'value'=>'1'
        ]);

        foreach($students as $student) {
            $id = is_object($student) ? $student->id : $student;

            static::sendNotification(
                'student.' . $id . '.general-message',
                ucwords($meal_type) . ' Is Ready For Pickup',
                date('g:i A', strtotime($time_slot)) . ucwords($meal_type) . ' Is Ready For Pickup',
                [
                    'type'=>'general',
                    'associated_id'=>$id,
                    'bfg_house_id'=>$bfg_house_id,
                    'collapse_tag'=>$bfg_house_id . '-meal-pickup-notification',
                    'data'=>[
                        'bfg_house_id'=>$bfg_house_id,
                        'type'=>'meal_pickup_notification'
                    ]
                ]
            );
        }

        return true;
    }

    public static function sendChatNotificationToStudent($house, $chef_user_who_sent, $chat_message) {
        if(!$house->enableChatNotification()) return false;

        $bfg_house_id = $house->id;
        return static::sendNotification(
            'house.' . $bfg_house_id . '.chat-message-sent-by-chef',
            'Chat Message From ' . $house->name . ' Chef',
            'Chef ' . $chef_user_who_sent->first_name . " sent a chat message in the house chat.",
            [
                'type'=>'chat',
                'associated_id'=>$chat_message->id,
                'bfg_house_id'=>$bfg_house_id,
                'collapse_tag'=>$bfg_house_id . '-chef-chat-message',
                'data'=>[
                    'bfg_house_id'=>$bfg_house_id,
                    'route'=>'/chat',
                    'type'=>'chat_message'
                ]
            ]
        );
    }

    public static function sendChatNotificationToChef($house, $student_user_who_sent, $chat_message) {
        if(!$house->enableChatNotification()) return false;
        if(!static::isValidTimeframeToSendNotification($house)) return false;

        $bfg_house_id = $house->id;
        return static::sendNotification(
            'house.' . $bfg_house_id . '.chat-message-sent-by-student',
            'Chat Message From ' . $house->name . ' BFG User',
            $student_user_who_sent->name . " sent a chat message in the house chat.",
            [
                'type'=>'chat',
                'associated_id'=>$chat_message->id,
                'bfg_house_id'=>$bfg_house_id,
                'backend_user_id'=>$house->chef_user_id,
                'collapse_tag'=>$bfg_house_id . '-student-chat-message',
                'data'=>[
                    'bfg_house_id'=>$bfg_house_id,
                    'route'=>'/chat/' . $bfg_house_id,
                    'type'=>'chat_message'
                ]
            ]
        );
    }

    public static function sendMenuDeniedNotification($house, $week_display) {
        if(!$house->enableMenuDeniedNotification()) return false;

        $bfg_house_id = $house->id;
        return static::sendNotification(
            'house.' . $bfg_house_id . '.menu-denied',
            $house->name . ' Menu Needs Changes For Dates ' . $week_display,
            'Your menu needs changes for dates ' . $week_display . '. Login to the website to make the changes',
            [
                'type'=>'menu_denied',
                'other_key'=>$week_display,
                'bfg_house_id'=>$bfg_house_id,
                'backend_user_id'=>$house->chef_user_id,
                'collapse_tag'=>$bfg_house_id . '-menu-denied',
                'data'=>[
                    'bfg_house_id'=>$bfg_house_id,
                    'type'=>'menu_denied'
                ]
            ]
        );
    }

    public static function sendSignupCutoff($house, $date, $meal_time, $person_count, $meal_summary_email) {
        if(!$house->enableSignupCutoffNotification()) return false;

        $date_display = date('m/d/Y', strtotime($date));
        $bfg_house_id = $house->id;
        return static::sendNotification(
            'house.' . $bfg_house_id . '.signup-cutoff',
            $house->name . ' Signup for ' . $meal_time . ' has closed',
            $meal_time . ' on ' . $date_display .' has closed with ' . $person_count . ' signed up',
            [
                'type'=>'signup_cutoff',
                'associated_id'=>$meal_summary_email->id,
                'bfg_house_id'=>$bfg_house_id,
                'backend_user_id'=>$house->chef_user_id,
                'collapse_tag'=>$bfg_house_id . '-signup-cutoff',
                'data'=>[
                    'bfg_house_id'=>$bfg_house_id,
                    'route'=>'/house-dashboard/' . $bfg_house_id,
                    'type'=>'signup_cutoff'
                ]
            ]
        );
    }

    public static function sendMenuDueNotification($house, $week_display, $timeframe_away) {
        if(!$house->enableMenuDeadlineNotification()) return false;

        $bfg_house_id = $house->id;
        return static::sendNotification(
            'house.' . $bfg_house_id . '.menu-due',
            $house->name . ' Menu Due For Dates ' . $week_display,
            'Your menu is due ' . $timeframe_away . ' . Login to the website to make it and submit.',
            [
                'type'=>'menu_deadline',
                'other_key'=>$week_display . '.' . $timeframe_away,
                'bfg_house_id'=>$bfg_house_id,
                'backend_user_id'=>$house->chef_user_id,
                'collapse_tag'=>$bfg_house_id . '-budget-deadline',
                'data'=>[
                    'bfg_house_id'=>$bfg_house_id,
                    'type'=>'menu_deadline'
                ]
            ]
        );
    }

    public static function sendBudgetDueNotification($house, $week_display, $timeframe_away, $display='budget') {
        if(!$house->enableBudgetDeadlineNotification()) return false;

        $bfg_house_id = $house->id;
        return static::sendNotification(
            'house.' . $bfg_house_id . '.budget-due',
            $house->name . ' Budget Due For Dates ' . $week_display,
            'Your '.$display.' is due ' . $timeframe_away . '. Once submitted make sure to check off the item on the website dashboard to stop receiving notifications.',
            [
                'type'=>'budget_deadline',
                'other_key'=>$week_display . '.' . $timeframe_away,
                'bfg_house_id'=>$bfg_house_id,
                'backend_user_id'=>$house->chef_user_id,
                'collapse_tag'=>$bfg_house_id . '-budget-deadline',
                'data'=>[
                    'bfg_house_id'=>$bfg_house_id,
                    'type'=>'budget_deadline'
                ]
            ]
        );
    }

    public static function sendSignupReminderToStudent($house, $user_id, $meal_time, $meal_datetime) {
        if(!$house->enableSignupReminderNotification()) return false;

        $bfg_house_id = $house->id;
        return static::sendNotification(
            'student.' . $user_id . '.meal-signup-reminder',
            'Signup For ' . $meal_time,
            'Make sure to signup for ' . $meal_time . ' on ' . date('m/d/Y', strtotime($meal_datetime)),
            [
                'type'=>'general',
                'other_key'=>strtolower($meal_time) . '-' . str_replace([' ', ':'], '-', $meal_datetime),
                'bfg_house_id'=>$bfg_house_id,
                'user_id'=>$user_id,
                'backend_user_id'=>0,
                'collapse_tag'=>$bfg_house_id . '-meal-signup-reminder',
                'data'=>[
                    'bfg_house_id'=>$bfg_house_id,
                    'type'=>'signup_reminder_to_student'
                ]
            ]
        );
    }

    public static function isValidTimeframeToSendNotification() {
        $start_time = Configurations::chefPushNotificationStartTime();
        $end_time = Configurations::chefPushNotificationEndTime();

        $today_s_time = strtotime(date('Y-m-d ' . $start_time));
        $today_e_time = strtotime(date('Y-m-d ' . $end_time));
        $now = strtotime('now');

        return $now >= $today_s_time && $now <= $today_e_time;
    }

    protected static function sendNotification($topic, $title, $body, $options=[]) {
        $is_debug = \Config::get('app.debug');

        // Don't broadcast when testing! Will be handy for future
        if($is_debug) {
            $topic .= '.debug';
        }

        $notification = [
            'title'=>$title,
            'body'=>$body,
            'icon'=>'notification_icon'
        ];
        $options = array_merge([
            'type'=>'general',
            'associated_id'=>0,
            'other_key'=>'',
            'bfg_house_id'=>0,
            'backend_user_id'=>0,
            'user_id'=>0,
            'collapse_tag'=>'bfg-notification',
            'data'=>[]
        ], $options);
        $collapse_tag = $options['collapse_tag'];
        $data = $options['data'];

        $messaging = (new Firebase\Factory())
            ->withServiceAccount(storage_path('raha/best-fed-greeks-firebase-adminsdk.json'))
            ->createMessaging();

        $message_data = [
            'topic'=>$topic,
            'notification'=>$notification,
            'data'=>$data,
            'android'=>[
                'collapse_key'=>$collapse_tag,
                'notification'=>[
                    'tag'=>$collapse_tag
                ]
            ],
            'apns'=>[
                'headers'=>[
                    'apns-collapse-id'=>$collapse_tag
                ],
                'payload'=>[
                    'aps'=>[
                        'thread-id'=>$collapse_tag
                    ],
                ]
            ]
        ];
        $message = CloudMessage::fromArray($message_data);
//print_r($message->jsonSerialize());

        $error = false;
        try {
            //$messaging->validate($message);
            $messaging->send($message);
        } catch (InvalidMessage $e) {
            $error = true;
            \Log::error(new \October\Rain\Exception\ApplicationException(print_r($e->errors(), true)));
        }
        catch(\Exception $e) {
            $error = true;
            \Log::error(new \October\Rain\Exception\ApplicationException($e->getMessage()));
        }

        $push_notification = static::create([
            'type'=>$options['type'],
            'associated_id'=>$options['associated_id'],
            'other_key'=>$options['other_key'],
            'topic'=>$topic,
            'bfg_house_id'=>$options['bfg_house_id'],
            'backend_user_id'=>$options['backend_user_id'],
            'user_id'=>$options['user_id'],
            'error'=>$error ? 1 : 0,
            'message_data'=>json_encode($message_data)
        ]);

        return !$error;
    }
}