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
        Schema::create('laf_payments', function (Blueprint $table) {
            $table->id();
            $table->timestamps();

            $table->foreignId('loan_id')->constrained()->onDelete('cascade');
       $table->decimal('payment_amount', 15, 2);
            $table->decimal('remaining_balance', 15, 2);
            $table->date('payment_date');
    


     
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('laf_payments');
    }
};
