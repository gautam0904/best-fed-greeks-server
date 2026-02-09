<?php namespace RAHA\BestFedGreeksUsers\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

/**
 * add_core_tables.php
 */
class AddRatingsSchema extends Migration
{

    public function up()
    {
        Schema::create('bfg_meal_ratings', function($table) {
			$table->engine = 'InnoDB';
            $table->increments('id');
            $table->integer('bfg_house_id');
            $table->integer('user_id');
            $table->date('meal_date');
            $table->enum('meal_type', ['Breakfast', 'Brunch', 'Lunch', 'Dinner'])->default('Breakfast');
            $table->tinyInteger('score')->default(0);
            $table->tinyInteger('total_score')->default(5);
            $table->text('feedback')->nullable();
            $table->timestamps();

            $table->index('bfg_house_id');
            $table->index('meal_date');
            $table->index('meal_type');
            $table->index('user_id');
        });
        Schema::create('bfg_meal_ratings_history', function($table) {
            $table->engine = 'InnoDB';
            $table->increments('id');
            $table->integer('bfg_house_id');
            $table->integer('user_id');
            $table->date('meal_date');
            $table->enum('meal_type', ['Breakfast', 'Brunch', 'Lunch', 'Dinner'])->default('Breakfast');
            $table->tinyInteger('score')->default(0);
            $table->tinyInteger('total_score')->default(5);
            $table->text('feedback')->nullable();
            $table->timestamps();

            $table->index('bfg_house_id');
            $table->index('meal_date');
            $table->index('meal_type');
            $table->index('user_id');
        });

        Schema::create('bfg_chef_ratings', function($table) {
            $table->engine = 'InnoDB';
            $table->increments('id');
            $table->integer('bfg_house_id');
            $table->integer('chef_user_id');
            $table->integer('user_id');
            $table->tinyInteger('score')->default(0);
            $table->tinyInteger('total_score')->default(5);
            $table->text('feedback')->nullable();
            $table->timestamps();

            $table->index('bfg_house_id');
            $table->index('chef_user_id');
            $table->index('user_id');
        });
        Schema::create('bfg_chef_ratings_history', function($table) {
            $table->engine = 'InnoDB';
            $table->increments('id');
            $table->integer('bfg_house_id');
            $table->integer('chef_user_id');
            $table->integer('user_id');
            $table->tinyInteger('score')->default(0);
            $table->tinyInteger('total_score')->default(5);
            $table->text('feedback')->nullable();
            $table->timestamps();

            $table->index('bfg_house_id');
            $table->index('chef_user_id');
            $table->index('user_id');
        });
    }

    public function down()
    {
    	Schema::dropIfExists('bfg_meal_ratings');
        Schema::dropIfExists('bfg_meal_ratings_history');
        Schema::dropIfExists('bfg_chef_ratings');
        Schema::dropIfExists('bfg_chef_ratings_history');
    }
}