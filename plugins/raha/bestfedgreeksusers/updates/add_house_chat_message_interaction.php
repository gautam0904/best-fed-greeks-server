<?php namespace RAHA\BestFedGreeksUsers\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

/**
 * add_house_chat_message_interaction.php
 */
class AddHouseChatMessageInteraction extends Migration
{

    public function up()
    {
        Schema::create('bfg_house_chat_message_interactions', function($table) {
			$table->engine = 'InnoDB';
            $table->increments('id');
            $table->integer('bfg_house_id');
            $table->integer('message_id');
            $table->string('interaction_type');
            $table->integer('interactor_id');
            $table->string('interactor_type');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->index('created_at');
            $table->index('bfg_house_id');
            $table->index('message_id');
            $table->index('interaction_type');
            $table->index('interactor_id');
            $table->index('interactor_type');
            $table->index(['interactor_id', 'interactor_type'], 'messageable');
        });
    }

    public function down()
    {
    	Schema::dropIfExists('bfg_house_chat_message_interactions');
    }
}