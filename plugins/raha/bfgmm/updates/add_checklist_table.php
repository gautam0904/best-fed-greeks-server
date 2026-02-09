<?php namespace RAHA\BFGMM\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

/**
 * add_core_tables.php
 */
class AddChecklistTable extends Migration
{

    public function up() {
        Schema::create('bfg_checklists', function($table) {
            $table->engine = 'InnoDB';
            $table->increments('id');
            $table->integer('backend_user_id')->default(0);
            $table->date('date_for_item')->nullable()->default(null);
            $table->enum('frequency_type', ['weekly', 'monthly']);
            $table->enum('type', ['next_weeks_menu_submitted','next_weeks_budget', 'next_weeks_food_order']);
            $table->timestamps();

            $table->index('backend_user_id');
            $table->index('date_for_item');
            $table->index('type');
            $table->index('frequency_type');
        });
    }

    public function down() {
        Schema::dropIfExists('bfg_checklists');
    }
}