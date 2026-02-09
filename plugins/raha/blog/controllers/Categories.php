<?php namespace RAHA\Blog\Controllers;

use BackendMenu;
use Backend\Classes\Controller;
use Flash;
use RAHA\Blog\Models\Category;

class Categories extends Controller
{
    public $requiredPermissions = ['raha.blog.access_blog_posts'];

    public $implement = [
        'Backend.Behaviors.FormController',
        'Backend.Behaviors.ListController'
    ];

    public $formConfig = 'config_form.yaml';
    public $listConfig = 'config_list.yaml';

    public function __construct()
    {
        parent::__construct();

        BackendMenu::setContext('RAHA.Blog', 'blog', 'categories');
    }

    public function index_onDelete()
    {
        if (($checkedIds = post('checked')) && is_array($checkedIds) && count($checkedIds)) {
            $plural = 'y';
            if (count($checkedIds) > 1) {
                $plural = 'ies';
            }
            foreach ($checkedIds as $categoryId) {
                if (!$category = Category::find($categoryId)) continue;

                $category->delete();
            }

            Flash::success('Categor'.$plural.' Successfully Deleted.');
        }

        return $this->listRefresh();
    }
}