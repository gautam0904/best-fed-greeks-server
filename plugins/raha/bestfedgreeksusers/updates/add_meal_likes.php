<?php namespace RAHA\BestFedGreeksUsers\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

/**
 * add_meal_likes.php
 */
class AddMealLikes extends Migration
{

    public function up()
    {
        Schema::create('bfg_meal_likes', function($table) {
			$table->engine = 'InnoDB';
            $table->increments('id');
            $table->integer('bfg_house_id');
            $table->integer('user_id');
            $table->date('meal_date');
            $table->enum('meal_type', ['Breakfast', 'Brunch', 'Lunch', 'Dinner'])->default('Breakfast');
            $table->integer('like_flag');
            $table->timestamps();

            $table->index('bfg_house_id');
            $table->index('meal_date');
            $table->index('meal_type');
            $table->index('user_id');
        });
        
    }

    public function down()
    {
    	Schema::dropIfExists('bfg_meal_likes');
    }
}