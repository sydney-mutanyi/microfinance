<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loan_products', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('description')->nullable();
            $table->boolean('is_active')->default(true);

            // 'standard' takes the fee from the client's LAF balance, 'manual_fee' has it paid before approval
            $table->string('fee_type', 20);
            $table->decimal('fee_min', 5, 2);
            $table->decimal('fee_max', 5, 2);

            $table->decimal('interest_min', 5, 2)->default(0);
            $table->decimal('interest_max', 5, 2)->nullable();
            $table->decimal('amount_min', 10, 2)->default(1);
            $table->decimal('amount_max', 10, 2)->nullable();
            $table->unsignedSmallInteger('period_max')->nullable();

            $table->unsignedTinyInteger('guarantors_required')->default(0);
            // Total collateral value needed, as a percentage of the loan; 0 means none
            $table->unsignedSmallInteger('collateral_percentage')->default(0);
            $table->json('required_documents');
            // Other unpaid loans the client may have; null means no limit
            $table->unsignedTinyInteger('unpaid_loans_max')->nullable();
            $table->timestamps();
        });

        Schema::table('loans', function (Blueprint $table) {
            $table->foreignId('loan_product_id')->nullable()->after('client_id')->constrained()->restrictOnDelete();
            // The product's rules when the loan was applied for, so later edits do not change it
            $table->json('product_rules')->nullable()->after('loan_type');
        });

        // The two loan types that were fixed in the code, with the same fees.
        // No loan can be applied for without a product, so these come with the table.
        foreach ([
            ['Standard', 'LAF taken from the client\'s LAF balance', 'standard', 10, 10],
            ['Manual Fee', 'Application fee paid before approval, no LAF', 'manual_fee', 2, 5],
        ] as [$name, $description, $feeType, $feeMin, $feeMax]) {
            DB::table('loan_products')->insert([
                'name' => $name,
                'description' => $description,
                'fee_type' => $feeType,
                'fee_min' => $feeMin,
                'fee_max' => $feeMax,
                'guarantors_required' => 1,
                'collateral_percentage' => 100,
                'required_documents' => json_encode(['National ID Copy']),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            $table->dropConstrainedForeignId('loan_product_id');
            $table->dropColumn('product_rules');
        });
        Schema::dropIfExists('loan_products');
    }
};
