<?php namespace RAHA\BFGMM\utility;

use Schema;
use October\Rain\Database\Updates\Migration;

/**
 * add_core_tables.php
 */
class AddBackendUserHouse extends Migration
{

    public function up() {
        Schema::create('bfg_backend_user_houses', function($table) {
            $table->engine = 'InnoDB';
            $table->integer('backend_user_id')->unsigned();
            $table->integer('bfg_house_id')->unsigned();
            $table->primary(['backend_user_id', 'bfg_house_id']);
        });
    }

    public function down() {
        Schema::dropIfExists('bfg_backend_user_houses');
    }
}