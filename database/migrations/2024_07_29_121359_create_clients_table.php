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
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->timestamps();


            $table->foreignId('group_id')->constrained()->onDelete('cascade');

            $table->string('name');
            $table->string('lname');

            $table->string('email')->unique();
            $table->string('phone')->unique();
            $table->string('address')->nullable();

            $table->string('id_no')->nullable();
            $table->string('pin_no')->nullable();
            $table->string('place_of_work')->nullable();

            $table->date('dob')->nullable();
            $table->string('place_of_work_contact')->nullable();
            $table->string('county')->nullable();
            $table->string('town')->nullable();
            $table->string('village')->nullable();

            $table->decimal('laf_balance', 10, 2)->default(0.00);
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};
