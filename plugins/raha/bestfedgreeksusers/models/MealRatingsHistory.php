<?php namespace RAHA\BestFedGreeksUsers\Models;

use Model;

/**
 * Meal Plan Model
 */
class MealRatingsHistory extends Model
{
    /**
     * @var string The database table used by the model.
     */
    public $table = 'bfg_meal_ratings_history';

    /**
     * @var array Fillable fields
     */
    protected $fillable = [
        'bfg_house_id',
        'user_id',
        'meal_date',
        'meal_type',
        'score',
        'total_score',
        'feedback',
        'created_at',
        'updated_at'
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
}