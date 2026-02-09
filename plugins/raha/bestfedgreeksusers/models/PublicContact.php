<?php namespace RAHA\BestFedGreeksUsers\Models;

use Model;

/**
 * Public contact
 */
class PublicContact extends Model
{
    /**
     * @var string The database table used by the model.
     */
    public $table = 'bfg_public_contacts';

    /**
     * @var array Fillable fields
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'campus',
        'chapter',
        'chapter_size',
        'role_in_chapter',
        'how_did_you_hear_about_us',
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
    public $attachOne = [];
    public $attachMany = [];
}