<?php namespace RAHA\BFGMM\Components;


use Cms\Classes\ComponentBase;

use RAHA\BFGMM\Models\Recipe;

use Request;

class Recipes extends ComponentBase
{

	public $recipes = [];
	public $currentPage = 1;
    public $search = '';
    public $dish_types = [];

    protected $dish_type_x_id = [
        'breakfast'=>1,
        'lunch'=>2,
        'dinner'=>3,
        'brunch'=>4,
        'sides'=>5,
        'entree'=>6,
        'desserts'=>7
    ];

	public function componentDetails()
    {
        return [
            'name'        => 'Recipes',
            'description' => 'List recipes'
        ];
    }

    public function defineProperties()
    {
    	return [];
    }

    public function onRun() {
        $this->search = $this->page['search'] = Request::input('search');

        $this->dish_types = $this->page['dish_types'] = explode(',', Request::input('dish_types', ''));
    	$this->recipes = $this->page['recipes'] = $this->loadRecipes();
    }

    public function getNextRecipes() {
    	$this->currentPage++;
    	$this->recipes = $this->page['recipes'] = $this->loadRecipes();
    	return true;
    }

    protected function loadRecipes() {
    	$recipes = Recipe::where('public', 1)->where('status', 'Published');

        if($this->search) {
            $search = $this->search;
            $recipes->where(function($query) use ($search) {
                $query->orWhere('name', 'LIKE', '%'.$search.'%');
                $query->orWhere('description', 'LIKE', '%'.$search.'%');
                $query->orWhere('ingredients', 'LIKE', '%'.$search.'%');
                $query->orWhere('directions', 'LIKE', '%'.$search.'%');
            });
        }

        if($this->dish_types && count($this->dish_types) > 0) {
            $ids = [];

            foreach($this->dish_types as $dish_type) {
                $id = array_get($this->dish_type_x_id, $dish_type, 0);

                if($id) {
                    $ids[] = $id;
                }
            }

            if(count($ids) > 0) {
                $recipes->whereIn('bfg_recipe_category_id', $ids);
            }
        }

    	$recipes->orderBy('name');

    	return $recipes->paginate(10, Request::input('page', $this->currentPage))->appends(
            \Input::except('page')
        );
    }
}