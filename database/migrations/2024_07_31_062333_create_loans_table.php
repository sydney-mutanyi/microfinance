<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

    public function up(): void
    {
        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->timestamps();

            $table->foreignId('client_id')->constrained()->onDelete('cascade');
            $table->decimal('amount', 10, 2);
            $table->decimal('interest_rate', 5, 2);
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected', 'paid','closed']);
            $table->string('period')->nullable();

            $table->decimal('loan_balance', 15, 2)->default(0);
            $table->decimal('laf_balance_due', 15, 2)->default(0);







        });
    }


    public function down(): void
    {
        Schema::dropIfExists('loans');
    }
};
