<?php namespace RAHA\BFGMM\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

/**
 * add_house_location.php
 */
class AddHouseLocations extends Migration
{

    public function up() {
        Schema::create('bfg_house_locations', function($table) {
            $table->engine = 'InnoDB';
            $table->increments('id');
            $table->string('name');
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::table('bfg_houses', function($table) {
            $table->integer('bfg_house_location_id')->unsigned()->default(0)->after('id');
            $table->index('bfg_house_location_id');
        });
    }

    public function down() {
        Schema::dropIfExists('bfg_house_locations');
        Schema::table('bfg_houses', function($table) {
            $table->dropColumn('bfg_house_location_id');
        });
    }
}