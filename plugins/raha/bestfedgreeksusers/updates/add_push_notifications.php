<?php namespace RAHA\BestFedGreeksUsers\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

/**
 * add_push_notifications.php
 */
class AddPushNotifications extends Migration
{

    public function up()
    {
        Schema::create('bfg_push_notifications', function($table) {
            $table->engine = 'InnoDB';
            $table->increments('id');
            $table->enum('type', ['chat', 'menu_denied', 'signup_cutoff', 'menu_deadline', 'budget_deadline', 'general'])->default('general');
            $table->integer('associated_id')->default(0);
            $table->string('other_key', 300)->default('');
            $table->string('topic', 300)->default('');
            $table->integer('bfg_house_id')->default(0);
            $table->integer('backend_user_id')->default(0);
            $table->integer('user_id')->default(0);
            $table->tinyInteger('error')->default(0);
            $table->text('message_data')->nullable();

            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->index('type');
            $table->index('associated_id');
            $table->index('other_key'); // So we know it happened and can do it next time
            $table->index('topic');
            $table->index('bfg_house_id');
            $table->index('user_id');
            $table->index('error');
        });
    }

    public function down()
    {
        Schema::dropIfExists('bfg_push_notifications');
    }
}