<?php namespace RAHA\BFGMM\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

/**
 * add_core_tables.php
 */
class AddAdditionalMenuDishFields extends Migration
{

    public function up() {
        Schema::table('bfg_menu_dishes', function($table) {
            $table->dropColumn('meal_type');
        });
        Schema::table('bfg_menu_dishes', function($table) {
            $table->enum('meal_type', ['Lunch', 'Dinner', 'Breakfast', 'Brunch'])->after('date_time')->index();
            $table->integer('bfg_house_id')->unsigned()->default(0)->after('bfg_recipe_id');
            $table->integer('approved_by')->default(0)->change();
            $table->string('approval_notes')->nullable()->after('approved_by');
        });
    }

    public function down() {
    }
}