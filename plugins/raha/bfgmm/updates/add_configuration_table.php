<?php namespace RAHA\BFGMM\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

/**
 * add_core_tables.php
 */
class AddConfiguration extends Migration
{

    public function up() {
        Schema::create('bfg_configurations', function($table) {
            $table->engine = 'InnoDB';
            $table->increments('id');
            $table->string('key', 255)->default('');
            $table->string('value', 255)->default('');
            $table->unique('key');
        });
    }

    public function down() {
        Schema::dropIfExists('bfg_configurations');
    }
}