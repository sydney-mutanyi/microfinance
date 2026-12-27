<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Who recorded each payment, who decided each loan, and reversals.
 * Names are kept beside the ids so the record still says who, after an employee is deleted.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('loan_payments', function (Blueprint $table) {
            $table->string('payment_method', 20)->nullable();
            $table->string('payment_reference', 100)->nullable();
            $this->recordColumns($table);
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->foreignId('loan_id')->nullable()->constrained()->nullOnDelete();
            // Set on the interest part of a loan repayment
            $table->foreignId('loan_payment_id')->nullable()->constrained()->nullOnDelete();
            $this->recordColumns($table);
        });

        Schema::table('loans', function (Blueprint $table) {
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('decided_by_name')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->string('rejection_reason', 500)->nullable();
        });

        $this->linkExistingTransactions();
    }

    private function recordColumns(Blueprint $table): void
    {
        $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
        $table->string('recorded_by_name')->nullable();
        // Rows are never deleted: a reversed one stays but no longer counts
        $table->timestamp('reversed_at')->nullable();
        $table->foreignId('reversed_by')->nullable()->constrained('users')->nullOnDelete();
        $table->string('reversed_by_name')->nullable();
        $table->string('reversal_reason', 500)->nullable();
    }

    /** Until now a transaction named its loan only in its description. */
    private function linkExistingTransactions(): void
    {
        $owners = DB::table('loans')->pluck('client_id', 'id');
        foreach (DB::table('transactions')->whereIn('type', ['Fee', 'Application Fee', 'Insurance', 'Penalty'])->orderBy('id')->get() as $row) {
            if (preg_match('/^(?:Interest payment|Manual Application Fee paid|Insurance|Penalty) for loan (?:#|IMR\/)0*(\d+)(?::|$)/', (string) $row->description, $match)
                && ($owners[(int) $match[1]] ?? null) === $row->client_id) {
                DB::table('transactions')->where('id', $row->id)->update(['loan_id' => (int) $match[1]]);
            }
        }

        // Each repayment made one interest transaction, in the same order. Linked only where they match one to one.
        foreach (DB::table('loan_payments')->orderBy('id')->get()->groupBy('loan_id') as $loanId => $payments) {
            $interest = DB::table('transactions')->where('loan_id', $loanId)->where('type', 'Fee')->orderBy('id')->get();
            if ($interest->pluck('date')->all() !== $payments->pluck('payment_date')->all()) {
                continue;
            }
            foreach ($payments->values() as $i => $payment) {
                DB::table('transactions')->where('id', $interest[$i]->id)->update(['loan_payment_id' => $payment->id]);
            }
        }
    }

    public function down(): void
    {
        $record = ['recorded_by', 'recorded_by_name', 'reversed_at', 'reversed_by', 'reversed_by_name', 'reversal_reason'];

        Schema::table('loans', function (Blueprint $table) {
            $table->dropForeign(['decided_by']);
            $table->dropColumn(['decided_by', 'decided_by_name', 'decided_at', 'rejection_reason']);
        });
        Schema::table('transactions', function (Blueprint $table) use ($record) {
            foreach (['loan_id', 'loan_payment_id', 'recorded_by', 'reversed_by'] as $column) {
                $table->dropForeign([$column]);
            }
            $table->dropColumn(['loan_id', 'loan_payment_id', ...$record]);
        });
        Schema::table('loan_payments', function (Blueprint $table) use ($record) {
            $table->dropForeign(['recorded_by']);
            $table->dropForeign(['reversed_by']);
            $table->dropColumn(['payment_method', 'payment_reference', ...$record]);
        });
    }
};
