<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** One requirement let go on one loan. Rows are never deleted: undoing a waiver marks it withdrawn. */
    public function up(): void
    {
        Schema::create('loan_waivers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loan_id')->constrained()->cascadeOnDelete();
            // The id of the item in Loan::requirements(), and how it read at the time
            $table->string('requirement');
            $table->string('label');
            $table->string('reason', 500);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            // Names are kept so the record still says who, after an employee is deleted
            $table->string('created_by_name');
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('withdrawn_at')->nullable();
            $table->string('withdrawn_by_name')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loan_waivers');
    }
};
