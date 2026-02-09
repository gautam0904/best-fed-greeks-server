<?php namespace RAHA\BestFedGreeksUsers\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

/**
 * add_core_tables.php
 */
class AddUserDietPreferencesSchema extends Migration
{

    public function up()
    {
        Schema::table('users', function($table) {
            $table->text('dietary_preferences')->after('allergies')->nullable();
        });
    }

    public function down()
    {
    	Schema::table('users', function($table) {
            $table->dropColumn('dietary_preferences');
        });
    }
}