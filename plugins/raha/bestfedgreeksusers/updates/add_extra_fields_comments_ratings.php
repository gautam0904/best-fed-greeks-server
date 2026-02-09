<?php namespace RAHA\BestFedGreeksUsers\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

/**
 * add_enable_meal_plan_signup.php
 */
class AddExtraFieldsCommentsRatings extends Migration
{

    public function up()
    {
        Schema::table('bfg_comments', function($table) {
            $table->integer('bfg_house_id')->after('id')->default(0);

            $table->index('bfg_house_id');
            $table->index('user_id');
        });

        Schema::table('bfg_meal_ratings', function($table) {
            $table->integer('chef_user_id')->after('bfg_house_id')->default(0);

            $table->index('chef_user_id');
        });
    }

    public function down()
    {
        Schema::table('bfg_comments', function($table)
        {
            $table->dropColumn('bfg_house_id');
        });

        Schema::table('bfg_meal_ratings', function($table)
        {
            $table->dropColumn('chef_user_id');
        });
    }
}