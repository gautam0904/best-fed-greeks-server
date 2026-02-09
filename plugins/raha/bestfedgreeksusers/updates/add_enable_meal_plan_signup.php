<?php namespace RAHA\BestFedGreeksUsers\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

/**
 * add_enable_meal_plan_signup.php
 */
class AddEnableMealPlanSignup extends Migration
{

    public function up()
    {
        Schema::table('bfg_houses', function($table) {
            $table->integer('enable_meal_plan_signup')->after('send_email')->default(1);
        });
    }

    public function down()
    {
        Schema::table('bfg_houses', function($table)
        {
            $table->dropColumn('enable_meal_plan_signup');
        });
    }
}