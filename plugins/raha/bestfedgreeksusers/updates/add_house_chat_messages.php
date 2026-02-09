<?php namespace RAHA\BestFedGreeksUsers\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

/**
 * add_core_tables.php
 */
class AddHouseChatMessages extends Migration
{

    public function up()
    {
        Schema::create('bfg_house_chat_messages', function($table) {
			$table->engine = 'InnoDB';
            $table->increments('id');
            $table->integer('bfg_house_id');
            $table->text('message');
            $table->integer('messageable_id');
            $table->string('messageable_type');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->index('created_at');
            $table->index('bfg_house_id');
            $table->index('messageable_id');
            $table->index('messageable_type');
            $table->index(['messageable_type', 'messageable_id'], 'messageable');
        });
    }

    public function down()
    {
    	Schema::dropIfExists('bfg_house_chat_messages');
    }
}