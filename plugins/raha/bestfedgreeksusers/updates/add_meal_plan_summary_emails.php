<?php namespace RAHA\BestFedGreeksUsers\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

/**
 * ad_meal_plan_repeats.php
 */
class AddMealPlanSummaryEmails extends Migration
{

    public function up()
    {
    	Schema::create('bfg_meal_plan_summary_emails', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id');
            $table->integer('bfg_house_id');
            $table->enum('type', ['Late Plate Lunch', 'Late Plate Dinner', 'Brunch', 'Dinner', 'Lunch', 'Late Plate Brunch', 'Breakfast', 'Late Plate Beakfast']);
            $table->enum('time_type', ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday']);
            $table->datetime('cutoff_time')->nullable();
            $table->mediumText('contents');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->unique(['bfg_house_id', 'type', 'time_type']);
        });
    }

    public function down()
    {
    	Schema::dropIfExists('bfg_meal_plan_summary_emails');
    }
}