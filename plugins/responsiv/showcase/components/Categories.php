<?php namespace Responsiv\Showcase\Components;

use Db;
use App;
use Lang;
use Request;
use Cms\Classes\Page;
use Cms\Classes\ComponentBase;
use Responsiv\Showcase\Models\Category as ShowcaseCategory;

class Categories extends ComponentBase
{
    /**
     * @var Collection A collection of categories to display
     */
    public $categories;

    /**
     * @var string Reference to the page name for linking to categories.
     */
    public $categoryPage;

    /**
     * @var string Reference to the current category slug.
     */
    public $currentCategorySlug;

    public function componentDetails()
    {
        return [
            'name'        => 'responsiv.showcase::lang.settings.category_title',
            'description' => 'responsiv.showcase::lang.settings.category_description'
        ];
    }

    public function defineProperties()
    {
        return [
            'slug' => [
                'title'       => 'responsiv.showcase::lang.settings.category_slug',
                'description' => 'responsiv.showcase::lang.settings.category_slug_description',
                'default'     => '{{ :slug }}',
                'type'        => 'string'
            ],
            'displayEmpty' => [
                'title'       => 'responsiv.showcase::lang.settings.category_display_empty',
                'description' => 'responsiv.showcase::lang.settings.category_display_empty_description',
                'type'        => 'checkbox',
                'default'     => 0
            ],
            'categoryPage' => [
                'title'       => 'responsiv.showcase::lang.settings.category_page',
                'description' => 'responsiv.showcase::lang.settings.category_page_description',
                'type'        => 'dropdown',
                'default'     => 'showcase/category',
                'group'       => 'Links',
            ],
        ];
    }


    public function getCategoryPageOptions()
    {
        return Page::sortBy('baseFileName')->lists('baseFileName', 'baseFileName');
    }

    public function onRun()
    {
        $this->currentCategorySlug = $this->page['currentCategorySlug'] = $this->property('slug');
        $this->categoryPage = $this->page['categoryPage'] = $this->property('categoryPage');
        $this->categories = $this->page['categories'] = $this->loadCategories();
    }

    protected function loadCategories()
    {
        $categories = ShowcaseCategory::orderBy('name');
        if (!$this->property('displayEmpty')) {
            $categories->whereExists(function($query) {
                $query->select(Db::raw(1))
                ->from('responsiv_showcase_items_categories')
                ->join('responsiv_showcase_items', 'responsiv_showcase_items.id', '=', 'responsiv_showcase_items_categories.item_id')
                ->whereNotNull('responsiv_showcase_items.is_visible')
                ->where('responsiv_showcase_items.is_visible', '=', 1)
                ->whereRaw('responsiv_showcase_categories.id = responsiv_showcase_items_categories.category_id');
            });
        }

        $categories = $categories->get();

        /*
         * Add a "url" helper attribute for linking to each category
         */
        $categories->each(function($category){
            $category->setUrl($this->categoryPage, $this->controller);
        });

        return $categories;
    }

}