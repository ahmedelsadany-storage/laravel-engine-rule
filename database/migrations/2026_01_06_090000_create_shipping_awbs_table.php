<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('shipping_awbs', function (Blueprint $table) {
            $table->id();
            $table->enum('payment_type', ['cc', 'cod'])->index();
            $table->boolean('issue_fees')->default(false)->index();
            $table->string('shipping_city')->nullable()->index();
            $table->string('consignee_city')->nullable()->index();
            $table->enum('shipping_company', ['smsa', 'aramex', 'j&t', 'third_mile'])->index();
            $table->unsignedBigInteger('user_id')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipping_awbs');
    }
};
