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
        Schema::create('event_moderation_histories', function (Blueprint $table) {
            $table->id();
            $table->string('event_id', 36);
            $table->foreign('event_id')->references('id')->on('events')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 30);
            $table->text('comment')->nullable();
            $table->string('action', 50)->nullable(); // submitted, reviewed, stepped_back, published, rejected, resubmitted
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('event_moderation_histories');
    }
};
