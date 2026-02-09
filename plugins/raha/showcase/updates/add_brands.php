<?php namespace Raha\ShowCase\Updates;

use October\Rain\Database\Updates\Migration;
use Schema;

class AddShowCaseBrands extends Migration
{

    public function up()
    {
        Schema::create('raha_showcase_brands', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id');
            $table->string('name');
            $table->string('slug');
            $table->string('logo_path', 500);
            $table->timestamps();
        });

        Schema::create('raha_showcase_items_brands', function($table)
        {
            $table->engine = 'InnoDB';
            $table->integer('item_id')->unsigned();
            $table->integer('brand_id')->unsigned();
            $table->primary(['item_id', 'brand_id']);
        });
    }

    public function down()
    {
        Schema::drop('raha_showcase_brands');
        Schema::drop('raha_showcase_items_brands');
    }

}
