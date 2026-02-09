<?php namespace Responsiv\Showcase\Components;

use Redirect;
use Cms\Classes\Page;
use Cms\Classes\ComponentBase;
use Responsiv\Showcase\Models\Item as ShowcaseItem;
use Responsiv\Showcase\Models\Category as ShowcaseCategory;

class Items extends ComponentBase
{
    public $items;
    public $itemPage;
    public $pageParam;
    public $category;
    public $categoryPage;
    public $noItemsMessage;
    public $itemPageIdParam;
    public $categoryPageIdParam;

    public function componentDetails()
    {
        return [
            'name'        => 'responsiv.showcase::lang.settings.items_title',
            'description' => 'responsiv.showcase::lang.settings.items_description'
        ];
    }

    public function defineProperties()
    {
        return [
            'pageNumber' => [
                'title'       => 'responsiv.showcase::lang.settings.items_pagination',
                'description' => 'responsiv.showcase::lang.settings.items_pagination_description',
                'type'        => 'string',
                'default'     => '{{ :page }}',
            ],
            'categoryFilter' => [
                'title'       => 'responsiv.showcase::lang.settings.items_filter',
                'description' => 'responsiv.showcase::lang.settings.items_filter_description',
                'type'        => 'string',
                'default'     => ''
            ],
            'itemsPerPage' => [
                'title'             => 'responsiv.showcase::lang.settings.items_per_page',
                'type'              => 'string',
                'validationPattern' => '^[0-9]+$',
                'validationMessage' => 'responsiv.showcase::lang.settings.items_per_page_validation',
                'default'           => '10',
            ],
            'noItemsMessage' => [
                'title'        => 'responsiv.showcase::lang.settings.items_no_items',
                'description'  => 'responsiv.showcase::lang.settings.items_no_items_description',
                'type'         => 'string',
                'default'      => 'No items found',
                'showExternalParam' => false
            ],
            'sortOrder' => [
                'title'       => 'responsiv.showcase::lang.settings.items_order',
                'description' => 'responsiv.showcase::lang.settings.items_order_description',
                'type'        => 'dropdown',
                'default'     => 'published_at desc'
            ],
            'categoryPage' => [
                'title'       => 'responsiv.showcase::lang.settings.items_category',
                'description' => 'responsiv.showcase::lang.settings.items_category_description',
                'type'        => 'dropdown',
                'default'     => 'showcase/category',
                'group'       => 'Links',
            ],
            'itemPage' => [
                'title'       => 'responsiv.showcase::lang.settings.items_item',
                'description' => 'responsiv.showcase::lang.settings.items_item_description',
                'type'        => 'dropdown',
                'default'     => 'showcase/item',
                'group'       => 'Links',
            ],
        ];
    }

    public function getCategoryPageOptions()
    {
        return Page::sortBy('baseFileName')->lists('baseFileName', 'baseFileName');
    }

    public function getItemPageOptions()
    {
        return Page::sortBy('baseFileName')->lists('baseFileName', 'baseFileName');
    }

    public function getSortOrderOptions()
    {
        return ShowcaseItem::$allowedSortingOptions;
    }

    public function onRun()
    {
        $this->prepareVars();

        $this->category = $this->page['category'] = $this->loadCategory();
        $this->items = $this->page['items'] = $this->listItems();

        /*
         * If the page number is not valid, redirect
         */
        if ($pageNumberParam = $this->paramName('pageNumber')) {
            $currentPage = $this->property('pageNumber');

            if ($currentPage > ($lastPage = $this->items->lastPage()) && $currentPage > 1)
                return Redirect::to($this->currentPageUrl([$pageNumberParam => $lastPage]));
        }
    }

    protected function prepareVars()
    {
        $this->pageParam = $this->page['pageParam'] = $this->paramName('pageNumber');
        $this->noItemsMessage = $this->page['noItemsMessage'] = $this->property('noItemsMessage');

        /*
         * Page links
         */
        $this->itemPage = $this->page['itemPage'] = $this->property('itemPage');
        $this->categoryPage = $this->page['categoryPage'] = $this->property('categoryPage');
    }

    protected function listItems()
    {
        $categories = $this->category ? $this->category->id : null;

        /*
         * List all the items, eager load their categories
         */
        $items = ShowcaseItem::with('categories')->listFrontEnd([
            'page'       => $this->property('pageNumber'),
            'sort'       => $this->property('sortOrder'),
            'perPage'    => $this->property('itemsPerPage'),
            'categories' => $categories
        ]);

        /*
         * Add a "url" helper attribute for linking to each item and category
         */
        $items->each(function($item){
            $item->setUrl($this->itemPage, $this->controller);

            $item->categories->each(function($category){
                $category->setUrl($this->categoryPage, $this->controller);
            });
        });

        return $items;
    }

    protected function loadCategory()
    {
        if (!$categoryId = $this->property('categoryFilter'))
            return null;

        if (!$category = ShowcaseCategory::whereSlug($categoryId)->first())
            return null;

        return $category;
    }
}