<?php namespace RAHA\BesetFedGreeksUsers\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

/**
 * add_core_tables.php
 */
class AddBfgWorkWithUsContacts extends Migration
{

    public function up()
    {
        Schema::create('bfg_work_with_us_contacts', function($table) {
        	$table->engine = 'InnoDB';
            $table->increments('id');
            $table->string('name', 300)->default('');
            $table->string('email', 300)->default('');
            $table->string('phone_number', 500)->default('');
            $table->string('city', 500)->default('');
            $table->string('state', 500)->default('');
            $table->text('custom_message');
            $table->timestamps();

            $table->index('email');
        });
    }

    public function down()
    {
    	Schema::dropIfExists('bfg_work_with_us_contacts');
    }
}