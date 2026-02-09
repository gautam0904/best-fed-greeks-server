<?php namespace RAHA\BFGMM\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

/**
 * add_core_tables.php
 */
class AddRecipeIngredientsField extends Migration
{

    public function up() {
        Schema::table('bfg_recipes', function($table) {
            $table->dropColumn('photo');
            $table->text('ingredients')->after('status');
        });
    }

    public function down() {
    }
}