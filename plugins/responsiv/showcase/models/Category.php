<?php namespace Responsiv\Showcase\Models;

use Str;
use Model;
use Responsiv\Showcase\Models\Item;

class Category extends Model
{
    use \October\Rain\Database\Traits\Validation;

    public $table = 'responsiv_showcase_categories';
    public $implement = ['@RainLab.Translate.Behaviors.TranslatableModel'];

    /*
     * Validation
     */
    public $rules = [
        'name' => 'required',
        'slug' => ['required', 'between:3,64', 'regex:/^[a-z0-9\/\:_\-\*\[\]\+\?\|]*$/i', 'unique:responsiv_showcase_categories'],
        'code' => 'unique:responsiv_showcase_categories',
    ];

    /**
     * @var array Attributes that support translation, if available.
     */
    public $translatable = ['name', 'content', 'description'];

    public $belongsToMany = [
        'items' => ['Responsiv\Showcase\Models\Item', 'table' => 'responsiv_showcase_items_categories', 'order' => 'completed_at desc', 'scope' => 'isVisible']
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