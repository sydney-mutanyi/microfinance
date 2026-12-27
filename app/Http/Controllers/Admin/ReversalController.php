<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Loan;
use App\Models\LoanPayment;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Corrects money recorded by mistake. Nothing is deleted: the entry is marked reversed and its effects are undone. */
class ReversalController extends Controller
{
    /** Undo a loan repayment: the loan's balance, its schedule and the interest counted as income. */
    public function loanPayment(Request $request, LoanPayment $payment)
    {
        $reason = $this->reason($request);

        return DB::transaction(function () use ($payment, $reason) {
            // The same lock as LoanController::payLoan
            $loan = Loan::lockForUpdate()->findOrFail($payment->loan_id);
            $payment->refresh();
            if ($payment->reversed_at) {
                return back()->with('error', 'This payment has already been reversed.');
            }

            // Payments made after this one now cover earlier instalments, so their interest part can change
            $later = $loan->payments()->where('id', '>', $payment->id)->orderBy('id')->get();
            $income = Transaction::whereIn('loan_payment_id', [$payment->id, ...$later->pluck('id')])->get()->keyBy('loan_payment_id');
            if ($income->count() !== $later->count() + 1) {
                return back()->with('error', 'This payment is too old to reverse here: its interest cannot be matched in the income report.');
            }

            $payment->markReversed($reason);
            $income[$payment->id]->markReversed($reason);

            foreach ($later as $next) {
                $next->update(['remaining_balance' => round($next->remaining_balance + $payment->amount_paid, 2)]);
                $income[$next->id]->update(['amount' => $loan->interestInPayment((float) $next->amount_paid, (float) $next->remaining_balance)]);
            }

            // A loan this payment had closed is open again
            $loan->update([
                'loan_balance' => round($loan->loan_balance + $payment->amount_paid, 2),
                'status' => 'approved',
            ]);
            $loan->syncScheduleStatus();

            return back()->with('success', 'Payment of Ksh ' . number_format($payment->amount_paid, 2)
                . ' reversed. The loan balance is now Ksh ' . number_format($loan->loan_balance, 2) . '.');
        });
    }

    /** Undo any other income: LAF, insurance, application fee, penalty or registration fee. */
    public function transaction(Request $request, Transaction $transaction)
    {
        $reason = $this->reason($request);

        return DB::transaction(function () use ($transaction, $reason) {
            // The same lock as approveLoan, so a loan cannot be approved on a fee that is being reversed
            $client = Client::lockForUpdate()->findOrFail($transaction->client_id);
            $transaction->refresh();

            if ($error = $this->undo($transaction, $client)) {
                return back()->with('error', $error);
            }
            $transaction->markReversed($reason);

            return back()->with('success', "{$transaction->type_label} of Ksh " . number_format($transaction->amount, 2) . ' reversed.');
        });
    }

    /** Undo what the transaction changed besides income. Returns why it cannot be undone, or null. */
    private function undo(Transaction $transaction, Client $client): ?string
    {
        if ($transaction->reversed_at) {
            return 'This transaction has already been reversed.';
        }

        switch ($transaction->type) {
            case 'Fee':
                return 'Interest is part of a loan repayment. Reverse the repayment on the loan\'s page.';

            case 'LAF Payment':
                if (round($client->laf_balance, 2) < round($transaction->amount, 2)) {
                    return 'This LAF has already been used for a loan. The client\'s LAF balance is only Ksh ' . number_format($client->laf_balance, 2) . '.';
                }
                $client->updateLafBalance(-$transaction->amount);

                return null;

            case 'Insurance':
            case 'Application Fee':
                $loan = $transaction->loan;
                if (!$loan) {
                    return 'The loan this was paid for could not be found.';
                }
                if (in_array($loan->status, ['approved', 'closed'])) {
                    return "Loan {$loan->loan_no} was approved with this payment, so it cannot be reversed.";
                }
                $loan->update($transaction->type === 'Insurance' ? ['insurance_paid_on' => null] : ['application_fee_paid' => false]);

                return null;
        }

        return null;
    }

    private function reason(Request $request): string
    {
        return $request->validate(['reversal_reason' => 'required|string|max:500'], [], ['reversal_reason' => 'reason'])['reversal_reason'];
    }
}
