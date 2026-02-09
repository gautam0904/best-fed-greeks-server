<?php namespace RAHA\BFGMM\Controllers;

use Auth;
use Lang;
use Flash;
use Response;
use BackendMenu;
use BackendAuth;
use Backend\Classes\Controller;
use System\Classes\SettingsManager;

use RAHA\BFGMM\Models\Recipe;
use RAHA\BFGMM\Models\MenuDish;

class Recipes extends Controller
{
    public $implement = [
    	'Backend.Behaviors.ListController',
    	'Backend.Behaviors.FormController',
	    'Backend.Behaviors.RelationController'
	];

    public $listConfig = 'config_list.yaml';
    public $formConfig = 'config_form.yaml';
    public $relationConfig = 'config_relation.yaml';

    public $requiredPermissions = [
    	'raha.bfg_menu_management.recipes_access'
    ];

    /**
     * Constructor.
     */
    public function __construct()
    {
        parent::__construct();

        BackendMenu::setContext('Raha.Bfgmm', 'recipe', 'recipes');
        
        $user = $this->user;
        $super_chef = $user->hasAccess('raha.bfg_menu_management.recipes_admin');
        $this->vars['is_super_chef'] = $super_chef;
        $this->vars['user'] = $user;
    }

    public function index()
    {

        $this->asExtension('ListController')->index();
    }

    public function listExtendQuery($query){
        $query->where('status', 'Published');
    }


    public function formBeforeCreate($model) {
        $model['status'] = 'Published';
    }

    public function formBeforeSave($model) {
        $input = \Input::all();
        $user = $this->user;

        if(!$model->id) {
            $model->created_by = $user->id;
        }

        if(!$this->vars['is_super_chef'] && $user->id != $model->created_by) {
            throw new \October\Rain\Exception\ValidationException([
                'name'=>'Recipe "' . $input['Recipe']['name'] . '" is owned by another chef and cannot be updated'
            ]);
        }

        $model->updated_by = $user->id;

        if(array_key_exists('Recipe', $input) && array_key_exists('name', $input['Recipe'])) {
            $query = Recipe::where('name', $input['Recipe']['name']);

            if($model && $model->id) {
                $query->where('id', '!=', $model->id);
            }

            $has_model = !!$query->first();

            if($has_model) {
                throw new \October\Rain\Exception\ValidationException([
                    'name'=>'Recipe with name ' . $input['Recipe']['name'] . ' already exists. Consider updating the other recipe.'
                ]);
            }
        }
    }

    public function formAfterUpdate($model) {
        MenuDish::where('bfg_recipe_id', $model->id)
        ->update([
            'name'=>$model->name
        ]);
    }

    public function onPublish() {
    	$input = \Input::all();

    	Recipe::whereIn('id', $input['checked'])
		    ->update(['status' => 'Published']);

	    return $this->listRefresh();
    }

    public function onDeactivate() {
    	$input = \Input::all();

    	Recipe::whereIn('id', $input['checked'])
		    ->update(['status' => 'Inactive']);

	    return $this->listRefresh();
    }
}