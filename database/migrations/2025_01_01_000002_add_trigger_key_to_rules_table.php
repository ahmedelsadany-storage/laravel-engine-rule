<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rules', function (Blueprint $table) {
            if (!Schema::hasColumn('rules', 'trigger_key')) {
                $table->string('trigger_key')->nullable()->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('rules', function (Blueprint $table) {
            if (Schema::hasColumn('rules', 'trigger_key')) {
                $table->dropColumn('trigger_key');
            }
        });
    }
};
