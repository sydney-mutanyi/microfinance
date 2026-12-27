<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Rows are only ever added. The newest row for a client and product is the one
     * in force; the older ones are the history. Empty rules mean the client is back
     * on the product's own rules.
     */
    public function up(): void
    {
        Schema::create('client_overrides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('loan_product_id')->constrained()->restrictOnDelete();
            $table->json('rules');
            $table->string('reason', 500);
            // Last day it applies; null means until it is changed
            $table->date('expires_on')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            // Kept so the history still says who, after an employee is deleted
            $table->string('created_by_name');
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_overrides');
    }
};
