<?php namespace RAHA\BestFedGreeksUsers\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

/**
 * add_meal_plan_time_slot_fields.php
 */
class AddMealPlanTimeSlotFields extends Migration
{

    public function up()
    {
        Schema::table('bfg_meal_plans', function($table) {
            $table->time('time_slot')->nullable()->default(null)->after('cutoff_time');
            $table->index('time_slot');
        });

        Schema::table('bfg_meal_plan_repeats', function($table) {
            $table->time('time_slot')->nullable()->default(null)->after('time_type');
            $table->index('time_slot');
        });
    }

    public function down()
    {
        Schema::table('bfg_meal_plans', function($table)
        {
            $table->dropColumn('time_slot');
        });

        Schema::table('bfg_meal_plan_repeats', function($table)
        {
            $table->dropColumn('time_slot');
        });
    }
}