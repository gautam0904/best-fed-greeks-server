<?php namespace RAHA\BestFedGreeksUsers\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

/**
 * add_test_student_login_to_house.php
 */
class AddTestStudentLoginToHouse extends Migration
{

    public function up()
    {
        Schema::table('bfg_houses', function($table) {
            $table->integer('test_user_id')->after('chef_email')->default(0);
            $table->string('test_user_email')->after('test_user_id')->default('');
            $table->string('test_user_pass')->after('test_user_email')->default('');
        });
    }

    public function down()
    {
    	Schema::table('bfg_houses', function($table) {
            $table->dropColumn('test_user_id');
            $table->dropColumn('test_user_email');
            $table->dropColumn('test_user_pass');
        });
    }
}