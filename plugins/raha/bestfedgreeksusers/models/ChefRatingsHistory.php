<?php namespace RAHA\BestFedGreeksUsers\Models;

use Model;

/**
 * Meal Plan Model
 */
class ChefRatingsHistory extends Model
{
    /**
     * @var string The database table used by the model.
     */
    public $table = 'bfg_chef_ratings_history';

    /**
     * @var array Fillable fields
     */
    protected $fillable = [
        'bfg_house_id',
        'chef_user_id',
        'user_id',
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