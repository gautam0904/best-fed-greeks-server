<?php

namespace RAHA\Cors;

use Config;
use System\Classes\PluginBase;
use System\Classes\SettingsManager;
use RAHA\Cors\Models\Settings as PluginSettings;

/**
 * CORS Plugin Information File.
 */
class Plugin extends PluginBase
{
    /**
     * @var boolean Determine if this plugin should have elevated privileges.
     */
    public $elevated = true;

    /**
     * Returns information about this plugin.
     *
     * @return array
     */
    public function pluginDetails()
    {
        return [
            'name'        => 'raha.cors::lang.plugin.name',
            'description' => 'raha.cors::lang.plugin.description',
            'author'      => 'RAHA',
            'icon'        => 'icon-exchange',
        ];
    }

    /**
     * Register the plugin settings
     *
     * @return array
     */
    public function registerSettings()
    {
        return [
            'settings' => [
                'label'       => 'raha.cors::lang.settings.menu_label',
                'description' => 'raha.cors::lang.settings.menu_description',
                'category'    => SettingsManager::CATEGORY_MISC,
                'icon'        => 'icon-exchange',
                'class'       => 'RAHA\Cors\Models\Settings',
                'order'       => 600,
                'permissions' => ['raha.cors.access_settings'],
            ]
        ];
    }

    /**
     * Register the plugin permissions
     *
     * @return array
     */
    public function registerPermissions()
    {
        return [
            'raha.cors.access_settings' => [
                'tab' => 'raha.cors::lang.plugin.name',
                'label' => 'raha.cors::lang.permissions.settings'
            ]
        ];
    }

    /**
     * Register method, called when the plugin is first registered.
     *
     * @return void
     */
    public function register()
    {
        $this->app->register(\RAHA\Cors\Providers\CorsServiceProvider::class);
        $this->app['router']->middleware('cors', \Barryvdh\Cors\HandleCors::class);
        $this->app['router']->prependMiddlewareToGroup('api', \Barryvdh\Cors\HandleCors::class);
    }
}
