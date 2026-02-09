<?php namespace RAHA\Blog\Controllers;

use BackendMenu;
use Backend\Classes\Controller;
use Flash;
use RAHA\Blog\Models\Tag;

class Tags extends Controller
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

        BackendMenu::setContext('RAHA.Blog', 'blog', 'tags');
    }

    public function index_onDelete()
    {
        if (($checkedIds = post('checked')) && is_array($checkedIds) && count($checkedIds)) {
            $plural = null;
            if (count($checkedIds) > 1) {
                $plural = 's';
            }
            foreach ($checkedIds as $tagId) {
                if (!$tag = Tag::find($tagId)) continue;

                $tag->delete();
            }

            Flash::success('Tag'.$plural.' Successfully Deleted.');
        }

        return $this->listRefresh();
    }
}