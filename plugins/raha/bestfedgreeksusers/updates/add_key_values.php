<?php namespace RAHA\BestFedGreeksUsers\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

/**
 * add_key_values.php
 */
class AddKeyValuesSchema extends Migration
{

    public function up()
    {
        Schema::create('bfg_key_values', function($table) {
			$table->engine = 'InnoDB';
            $table->increments('id');
            $table->string('key');
            $table->string('value');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->index('key');
            $table->index('value');
        });
    }

    public function down()
    {
    	Schema::dropIfExists('bfg_key_values');
    }
}