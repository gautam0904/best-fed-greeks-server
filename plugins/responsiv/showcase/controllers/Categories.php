<?php namespace Responsiv\Showcase\Controllers;

use Flash;
use Lang;
use BackendMenu;
use Backend\Classes\Controller;
use Responsiv\Showcase\Models\Category;

class Categories extends Controller
{
    public $implement = [
        'Backend.Behaviors.FormController',
        'Backend.Behaviors.ListController'
    ];

    public $formConfig = 'config_form.yaml';
    public $listConfig = 'config_list.yaml';

    public $requiredPermissions = ['responsiv.showcase.access_items'];

    public function __construct()
    {
        parent::__construct();

        BackendMenu::setContext('Responsiv.Showcase', 'showcase', 'categories');
    }

    /**
     * Deleted checked categories.
     */
    public function index_onDelete()
    {
        if (($checkedIds = post('checked')) && is_array($checkedIds) && count($checkedIds)) {

            foreach ($checkedIds as $userId) {
                if (!$category = Category::find($userId)) continue;
                $category->delete();
            }

            Flash::success(Lang::get('responsiv.showcase::lang.categories.delete_selected_success'));
        }
        else {
            Flash::error(Lang::get('responsiv.showcase::lang.categories.delete_selected_empty'));
        }

        return $this->listRefresh();
    }

}