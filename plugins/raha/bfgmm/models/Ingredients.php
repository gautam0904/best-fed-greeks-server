<?php namespace RAHA\BFGMM\Models;

use Model;

class Ingredients extends Model {

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'bfg_recipe_ingredients';

    protected $primaryKey = 'id';

    // public $exists = false;

    public $timestamps = true;
}
