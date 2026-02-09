<?php namespace RAHA\Sitemap;

use System\Classes\PluginBase;

/**
 * Sitemap Plugin Information File
 */
class Plugin extends PluginBase
{

    /**
     * @var array Plugin dependencies
     */
    public $require = ['RainLab.Sitemap'];

    /**
     * Returns information about this plugin.
     *
     * @return array
     */
    public function pluginDetails()
    {
        return [
            'name' => 'raha.sitemap::lang.plugin.name',
            'description' => 'raha.sitemap::lang.plugin.description',
            'author' => 'RAHA Digital',
            'icon' => 'icon-sitemap',
            'homepage'    => 'https://rahadigital.com'
        ];
    }
}
