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
        Schema::create('guarantors', function (Blueprint $table) {
            $table->id();
            $table->timestamps();

            $table->foreignId('loan_id')->constrained('loans')->onDelete('cascade');  // Foreign key linking to loans table
            $table->string('name');  // Guarantor's name
            $table->string('email')->nullable();
            $table->string('phone_number')->nullable();
            $table->string('place_of_work')->nullable();
            $table->string('occupation')->nullable();
            $table->string('pin_no')->nullable();
            $table->string('relationship_with_client')->nullable();
            $table->string('county')->nullable();
            $table->string('town')->nullable();


        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('guarantors');
    }
};
