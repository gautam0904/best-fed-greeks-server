<?php namespace RAHA\BestFedGreeksUsers\Models;

use Model;

/**
 * Meal like Model
 */
class MealLike extends Model
{
    /**
     * @var string The database table used by the model.
     */
    public $table = 'bfg_meal_likes';

    /**
     * @var array Fillable fields
     */
    protected $fillable = [
        'bfg_house_id',
        'user_id',
        'meal_date',
        'meal_type',
        'like_flag',
        'created_at',
        'updated_at'
    ];

    /**
     * @var array Relations
     */
    public $hasOne = [
        'user'=>['RAHA\BestFedGreeksUsers\Models\User', 'key'=>'id', 'otherKey'=>'user_id']
    ];
    public $hasMany = [];
    public $belongsTo = [];
    public $belongsToMany = [];
    public $morphTo = [];
    public $morphOne = [];
    public $morphMany = [];
    public $attachOne = [];
    public $attachMany = [];
}