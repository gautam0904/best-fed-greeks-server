<?php namespace RAHA\BFGMM\Models;

use Model;

class Recipe extends Model {

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'bfg_recipes';

    protected $primaryKey = 'id';

    public $exists = false;

    public $timestamps = true;

    protected $jsonable = ['ingredients']; 

    /**
     * Validation of form fields
     */

    use \October\Rain\Database\Traits\Validation;

    public $rules = [
        'name'                  => 'required',
        'bfg_recipe_category'   => 'required',
        'serving_amount'        => 'numeric',
    ];

    public $customMessages = [
       'required' => 'The :attribute field is required.',
    ];

    public $attributeNames = [
       'name' => 'Recipe Name',
       'bfg_recipe_category' => 'Category'
    ];

    /**
     * @var array Relations
     */
    public $belongsTo = [
        'bfg_recipe_category' => 'Raha\Bfgmm\Models\RecipeCategory',
        'created_by_user' => [
            'Backend\Models\User',
            'key'=>'created_by'
        ],
        'updated_by_user' => [
            'Backend\Models\User',
            'key'=>'updated_by'
        ]
    ];

    public $attachOne = [
      'photo' => 'System\Models\File'
    ];

    // public $hasMany = [
    //     'ingredients' => ['Raha\Bfgmm\Models\Ingredients', 'key' => 'bfg_recipe_id']
    // ];

    public $hasOne = [

    ];

    public $hasMany = [
        'bfg_unit_of_measurement_id' => ['Raha\Bfgmm\Models\UnitOfMeasurement', 'key' => 'bfg_recipe_id']
    ];

    public function getBfgRecipeCategoryOptions($value, $formData)
    {
        $id_x_name= \Db::table('bfg_recipe_categories')->lists('name', 'id');

        return $id_x_name;
    }

    public function getBfgUnitOfMeasurementIdOptions($value, $formData)
    {
        $id_x_name= \Db::table('bfg_unit_of_measures')->lists('abbreviation', 'id');

        return $id_x_name;
    }

    public function beforeValidate() {
        if($this->ingredients) {
            foreach ($this->ingredients as $key => $value) {
                $this->rules['ingredients.'.$key.'.name'] = 'required';
                $this->rules['ingredients.'.$key.'.amount'] = 'required|numeric';
                $this->rules['ingredients.'.$key.'.bfg_unit_of_measurement_id'] = 'required';

                $this->attributeNames['ingredients.'.$key.'.name'] = 'Ingredient ' . ($key + 1) . ' Name';
                $this->attributeNames['ingredients.'.$key.'.amount'] = 'Ingredient ' . ($key + 1) . ' Amount';
                $this->attributeNames['ingredients.'.$key.'.bfg_unit_of_measurement_id'] = 'Ingredient ' . ($key + 1) . ' Unit of Measurement';
            }
        }
    }

}
