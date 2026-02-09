<?php namespace Responsiv\Showcase\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class CreateItemsTable extends Migration
{

    public function up()
    {
        Schema::create('responsiv_showcase_items', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id');
            $table->string('title')->nullable();
            $table->string('slug')->nullable()->index();
            $table->string('tagline')->nullable();
            $table->text('description')->nullable();
            $table->text('content')->nullable();
            $table->string('name')->nullable();
            $table->string('company')->nullable();
            $table->text('quote')->nullable();
            $table->string('website')->nullable();
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->boolean('is_visible')->default(false);
            $table->integer('sort_order')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('responsiv_showcase_items');
    }

}
