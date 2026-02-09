<?php namespace RAHA\BFGMM\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

/**
 * add_core_tables.php
 */
class AddCoreSchema extends Migration
{

    public function up() {
        Schema::create('bfg_recipes', function($table) {
            $table->engine = 'InnoDB';
            $table->increments('id');
            $table->string('name')->index();
            $table->integer('bfg_recipe_category_id')->unsigned()->default(0);
            $table->enum('status', ['Published', 'Draft', 'Inactive'])->default('Draft')->index();
            $table->string('photo', 1000)->default('');
            $table->text('directions')->nullable();
            $table->smallInteger('serving_amount')->default(0);
            $table->integer('created_by')->unsigned()->default(0);
            $table->integer('updated_by')->unsigned()->default(0);
            $table->timestamps();
        });

		Schema::create('bfg_recipe_ingredients', function($table) {
            $table->engine = 'InnoDB';
            $table->increments('id');
            $table->integer('bfg_recipe_id')->unsigned()->default(0);
            $table->string('name')->index();
            $table->smallInteger('quantity')->default(0);
            $table->integer('bfg_unit_of_measure_id')->unsigned()->default(0);
            $table->timestamps();
        });

        Schema::create('bfg_recipe_categories', function($table){
        	$table->engine = 'InnoDB';
        	$table->increments('id');
        	$table->string('name')->index();
        	$table->timestamps();
        });

        Schema::create('bfg_unit_of_measures', function($table){
        	$table->engine = 'InnoDB';
        	$table->increments('id');
        	$table->string('name')->index();
        	$table->string('abbreviation', 50)->index();
        	$table->string('group', 50)->index();
        	$table->timestamps();
        });

        Schema::create('bfg_menu_dishes', function($table) {
        	$table->engine = 'InnoDB';
        	$table->increments('id');
        	$table->string('name')->index();
        	$table->dateTime('date_time')->index();
        	$table->enum('meal_type', ['Lunch', 'Dinner', 'Breakfast', 'Brunch'])->index();
            $table->integer('bfg_recipe_id')->unsigned()->index();
        	$table->tinyInteger('published')->default(0)->index();
        	$table->tinyInteger('approved')->default(0)->index();
        	$table->dateTime('approved_on')->nullable()->index();
        	$table->integer('approved_by')->unsigned()->default();
        	$table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('bfg_recipes');
        Schema::dropIfExists('bfg_recipe_ingredients');
        Schema::dropIfExists('bfg_recipe_categories');
        Schema::dropIfExists('bfg_unit_of_measures');
        Schema::dropIfExists('bfg_menu_dishes');
    }
}