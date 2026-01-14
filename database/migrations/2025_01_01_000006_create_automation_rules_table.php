<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('automation_rules', function (Blueprint $table) {
            $table->id();

            $table->string('name');
            $table->text('description')->nullable();

            $table->string('event')->index();                 // must match automation_events.event
            $table->string('owner_id')->index();              // account/owner

            $table->json('conditions')->nullable();           // array or boolean-node
            $table->string('conditionOperator')->default('and'); // and|or (only if conditions is array)
            $table->json('actions')->nullable();

            $table->float('priority')->default(0);
            $table->boolean('enabled')->default(true);

            // optional compatibility flags
            $table->boolean('stop_on_match')->default(false);

            $table->timestamp('createdAt')->useCurrent();
            $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();
            $table->timestamp('deletedAt')->nullable();

            $table->index(['owner_id', 'event']);
            $table->index(['event', 'enabled']);
            $table->index(['owner_id', 'enabled']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('automation_rules');
    }
};
