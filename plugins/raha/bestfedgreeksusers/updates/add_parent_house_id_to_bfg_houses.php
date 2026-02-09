<?php namespace RAHA\BestFedGreeksUsers\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

/**
 * add_enable_meal_plan_signup.php
 */
class AddParentHouseIdToBfgHouse extends Migration
{

    public function up()
    {
        Schema::table('bfg_houses', function($table) {
            $table->integer('parent_bfg_house_id')->after('name')->default(0);

            $table->index('parent_bfg_house_id');
        });
    }

    public function down()
    {
        Schema::table('bfg_houses', function($table)
        {
            $table->dropColumn('parent_bfg_house_id');
        });
    }
}