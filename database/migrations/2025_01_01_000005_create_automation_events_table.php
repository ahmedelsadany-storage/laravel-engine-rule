<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('automation_events', function (Blueprint $table) {
            $table->id();

            $table->string('event')->index();           // e.g. "order.created"
            $table->string('name');                     // Display name
            $table->text('description')->nullable();
            $table->json('parameters')->nullable();     // JSON parameters (array or object)
            $table->json('availableActions')->nullable();
            $table->boolean('enabled')->default(true);

            $table->timestamp('createdAt')->useCurrent();
            $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();
            $table->timestamp('deletedAt')->nullable();

            $table->unique(['event', 'deletedAt']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('automation_events');
    }
};
