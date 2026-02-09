<?php namespace RAHA\BFGMM\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

/**
 * add_core_tables.php
 */
class AddMenuDishApprovalHistory extends Migration
{

    public function up() {
        Schema::create('bfg_menu_dish_approval_history', function($table) {
            $table->engine = 'InnoDB';
            $table->increments('id');
            $table->integer('menu_dish_id')->default(0);
            $table->tinyInteger('approved')->default(0)->index();
            $table->integer('approved_by')->default(0);
            $table->string('approval_notes')->nullable();
            $table->integer('historized_by')->default(0)->index();
            $table->timestamps();

            $table->index('menu_dish_id');
        });
    }

    public function down() {
        Schema::dropIfExists('bfg_checklists');
    }
}