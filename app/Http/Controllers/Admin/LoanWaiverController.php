<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Loan;
use App\Models\LoanWaiver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LoanWaiverController extends Controller
{
    private const DECIDED = 'Requirements can only be waived before the loan is approved or rejected.';

    public function store(Request $request, Loan $loan)
    {
        $validated = $request->validate([
            'requirement' => 'required|string',
            'reason' => 'required|string|max:500',
        ]);

        return $this->whileUndecided($loan, function (Loan $loan) use ($validated) {
            $item = collect($loan->requirements())->firstWhere('id', $validated['requirement']);
            if (!$item || $item['met']) {
                return redirect()->back()->with('error', 'That requirement does not need a waiver.');
            }

            LoanWaiver::create([
                'loan_id' => $loan->id,
                'requirement' => $item['id'],
                'label' => $item['label'],
                'reason' => $validated['reason'],
                'created_by' => auth()->id(),
                'created_by_name' => auth()->user()->name,
            ]);

            return redirect()->back()->with('success', "Waived for this loan only: {$item['label']}.");
        });
    }

    public function destroy(Loan $loan, LoanWaiver $waiver)
    {
        abort_unless($waiver->loan_id === $loan->id, 404);

        return $this->whileUndecided($loan, function () use ($waiver) {
            LoanWaiver::whereKey($waiver->id)->whereNull('withdrawn_at')
                ->update(['withdrawn_at' => now(), 'withdrawn_by_name' => auth()->user()->name]);

            return redirect()->back()->with('success', "Waiver withdrawn: {$waiver->label}.");
        });
    }

    /** Takes the same lock as approveLoan, so a waiver cannot change while the loan is being approved. */
    private function whileUndecided(Loan $loan, callable $change)
    {
        return DB::transaction(function () use ($loan, $change) {
            Client::whereKey($loan->client_id)->lockForUpdate()->first();
            $loan->refresh();

            return in_array($loan->status, ['draft', 'pending'])
                ? $change($loan)
                : redirect()->back()->with('error', self::DECIDED);
        });
    }
}
