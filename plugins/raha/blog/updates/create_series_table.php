<?php namespace RAHA\Blog\Updates;

use Schema;
use October\Rain\Database\Schema\Blueprint;
use October\Rain\Database\Updates\Migration;

class CreateSeriesTable extends Migration
{
    public function up()
    {
        
        Schema::create('raha_blog_series', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id');
            $table->string('name')->nullable();
            $table->string('slug')->nullable()->index();
            $table->timestamps();
        });

        Schema::table('raha_blog_posts', function($table)
        {
            $table->integer('series_id')->nullable();
        });
    }

    public function down()
    {
        Schema::dropIfExists('raha_blog_series');
    }
}
