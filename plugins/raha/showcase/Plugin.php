<?php

namespace Raha\Showcase;

use System\Classes\PluginBase;
use Event;
use Responsiv\Showcase\Controllers\Items as ItemsController;
use Responsiv\Showcase\Models\Item as ItemModel;

/**
 * PhotoTestimonials Plugin Information File
 */
class Plugin extends PluginBase
{
    public $require = ['Responsiv.Showcase'];

    /**
     * Returns information about this plugin.
     *
     * @return array
     */
    public function pluginDetails()
    {
        return [
            'name'        => 'RAHA Custom Showcase',
            'description' => 'This plugin is an extension to the Responsiv.Showcase plugin. This extension provides custom fields.',
            'author'      => 'raha',
            'icon'        => 'icon-file-image-o'
        ];
    }

    public function registerComponents()
    {
        return [
            'Raha\Showcase\Components\Brands' => 'showcaseBrands'
        ];
    }

    public function boot()
    {

        ItemModel::extend(function($model) {
            $model->belongsToMany['brands'] = [
                'Raha\Showcase\Models\Brands',
                'table' => 'raha_showcase_items_brands',
                'key'=>'item_id',
                'otherKey'=>'brand_id'
            ];
        });

        Event::listen('backend.form.extendFieldsBefore', function($widget) {
            if(! $widget->getController() instanceof ItemsController)
                return;

            $widget->secondaryTabs['fields']['brands'] = [
                'label'=>'Brands',
                'type'=>'relation',
                'nameFrom'=>'name',
                'tab'=>'responsiv.showcase::lang.item.tab_details'
            ];
        });
    }

}
