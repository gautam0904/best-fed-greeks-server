<?php namespace RAHA\BFGMM\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

/**
 * add_core_tables.php
 */
class AddMenuDishOrderField extends Migration
{

    public function up() {
        Schema::table('bfg_menu_dishes', function($table) {
            $table->integer('order')->unsigned()->default(0)->after('bfg_house_id');
        });
    }

    public function down() {
    }
}