<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('rules', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('model');      // FQCN: App\Models\ShippingAwb
            $table->string('event');      // created|updated|deleted
            $table->unsignedInteger('priority')->default(100);
            $table->boolean('stop_on_match')->default(false);
            $table->json('conditions');
            $table->json('actions');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['model','event','is_active','priority']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rules');
    }
};
