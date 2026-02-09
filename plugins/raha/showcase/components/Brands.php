<?php namespace Raha\Showcase\Components;

use Db;
use App;
use Lang;
use Request;
use Cms\Classes\Page;
use Cms\Classes\ComponentBase;
use Raha\Showcase\Models\Brands as ShowcaseBrands;

class Brands extends ComponentBase
{
    /**
     * @var Collection A collection of brands to display
     */
    public $brands;

    /**
     * @var string Reference to the page name for linking to brands.
     */
    public $brandPage;

    /**
     * @var string Reference to the current category slug.
     */
    public $currentBrandSlug;

    public function componentDetails()
    {
        return [
            'name'        => 'Brands',
            'description' => 'Brands'
        ];
    }

    public function defineProperties()
    {
        return [
            'slug' => [
                'title'       => 'Slug',
                'description' => 'Slug to use for filtering',
                'default'     => '{{ :slug }}',
                'type'        => 'string'
            ],
            'displayEmpty' => [
                'title'       => 'Display Empty',
                'description' => 'Display all brands or only ones selected',
                'type'        => 'checkbox',
                'default'     => 0
            ],
            'brandPage' => [
                'title'       => 'Brand page',
                'description' => 'Page for brands',
                'type'        => 'dropdown',
                'default'     => 'showcase/brand',
                'group'       => 'Links',
            ],
        ];
    }


    public function getBrandPageOptions()
    {
        return Page::sortBy('baseFileName')->lists('baseFileName', 'baseFileName');
    }

    public function onRun()
    {
        $this->currentBrandSlug = $this->page['currentBrandSlug'] = $this->property('slug');
        $this->brandPage = $this->page['brandPage'] = $this->property('brandPage');
        $this->brands = $this->page['brands'] = $this->loadBrands();
    }

    protected function loadBrands()
    {
        $brands = ShowcaseBrands::orderBy('name');
        if (!$this->property('displayEmpty')) {
            $brands->whereExists(function($query) {
                $query->select(Db::raw(1))
                ->from('raha_showcase_items_brands')
                ->join('responsiv_showcase_items', 'responsiv_showcase_items.id', '=', 'raha_showcase_items_brands.item_id')
                ->whereNotNull('responsiv_showcase_items.is_visible')
                ->where('responsiv_showcase_items.is_visible', '=', 1)
                ->whereRaw('raha_showcase_brands.id = raha_showcase_items_brands.brand_id');
            });
        }

        $brands = $brands->get();

        /*
         * Add a "url" helper attribute for linking to each category
         */
        $brands->each(function($brand){
            $brand->setUrl($this->brandPage, $this->controller);
        });

        return $brands;
    }

}