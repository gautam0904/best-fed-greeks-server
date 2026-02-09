<?php namespace Raha\Showcase\Models;

use Models;

class Brands extends Model
{
    /**
     * @var string The database table used by the model.
     */
    protected $table = 'raha_showcase_brands';

    /**
     * @var array Validation rules
     */
    public $rules = [
        //'name' => 'required|between:2,128|unique:backend_user_groups',
    ];

    /**
     * @var array Relations
     */
    public $belongsToMany = [
        'items' => ['Responsive\Showcase\Models\Item', 'table' => 'raha_showcase_items_brands', 'key'=>'brand_id', 'otherKey'=>'item_id']
    ];
}
