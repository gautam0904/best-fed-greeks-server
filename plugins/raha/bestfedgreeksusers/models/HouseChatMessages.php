<?php namespace RAHA\BestFedGreeksUsers\Models;

use Model;

/**
 * Meal Plan Model
 */
class HouseChatMessages extends Model
{
    /**
     * @var string The database table used by the model.
     */
    public $table = 'bfg_house_chat_messages';

    /**
     * @var array Fillable fields
     */
    protected $fillable = [
        'bfg_house_id',
        'message',
        'created_at',
        'updated_at'
    ];

    /**
     * @var array Relations
     */
    public $hasOne = [];
    public $hasMany = [
        //'interactions'=>['RAHA\BestFedGreeksUsers\Models\HouseChatMessageInteraction', 'key'=>'message_id']
    ];
    public $belongsTo = [];
    public $belongsToMany = [];
    public $morphTo = [
        'messageable' => []
    ];
    public $morphOne = [];
    public $morphMany = [];
    public $attachOne = [];
    public $attachMany = [];
}