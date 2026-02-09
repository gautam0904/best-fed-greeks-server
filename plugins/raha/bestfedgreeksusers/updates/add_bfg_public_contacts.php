<?php namespace RAHA\BesetFedGreeksUsers\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

/**
 * add_core_tables.php
 */
class AddBfgPublicContacts extends Migration
{

    public function up()
    {
        Schema::create('bfg_public_contacts', function($table) {
        	$table->engine = 'InnoDB';
            $table->increments('id');
            $table->string('name', 300)->default('');
            $table->string('email', 300)->default('');
            $table->string('campus', 500)->default('');
            $table->string('chapter', 500)->default('');
            $table->string('chapter_size', 500)->default('');
            $table->string('role_in_chapter', 500)->default('');
            $table->string('how_did_you_hear_about_us', 500)->default('');
            $table->text('custom_message');
            $table->timestamps();

            $table->index('email');
        });
    }

    public function down()
    {
    	Schema::dropIfExists('bfg_public_contacts');
    }
}