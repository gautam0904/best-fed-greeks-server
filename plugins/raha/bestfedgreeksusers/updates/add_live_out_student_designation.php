<?php namespace RAHA\BestFedGreeksUsers\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

/**
 * add_live_out_student_designation.php
 */
class AddLiveOutStudentDesignation extends Migration
{

    public function up()
    {
        Schema::table('bfg_houses', function($table) {
            $table->integer('max_live_out_meals_per_week')->after('max_users')->default(3);
            $table->string('live_out_access_code')->after('access_code')->default('');
        });
        Schema::table('users', function($table) {
            $table->tinyInteger('live_out_designation')->default(0);
        });
    }

    public function down()
    {
        Schema::table('bfg_houses', function($table)
        {
            $table->dropColumn('live_out_access_code');
            $table->dropColumn('max_live_out_meals_per_week');
        });
    }
}