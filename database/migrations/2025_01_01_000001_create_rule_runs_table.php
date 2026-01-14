<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('rule_runs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('rule_id')->index();
            $table->string('model_type')->index();
            $table->unsignedBigInteger('model_id')->nullable()->index();
            $table->string('event')->index();
            $table->boolean('matched')->default(false);
            $table->unsignedInteger('duration_ms')->nullable();
            $table->json('action_results')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();

            $table->foreign('rule_id')->references('id')->on('rules')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rule_runs');
    }
};
