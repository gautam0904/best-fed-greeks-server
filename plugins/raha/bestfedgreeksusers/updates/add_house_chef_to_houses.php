<?php namespace RAHA\BestFedGreeksUsers\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

/**
 * add_core_tables.php
 */
class AddHouseChefsToHouses extends Migration
{

    public function up()
    {
        Schema::table('bfg_houses', function($table) {
            $table->integer('chef_user_id')->after('name')->default(0);
            $table->index('chef_user_id');
        });
    }

    public function down()
    {
    	Schema::table('bfg_houses', function($table) {
            $table->dropColumn('chef_user_id');
        });
    }
}