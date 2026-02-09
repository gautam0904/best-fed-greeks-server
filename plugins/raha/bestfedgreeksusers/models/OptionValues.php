<?php namespace RAHA\BestFedGreeksUsers\Models;

use Model;

/**
 * Options values
 */
class OptionValues extends Model
{
    /**
     * @var string The database table used by the model.
     */
    public $table = 'bfg_option_values';

    /**
     * @var array Guarded fields
     */
    protected $guarded = ['*'];

    /**
     * @var array Fillable fields
     */
    protected $fillable = [
        'id',
        'type',
        'name',
        'active',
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
