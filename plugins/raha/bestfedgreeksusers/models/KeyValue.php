<?php namespace RAHA\BestFedGreeksUsers\Models;

use Model;

/**
 * Key Value
 */
class KeyValue extends Model
{
    /**
     * @var string The database table used by the model.
     */
    public $table = 'bfg_key_values';

    /**
     * @var array Guarded fields
     */
    protected $guarded = ['*'];

    /**
     * @var array Fillable fields
     */
    protected $fillable = [
        'id',
        'key',
        'value',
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
