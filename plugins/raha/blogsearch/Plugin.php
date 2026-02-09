<?php namespace RAHA\BlogSearch;

use System\Classes\PluginBase;
use System\Classes\PluginManager;

/**
 * blogSearch Plugin Information File
 */
class Plugin extends PluginBase
{
    /**
     * @var array Plugin dependencies
     */
    public $require = [ 'RAHA.Blog' ];

    /**
     * Returns information about this plugin.
     *
     * @return array
     */
    public function pluginDetails()
    {
        return [
            'name'        => 'Blog Search',
            'description' => 'Adds a search function to your blog',
            'author'      => 'RAHA Digital',
            'icon'        => 'icon-search'
        ];
    }

    /**
     * @return array
     */
    public function registerComponents()
    {
        return [
            'RAHA\BlogSearch\Components\SearchForm' => 'searchForm'
        ];
    }
}
