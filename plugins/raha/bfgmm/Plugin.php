<?php

namespace RAHA\BFGMM;

use Backend;
use Backend\Models\User as UserModel;

class Plugin extends \System\Classes\PluginBase
{

    public function boot() {
        UserModel::extend(function ($model) {
            $model->belongsToMany['houses'] = [
                'RAHA\BestFedGreeksUsers\Models\House',
                'table'=>'bfg_backend_user_houses',
                'key'=>'backend_user_id',
                'otherKey'=>'bfg_house_id'
            ];
        });
    }

    public function pluginDetails()
    {
        return [
            'name' => 'Best Fed Greeks Menu Management Plugin',
            'description' => 'Chef Users and Menu Management ',
            'author' => 'RAHA Digital',
            'icon' => 'icon-leaf'
        ];
    }

    public function registerComponents()
    {
        return [
            'RAHA\BFGMM\Components\Recipes' => 'recipes',
            'RAHA\BFGMM\Components\Recipe' => 'recipe'
        ];
    }

	public function registerPermissions()
    {
        return [
            'raha.bfg_menu_management.dashboard_access' => [
                'tab'   => 'Menu Management',
                'label' => 'Chef Dashboard'
            ],
            'raha.bfg_menu_management.view_comments_and_rating_users' => [
                'tab'   => 'Menu Management',
                'label' => 'View Comments and Rating Users'
            ],
            'raha.bfg_menu_management.menu_builder_access' => [
                'tab'   => 'Menu Management',
                'label' => 'Menu Builder Access'
            ],
            'raha.bfg_menu_management.menu_builder_admin' => [
                'tab'   => 'Menu Management',
                'label' => 'Menu Builder Admin'
            ],
            'raha.bfg_menu_management.recipes_access' => [
                'tab'   => 'Menu Management',
                'label' => 'Recipes'
            ],
            'raha.bfg_menu_management.recipes_admin' => [
                'tab'   => 'Menu Management',
                'label' => 'Recipes Admin'
            ]
        ];
    }

    public function registerNavigation()
    {
        return [
            'dashboard' => [
                'label'       => 'Dashboard',
                'url'         => Backend::url('raha/bfgmm/dashboard/index'),
                'icon'        => 'icon-dashboard',
                'permissions' => ['raha.bfg_menu_management.dashboard_access'],
                'order'       => 500,
            ],
            'recipes' => [
                'label'       => 'Recipes',
                'url'         => Backend::url('raha/bfgmm/recipes/index'),
                'icon'        => 'icon-folder-open',
                'permissions' => ['raha.bfg_menu_management.recipes_access'],
                // 'order'       => 500,
            ],
            'menu'=>[
                'label'=>'Menu Builder',
                'url'         => Backend::url('raha/bfgmm/menubuilder/index'),
                'icon'        => 'icon-calendar',
                'permissions' => ['raha.bfg_menu_management.menu_builder_access']
            ]
        ];
    }
}