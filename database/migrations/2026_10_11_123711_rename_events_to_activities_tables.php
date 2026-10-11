<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Drop foreign keys referencing events table
        Schema::table('event_attachments', function (Blueprint $table) {
            $table->dropForeign(['event_id']);
        });

        Schema::table('event_moderation_histories', function (Blueprint $table) {
            $table->dropForeign(['event_id']);
        });

        // 2. Rename tables
        Schema::rename('events', 'activities');
        Schema::rename('event_attachments', 'activity_attachments');
        Schema::rename('event_moderation_histories', 'activity_moderation_histories');

        // 3. Rename columns in activities
        Schema::table('activities', function (Blueprint $table) {
            $table->renameColumn('event_types', 'activity_types');
        });

        // 4. Rename columns & re-add foreign keys
        Schema::table('activity_attachments', function (Blueprint $table) {
            $table->renameColumn('event_id', 'activity_id');
        });
        Schema::table('activity_attachments', function (Blueprint $table) {
            $table->foreign('activity_id')->references('id')->on('activities')->cascadeOnDelete();
        });

        Schema::table('activity_moderation_histories', function (Blueprint $table) {
            $table->renameColumn('event_id', 'activity_id');
        });
        Schema::table('activity_moderation_histories', function (Blueprint $table) {
            $table->foreign('activity_id')->references('id')->on('activities')->cascadeOnDelete();
        });

        // 5. Update audit_logs records
        DB::table('audit_logs')
            ->where('subject_type', 'App\\Models\\Event')
            ->update(['subject_type' => 'App\\Models\\Activity']);

        DB::table('audit_logs')
            ->where('action', 'event_created')->update(['action' => 'activity_created']);
        DB::table('audit_logs')
            ->where('action', 'event_updated')->update(['action' => 'activity_updated']);
        DB::table('audit_logs')
            ->where('action', 'event_deleted')->update(['action' => 'activity_deleted']);
        DB::table('audit_logs')
            ->where('action', 'event_moderated')->update(['action' => 'activity_moderated']);

        // 6. Update permissions
        $permMap = [
            'moderate events' => 'moderate activities',
            'publish events' => 'publish activities',
            'create events' => 'create activities',
            'edit events' => 'edit activities',
            'delete events' => 'delete activities',
        ];

        foreach ($permMap as $oldPerm => $newPerm) {
            DB::table('permissions')->where('name', $oldPerm)->update(['name' => $newPerm]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('activity_attachments', function (Blueprint $table) {
            $table->dropForeign(['activity_id']);
        });

        Schema::table('activity_moderation_histories', function (Blueprint $table) {
            $table->dropForeign(['activity_id']);
        });

        Schema::table('activities', function (Blueprint $table) {
            $table->renameColumn('activity_types', 'event_types');
        });

        Schema::rename('activities', 'events');
        Schema::rename('activity_attachments', 'event_attachments');
        Schema::rename('activity_moderation_histories', 'event_moderation_histories');

        Schema::table('event_attachments', function (Blueprint $table) {
            $table->renameColumn('activity_id', 'event_id');
        });
        Schema::table('event_attachments', function (Blueprint $table) {
            $table->foreign('event_id')->references('id')->on('events')->cascadeOnDelete();
        });

        Schema::table('event_moderation_histories', function (Blueprint $table) {
            $table->renameColumn('activity_id', 'event_id');
        });
        Schema::table('event_moderation_histories', function (Blueprint $table) {
            $table->foreign('event_id')->references('id')->on('events')->cascadeOnDelete();
        });

        DB::table('audit_logs')
            ->where('subject_type', 'App\\Models\\Activity')
            ->update(['subject_type' => 'App\\Models\\Event']);

        $permMap = [
            'moderate activities' => 'moderate events',
            'publish activities' => 'publish events',
            'create activities' => 'create events',
            'edit activities' => 'edit events',
            'delete activities' => 'delete events',
        ];

        foreach ($permMap as $oldPerm => $newPerm) {
            DB::table('permissions')->where('name', $oldPerm)->update(['name' => $newPerm]);
        }
    }
};
