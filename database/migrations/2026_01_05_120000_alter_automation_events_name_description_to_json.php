<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('automation_events')) return;

        Schema::table('automation_events', function (Blueprint $table) {
            // Only change if columns exist and are not json already; Laravel can't introspect easily here.
            // We'll just try to convert safely by adding new json columns and copying if needed.
        });

        // If legacy string columns exist, create *_json, migrate, then swap.
        $cols = Schema::getColumnListing('automation_events');
        if (in_array('name', $cols) && in_array('description', $cols)) {
            // Add new columns if not already present
            Schema::table('automation_events', function (Blueprint $table) use ($cols) {
                if (!in_array('name_json', $cols)) $table->json('name_json')->nullable();
                if (!in_array('description_json', $cols)) $table->json('description_json')->nullable();
            });

            // Move data
            DB::table('automation_events')->whereNull('name_json')->update([
                'name_json' => DB::raw("JSON_OBJECT('en', name, 'ar', name)"),
            ]);
            DB::table('automation_events')->whereNull('description_json')->update([
                'description_json' => DB::raw("JSON_OBJECT('en', description, 'ar', description)"),
            ]);

            // Drop old + rename new (best effort; supported on MySQL 8+)
            Schema::table('automation_events', function (Blueprint $table) {
                $table->dropColumn(['name','description']);
            });
            Schema::table('automation_events', function (Blueprint $table) {
                $table->renameColumn('name_json', 'name');
                $table->renameColumn('description_json', 'description');
            });
        }
    }

    public function down(): void
    {
        // no-op
    }
};
