<?php namespace RAHA\BestFedGreeksUsers\Models;

use Model;

/**
 * work with us contact
 */
class WorkWithUsContact extends Model
{
    /**
     * @var string The database table used by the model.
     */
    public $table = 'bfg_work_with_us_contacts';

    /**
     * @var array Fillable fields
     */
    protected $fillable = [
        'name',
        'email',
        'phone_number',
        'city',
        'state',
        'work_with_us_resume',
        'custom_message'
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
    public $attachOne = [
        'work_with_us_resume' => ['System\Models\File', 'public' => false]
    ];
    public $attachMany = [];
}