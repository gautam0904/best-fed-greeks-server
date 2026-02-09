<?php namespace RAHA\BestFedGreeksUsers\Models;

use Model;

/**
 * User option values
 */
class TechnicalSupport extends Model
{
    /**
     * @var string The database table used by the model.
     */
    public $table = 'bfg_technical_support';

    /**
     * @var array Guarded fields
     */
    protected $guarded = ['*'];

    /**
     * @var array Fillable fields
     */
    protected $fillable = [
        'user_id',
        'email',
        'bfg_house_id',
        'house_name',
        'college',
        'issue',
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
