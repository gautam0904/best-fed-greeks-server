<?php namespace RAHA\BestFedGreeksUsers\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

/**
 * add_soft_delete_fields_to_house.php
 */
class AddSoftDeleteFieldsToHouse extends Migration
{

    public function up()
    {
        Schema::table('bfg_houses', function($table) {
            $table->softDeletes();
        });
    }

    public function down()
    {
        Schema::table('bfg_houses', function($table)
        {
            $table->dropColumn('deleted_at');
        });
    }
}