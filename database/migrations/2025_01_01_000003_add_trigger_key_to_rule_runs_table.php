<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rule_runs', function (Blueprint $table) {
            if (!Schema::hasColumn('rule_runs', 'trigger_key')) {
                $table->string('trigger_key')->nullable()->index()->after('event');
            }
        });
    }

    public function down(): void
    {
        Schema::table('rule_runs', function (Blueprint $table) {
            if (Schema::hasColumn('rule_runs', 'trigger_key')) {
                $table->dropColumn('trigger_key');
            }
        });
    }
};
