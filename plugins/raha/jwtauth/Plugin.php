<?php

namespace RAHA\JWTAuth;

use Config;
use System\Classes\PluginBase;
use System\Classes\SettingsManager;
use RAHA\JWTAuth\Models\Settings as PluginSettings;

/**
 * JWTAuth Plugin Information File.
 */
class Plugin extends PluginBase
{
    /**
     * Plugin dependencies.
     *
     * @var array
     */
    public $require = ['RainLab.User'];

    /**
     * Returns information about this plugin.
     *
     * @return array
     */
    public function pluginDetails()
    {
        return [
            'name'        => 'raha.jwtauth::lang.plugin.name',
            'description' => 'raha.jwtauth::lang.plugin.description',
            'author'      => 'Ricardo Lüders',
            'icon'        => 'icon-user-secret',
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
                'label'       => 'raha.jwtauth::lang.settings.menu_label',
                'description' => 'raha.jwtauth::lang.settings.menu_description',
                'category'    => SettingsManager::CATEGORY_USERS,
                'icon'        => 'icon-user-secret',
                'class'       => 'RAHA\JWTAuth\Models\Settings',
                'order'       => 600,
                'permissions' => ['raha.jwtauth.access_settings'],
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
            'raha.jwtauth.access_settings' => [
                'tab' => 'raha.jwtauth::lang.plugin.name',
                'label' => 'raha.jwtauth::lang.permissions.settings'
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
        $this->app->register(\RAHA\JWTAuth\Providers\AuthServiceProvider::class);
        $this->app->alias('JWTAuth', \RAHA\JWTAuth\Facades\JWTAuth::class);
    }
}
