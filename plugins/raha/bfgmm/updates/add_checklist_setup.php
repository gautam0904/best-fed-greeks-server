<?php namespace RAHA\BFGMM\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

/**
 * add_checklist_setup.php
 */
class AddChecklistSetupTable extends Migration
{

    public function up() {
        Schema::create('bfg_checklist_setups', function($table) {
            $table->engine = 'InnoDB';
            $table->increments('id');
            $table->integer('bfg_house_id')->default(0);
            $table->string('display');
            $table->enum('type', ['next_weeks_menu_submitted','next_weeks_budget', 'next_weeks_food_order']);
            $table->enum('frequency_type', ['weekly', 'monthly']);
            $table->enum('day_of_week', ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday']);
            $table->time('time_of_day');
            $table->timestamps();

            $table->index('bfg_house_id');
            $table->index('type');
            $table->index('frequency_type');
            $table->index('day_of_week');
            $table->index('time_of_day');
        });

        Schema::table('bfg_checklists', function($table) {
            $table->integer('bfg_checklist_setup_id')->default(0)->after('id');
            $table->integer('bfg_house_id')->default(0)->after('bfg_checklist_setup_id');
            $table->index('bfg_checklist_setup_id');
            $table->index('bfg_house_id');
        });
    }

    public function down() {
        Schema::dropIfExists('bfg_checklist_setups');
    }
}