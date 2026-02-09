<?php namespace Raha\Showcase\Models;

use Model;

class Brands extends Model
{
    /**
     * @var string The database table used by the model.
     */
    protected $table = 'raha_showcase_brands';

    /*
     * Validation
     */
    public $rules = [
        'name' => 'required',
        'slug' => ['required', 'between:3,64', 'regex:/^[a-z0-9\/\:_\-\*\[\]\+\?\|]*$/i', 'unique:raha_showcase_brands'],
        //'code' => 'unique:raha_showcase_brands',
    ];

    /**
     * @var array Relations
     */
    public $belongsToMany = [
        'items' => ['Responsiv\Showcase\Models\Item', 'table' => 'raha_showcase_items_brands', 'key'=>'item_id', 'otherKey'=>'brand_id']
    ];

    protected $guarded = [];

    public function beforeValidate()
    {
        // Generate a URL slug for this model
        if (!$this->exists && !$this->slug)
            $this->slug = Str::slug($this->name);
    }

    public function getItemCountAttribute()
    {
        return $this->items()->count();
    }

    /**
     * Sets the "url" attribute with a URL to this object
     * @param string $pageName
     * @param Cms\Classes\Controller $controller
     */
    public function setUrl($pageName, $controller)
    {
        $params = [
            'id' => $this->id,
            'slug' => $this->slug,
        ];

        return $this->url = $controller->pageUrl($pageName, $params);
    }
}
