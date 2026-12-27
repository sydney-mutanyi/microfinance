<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TYPES = "'LAF Payment', 'Deposit', 'Fee', 'Registration Fee', 'Assessment Fee', 'Penalty', 'Chattel', 'Application Fee'";

    public function up(): void
    {
        DB::statement('ALTER TABLE `transactions` MODIFY COLUMN `type` ENUM(' . self::TYPES . ", 'Insurance') NOT NULL");

        Schema::table('loan_products', function (Blueprint $table) {
            // Insurance as a percentage of the loan; 0 means none
            $table->decimal('insurance_percentage', 5, 2)->default(0)->after('fee_max');
        });

        Schema::table('loans', function (Blueprint $table) {
            // Set at application. When above 0 it must be paid before approval.
            $table->decimal('insurance_amount', 10, 2)->default(0)->after('application_fee_paid');
            $table->date('insurance_paid_on')->nullable()->after('insurance_amount');
        });
    }

    public function down(): void
    {
        Schema::table('loans', fn (Blueprint $table) => $table->dropColumn(['insurance_amount', 'insurance_paid_on']));
        Schema::table('loan_products', fn (Blueprint $table) => $table->dropColumn('insurance_percentage'));
        DB::statement('ALTER TABLE `transactions` MODIFY COLUMN `type` ENUM(' . self::TYPES . ') NOT NULL');
    }
};
