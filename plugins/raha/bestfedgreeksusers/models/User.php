<?php namespace RAHA\BestFedGreeksUsers\Models;

use Model;

use RAHA\BestFedGreeksUsers\Models\MealPlan;
use RAHA\BestFedGreeksUsers\Models\MealPlanRepeat;

/**
 * House Model
 */
class User extends \RainLab\User\Models\User
{
    /**
     * @var string The database table used by the model.
     */
    public $table = 'users';

    /**
     * @var array Guarded fields
     */
    protected $guarded = ['*'];

    /**
     * @var array Fillable fields
     */

    protected $fillable = [
        'name',
        'surname',
        'allergies',
        'dietary_preferences',
        'bfg_house_id',
        'login',
        'username',
        'live_out_designation',
        'email',
        'password',
        'password_confirmation'
    ];

    /**
     * @var array Relations
     */
    public $hasOne = [];
    public $hasMany = [
        'meal_plan'=>'RAHA\BestFedGreeksUsers\Models\MealPlan'
    ];
    public $belongsTo = [
        'house'=>['RAHA\BestFedGreeksUsers\Models\House', 'key'=>'bfg_house_id']
    ];
    public $belongsToMany = [
        'option_values'=>[
            'RAHA\BestFedGreeksUsers\Models\OptionValues',
            'table'=>'bfg_user_option_values',
            'key'=>'user_id',
            'otherKey'=>'bfg_option_value_id'
        ]
    ];
    public $morphTo = [];
    public $morphOne = [];
    public $morphMany = [
        'messageable' => ['RAHA\BestFedGreeksUsers\Models\HouseChatMessages', 'name' => 'messageable'],
        'interactions' => ['RAHA\BestFedGreeksUsers\Models\HouseChatMessageInteraction', 'name' => 'interactor']
    ];
    public $attachOne = [];
    public $attachMany = [];

    public function reachedMealLimitThisWeek($repeat=false) {
        if(!$this->live_out_designation) return false;

        $current_amount = 0;
        $max_amount = $this->house->max_live_out_meals_per_week;
        $reached = false;
        // Count repeats as a group. Cannot have more than 3 repeats if max meals of house is 3
        if($repeat) {
            $current_amount = MealPlanRepeat::where('user_id', $this->id)->count();
        }
        else {
            $str_to_time_arg = strtolower(date('l')) === 'monday' ? 'this monday' : 'last monday';
            $monday_date_time = strtotime($str_to_time_arg);

            $dates = [];
            for($i = 0; $i < 7; $i++) {
                $dates[] = date('Y-m-d 00:00:00', strtotime($i ? '+' . $i . ' days' : 'now', $monday_date_time));
            }

            $current_amount = MealPlan::where('user_id', $this->id)
                ->whereIn('date', $dates)
                ->count();
        }

        return $current_amount >= $max_amount;
    }
}