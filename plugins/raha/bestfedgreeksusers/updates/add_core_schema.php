<?php namespace RAHA\BestFedGreeksUsers\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

/**
 * add_core_tables.php
 */
class AddCoreSchema extends Migration
{

    public function up()
    {
    	Schema::create('bfg_houses', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id');
            $table->string('name')->nullable();
            $table->string('chef_name')->nullable();
            $table->string('chef_email')->nullable();
            $table->string('access_code')->nullable();
            $table->integer('max_users')->default(0);
            $table->text('options')->nullable();
            $table->string('mail_domain')->nullable();
            $table->tinyInteger('send_email')->default(0);
            $table->string('menu_name')->nullable();
            $table->string('menu_path')->nullable();
        });
        Schema::create('bfg_comments', function($table) {
			$table->engine = 'InnoDB';
            $table->increments('id');
            $table->integer('user_id');
            $table->string('message')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
		Schema::create('bfg_meal_plans', function($table) {
			$table->engine = 'InnoDB';
            $table->increments('id');
            $table->integer('user_id');
            $table->enum('type', ['Late Plate Lunch', 'Late Plate Dinner', 'Brunch', 'Dinner', 'Lunch', 'Late Plate Brunch', 'Breakfast', 'Late Plate Breakfast']);
            $table->datetime('date');
            $table->datetime('cutoff_time')->nullable();
            $table->tinyInteger('repeat')->default(0);
            $table->tinyInteger('bring_guest')->default(0);
            $table->tinyInteger('sent')->default(0);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
        Schema::table('users', function($table) {
        	$table->integer('bfg_house_id')->after('is_activated')->default(0);
        	$table->text('allergies')->after('bfg_house_id')->nullable();
        	$table->index('bfg_house_id');
        });
    }

    public function down()
    {
    	Schema::dropIfExists('bfg_houses');
    	Schema::dropIfExists('bfg_comments');
    	Schema::dropIfExists('bfg_meal_plans');
        Schema::table('users', function($table)
        {
            $table->dropColumn('bfg_house_id');
            $table->dropColumn('allergies');
        });
    }

}