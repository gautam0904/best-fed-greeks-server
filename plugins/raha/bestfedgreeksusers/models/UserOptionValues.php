<?php namespace RAHA\BestFedGreeksUsers\Models;

use Model;

/**
 * User option values
 */
class UserOptionValues extends Model
{
    /**
     * @var string The database table used by the model.
     */
    public $table = 'bfg_user_option_values';

    /**
     * @var array Guarded fields
     */
    protected $guarded = ['*'];

    /**
     * @var array Fillable fields
     */
    protected $fillable = [
        'id',
        'user_id',
        'bfg_option_value',
        'created_at'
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
