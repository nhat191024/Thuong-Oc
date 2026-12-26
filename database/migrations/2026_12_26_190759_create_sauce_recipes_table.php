<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('sauce_recipes', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('video_url', 500)->nullable();
            $table->string('video_provider', 20)->nullable();
            $table->string('video_id', 32)->nullable();
            $table->boolean('video_is_vertical')->default(false);
            $table->integer('order')->default(0);
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sauce_recipes');
    }
};
