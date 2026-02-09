<?php namespace RAHA\BFGMM\Components;


use Cms\Classes\ComponentBase;

use RAHA\BFGMM\Models\Recipe as RecipeModel;
use RAHA\BFGMM\Models\UnitOfMeasurement;

class Recipe extends ComponentBase
{

	public $recipe = [];
    public $ingredients = [];
    public $backUrl = '';

	public function componentDetails()
    {
        return [
            'name'        => 'Recipe',
            'description' => 'Render recipe'
        ];
    }

    public function defineProperties()
    {
    	return [
            'slug' => [
                'description' => 'Recipe slug',
                'title'       => 'Slug',
                'default'     => ':slug',
                'type'        => 'string'
            ],
        ];
    }

    public function onRun() {
    	$this->recipe = $this->page['recipe'] = $this->loadRecipe();
        $this->backUrl = $this->page['backUrl'] = array_get($_SERVER, 'HTTP_REFERER', '') ? array_get($_SERVER, 'HTTP_REFERER', '') : '/recipes';

        if($this->recipe && $this->recipe->ingredients) {
            $record = $this->recipe;
            $ingredients = is_string($record['ingredients']) ? json_decode($record['ingredients'], true) : $record['ingredients'];
            $uom = UnitOfMeasurement::query()->get()->groupBy('id');
            $uom = $uom->toArray();

            foreach($ingredients as &$ingredient) {
                if(array_key_exists($ingredient['bfg_unit_of_measurement_id'], $uom)) {
                    $ingredient['uom'] = $uom[$ingredient['bfg_unit_of_measurement_id']][0]['name'];
                } else {
                    $ingredient['uom'] = 'N/A';
                }
            }
            unset($ingredient);

            $this->ingredients = $this->page['ingredients'] = $ingredients;
        }
        else {
            $this->page['ingredients'] = [];
        }
    }

    protected function loadRecipe() {
        $slug = $this->param('slug')?$this->param('slug'):$this->property('slug');
    	
        $this->recipe = RecipeModel::where('id', $slug)->where('public', 1)->where('status', 'Published')->first();

        if(is_null($this->recipe)){
            return \Response::make($this->controller->run('404'), 404);
        }else{
            return $this->recipe;
        }
    }
}