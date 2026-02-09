<?php namespace RAHA\BestFedGreeksUsers\Models;

use Model;

/**
 * Meal Plan Repeat Model
 */
class MealPlanRepeat extends Model
{
    /**
     * @var string The database table used by the model.
     */
    public $table = 'bfg_meal_plan_repeats';

    /**
     * @var array Guarded fields
     */
    protected $guarded = ['*'];

    /**
     * @var array Fillable fields
     */
    protected $fillable = [
        'user_id',
        'type',
        'time_type',
        'time_slot',
        'bring_guest',
        'created_at',
        'updated_at'
    ];

    /**
     * @var array Relations
     */
    public $hasOne = [];
    public $hasMany = [];
    public $belongsTo = [
        'user'=>'RAHA\BestFedGreeksUsers\Models\User'
    ];
    public $belongsToMany = [];
    public $morphTo = [];
    public $morphOne = [];
    public $morphMany = [];
    public $attachOne = [];
    public $attachMany = [];
}
