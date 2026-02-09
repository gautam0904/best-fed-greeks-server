<?php namespace RAHA\BestFedGreeksUsers\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

/**
 * add_core_tables.php
 */
class AddTechnicalSupportSchema extends Migration
{

    public function up()
    {
        Schema::create('bfg_technical_support', function($table) {
			$table->engine = 'InnoDB';
            $table->increments('id');
            $table->integer('user_id')->default(0);
            $table->string('email')->default('');
            $table->integer('bfg_house_id')->default(0);
            $table->string('house_name')->default('');
            $table->string('college')->default('');
            $table->text('issue');
            $table->tinyInteger('active')->default(1);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->index('bfg_house_id');
            $table->index('user_id');
            $table->index('email');
            $table->index('house_name');
        });
    }

    public function down()
    {
    	Schema::dropIfExists('bfg_technical_support');
    }
}