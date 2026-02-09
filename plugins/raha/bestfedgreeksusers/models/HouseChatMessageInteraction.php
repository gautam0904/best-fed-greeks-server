<?php namespace RAHA\BestFedGreeksUsers\Models;

use Model;

/**
 * House Chat Message Interaction
 */
class HouseChatMessageInteraction extends Model
{
    /**
     * @var string The database table used by the model.
     */
    public $table = 'bfg_house_chat_message_interactions';

    /**
     * @var array Fillable fields
     */
    protected $fillable = [
        'bfg_house_id',
        'message_id',
        'interaction_type',
        'created_at',
        'updated_at'
    ];

    /**
     * @var array Relations
     */
    public $hasOne = [];
    public $hasMany = [];
    public $belongsTo = [
        'message'=>['RAHA\BestFedGreeksUsers\Models\HouseChatMessages', 'key'=>'message_id']
    ];
    public $belongsToMany = [];
    public $morphTo = [
        'interactor' => []
    ];
    public $morphOne = [];
    public $morphMany = [];
    public $attachOne = [];
    public $attachMany = [];
}