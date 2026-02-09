<?php namespace RAHA\BFGMM\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

/**
 * add_enable_meal_repeats_to_houses.php
 */
class AddEnableMealsRepeatsToHouses extends Migration
{

    public function up() {
        Schema::table('bfg_houses', function($table) {
            $table->tinyInteger('enable_meal_repeats')->unsigned()->default(1)->after('enable_meal_plan_signup');
            $table->index('enable_meal_repeats');
        });
    }

    public function down() {
        Schema::table('bfg_houses', function($table) {
            $table->dropColumn('enable_meal_repeats');
        });
    }
}