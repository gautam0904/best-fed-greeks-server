<?php namespace RAHA\BestFedGreeksUsers\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

/**
 * add_core_tables.php
 */
class AddOptionValuesSchema extends Migration
{

    public function up()
    {
        Schema::create('bfg_option_values', function($table) {
			$table->engine = 'InnoDB';
            $table->increments('id');
            $table->enum('type', ['allergies', 'dietary_preferences'])->default('allergies');
            $table->string('name')->nullable();
            $table->tinyInteger('active')->default(1);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->index('type');
            $table->index('name');
            $table->index('active');
        });

        Schema::create('bfg_user_option_values', function($table) {
            $table->engine = 'InnoDB';
            $table->increments('id');
            $table->integer('user_id');
            $table->integer('bfg_option_value_id');

            $table->timestamp('created_at')->nullable();

            $table->index('user_id');
            $table->index('bfg_option_value_id');
        });
    }

    public function down()
    {
    	Schema::dropIfExists('bfg_option_values');
    	Schema::dropIfExists('bfg_user_option_values');
    }
}