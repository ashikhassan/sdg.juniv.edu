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
        Schema::create('activities', function (Blueprint $table) {
            $table->string('id', 36)->primary();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->text('intro')->nullable();
            $table->text('description');
            $table->json('activity_types');
            $table->json('tags')->nullable();
            $table->json('sdg_goals')->nullable();
            $table->string('evidence_url', 2048)->nullable();
            $table->string('evidence_file')->nullable();
            $table->string('evidence_original_name')->nullable();
            $table->string('evidence_file_type', 50)->nullable();
            $table->string('status', 30)->default('pending');
            $table->text('moderation_comment')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('activities');
    }
};
