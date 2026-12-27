<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('loan_products', function (Blueprint $table) {
            $table->json('repayment_frequencies')->nullable()->after('period_max');
        });
        DB::table('loan_products')->update(['repayment_frequencies' => json_encode(['monthly'])]);

        Schema::table('loans', function (Blueprint $table) {
            // How often the client pays; period is the number of payments
            $table->string('repayment_frequency', 20)->default('monthly')->after('period');
        });

        Schema::table('repayment_schedules', function (Blueprint $table) {
            // The two parts of amount_due
            $table->decimal('principal_due', 15, 2)->default(0)->after('amount_due');
            $table->decimal('interest_due', 15, 2)->default(0)->after('principal_due');
        });

        // Existing schedules keep their dates and amounts; only the split is added.
        // The last instalment takes the cents left over, so the interest adds up exactly.
        foreach (DB::table('loans')->whereIn('id', DB::table('repayment_schedules')->select('loan_id'))->get() as $loan) {
            $rows = DB::table('repayment_schedules')->where('loan_id', $loan->id)->orderBy('due_date')->orderBy('id')->get();
            $left = round($loan->amount * $loan->interest_rate / 100, 2);
            foreach ($rows as $i => $row) {
                $interest = $i === $rows->count() - 1
                    ? $left
                    : round($row->amount_due * $loan->interest_rate / (100 + $loan->interest_rate), 2);
                $left = round($left - $interest, 2);
                DB::table('repayment_schedules')->where('id', $row->id)->update([
                    'interest_due' => $interest,
                    'principal_due' => round($row->amount_due - $interest, 2),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('repayment_schedules', fn (Blueprint $table) => $table->dropColumn(['principal_due', 'interest_due']));
        Schema::table('loans', fn (Blueprint $table) => $table->dropColumn('repayment_frequency'));
        Schema::table('loan_products', fn (Blueprint $table) => $table->dropColumn('repayment_frequencies'));
    }
};
