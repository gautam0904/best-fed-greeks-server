<?php namespace Responsiv\Showcase;

use Lang;
use Backend;
use Controller;
use System\Classes\PluginBase;

class Plugin extends PluginBase
{
    public function pluginDetails()
    {
        return [
            'name'        => 'responsiv.showcase::lang.plugin.name',
            'description' => 'responsiv.showcase::lang.plugin.description',
            'author'      => 'responsiv.showcase::lang.plugin.author',
            'icon'        => 'icon-briefcase'
        ];
    }

    public function registerComponents()
    {
        return [
            'Responsiv\Showcase\Components\Item'       => 'showcaseItem',
            'Responsiv\Showcase\Components\Items'      => 'showcaseItems',
            'Responsiv\Showcase\Components\Categories' => 'showcaseCategories',
        ];
    }

    public function registerNavigation()
    {
        return [
            'showcase' => [
                'label'       => 'responsiv.showcase::lang.plugin.name',
                'url'         => Backend::url('responsiv/showcase/items'),
                'icon'        => 'icon-briefcase',
                'iconSvg'     => 'plugins/responsiv/showcase/assets/images/briefcase-icon.svg',
                'permissions' => ['responsiv.showcase.*'],
                'order'       => 400,
            ]
        ];
    }

    public function registerPermissions()
    {
        return [
            'responsiv.showcase.access_items' => [
                'tab' => 'responsiv.showcase::lang.permissions.tab',
                'label' => 'responsiv.showcase::lang.permissions.access_items'
            ],
        ];
    }
}