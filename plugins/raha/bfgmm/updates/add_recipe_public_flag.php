<?php namespace RAHA\BFGMM\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

/**
 * add_core_tables.php
 */
class AddRecipePublicFlagField extends Migration
{

    public function up() {
        Schema::table('bfg_recipes', function($table) {
            $table->tinyInteger('public')->after('serving_amount')->default(0);
            $table->index('public');
        });
    }

    public function down() {
		Schema::table('bfg_recipes', function($table) {
            $table->dropColumn('public');
        });
    }
}