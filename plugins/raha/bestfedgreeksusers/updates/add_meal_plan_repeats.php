<?php namespace RAHA\BestFedGreeksUsers\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

/**
 * ad_meal_plan_repeats.php
 */
class AddMealPlanRepeats extends Migration
{

    public function up()
    {
    	Schema::create('bfg_meal_plan_repeats', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id');
            $table->integer('user_id');
            $table->enum('type', ['Late Plate Lunch', 'Late Plate Dinner', 'Brunch', 'Dinner', 'Lunch', 'Late Plate Brunch', 'Breakfast', 'Late Plate Beakfast']);
            $table->enum('time_type', ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday']);
            $table->tinyInteger('bring_guest')->default(0);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
    }

    public function down()
    {
    	Schema::dropIfExists('bfg_meal_plan_repeats');
    }
}