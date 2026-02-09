<?php namespace Responsiv\Showcase\Components;

use Cms\Classes\Page;
use Cms\Classes\ComponentBase;
use Responsiv\Showcase\Models\Item as ShowcaseItem;

class Item extends ComponentBase
{

    /**
     * @var Responsiv\Showcase\Models\Item The item model used for display.
     */
    public $item;

    /**
     * @var string Reference to the page name for linking to categories.
     */
    public $categoryPage;

    public function componentDetails()
    {
        return [
            'name'        => 'responsiv.showcase::lang.settings.item_title',
            'description' => 'responsiv.showcase::lang.settings.item_description'
        ];
    }

    public function defineProperties()
    {
        return [
            'slug' => [
                'title'       => 'responsiv.showcase::lang.settings.item_slug',
                'description' => 'responsiv.showcase::lang.settings.item_slug_description',
                'default'     => '{{ :slug }}',
                'type'        => 'string'
            ],
            'categoryPage' => [
                'title'       => 'responsiv.showcase::lang.settings.item_category',
                'description' => 'responsiv.showcase::lang.settings.item_category_description',
                'type'        => 'dropdown',
                'default'     => 'showcase/category',
            ],
        ];
    }

    public function getCategoryPageOptions()
    {
        return Page::sortBy('baseFileName')->lists('baseFileName', 'baseFileName');
    }

    public function onRun()
    {
        $this->categoryPage = $this->page['categoryPage'] = $this->property('categoryPage');
        $this->item = $this->page['item'] = $this->loadItem();
    }

    protected function loadItem()
    {
        $slug = $this->property('slug');
        $item = ShowcaseItem::isVisible()->where('slug', $slug)->first();

        /*
         * Add a "url" helper attribute for linking to each category
         */
        if ($item && $item->categories->count()) {
            $item->categories->each(function($category){
                $category->setUrl($this->categoryPage, $this->controller);
            });
        }

        return $item;
    }

}