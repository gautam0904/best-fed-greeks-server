<?php namespace RAHA\BFGMM\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

/**
 * add_core_tables.php
 */
class AddRecipeDescriptionField extends Migration
{

    public function up() {
        Schema::table('bfg_recipes', function($table) {
            $table->text('description')->after('name')->nullable()->default(null);
        });
    }

    public function down() {
		Schema::table('bfg_recipes', function($table) {
            $table->dropColumn('description');
        });
    }
}