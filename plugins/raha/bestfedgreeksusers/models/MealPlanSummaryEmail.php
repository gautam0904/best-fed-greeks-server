<?php namespace RAHA\BestFedGreeksUsers\Models;

use Model;

/**
 * Meal Plan Model
 */
class MealPlanSummaryEmail extends Model
{
    /**
     * @var string The database table used by the model.
     */
    public $table = 'bfg_meal_plan_summary_emails';

    /**
     * @var array Guarded fields
     */
    protected $guarded = ['*'];

    /**
     * @var array Fillable fields
     */
    protected $fillable = [
        'bfg_house_id',
        'type',
        'time_type',
        'cutoff_time',
        'contents',
        'created_at',
        'updated_at'
    ];

    /**
     * @var array Relations
     */
    public $hasOne = [];
    public $hasMany = [];
    public $belongsTo = [
        //'house'=>'RAHA\BestFedGreeksUsers\Models\House'
    ];
    public $belongsToMany = [];
    public $morphTo = [];
    public $morphOne = [];
    public $morphMany = [];
    public $attachOne = [];
    public $attachMany = [];
}