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
        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->timestamps();
        });

        Schema::create('activity_tag', function (Blueprint $table) {
            $table->string('activity_id', 36);
            $table->foreignId('tag_id')->constrained('tags')->cascadeOnDelete();
            $table->primary(['activity_id', 'tag_id']);
            $table->foreign('activity_id')->references('id')->on('activities')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('activity_tag');
        Schema::dropIfExists('tags');
    }
};
