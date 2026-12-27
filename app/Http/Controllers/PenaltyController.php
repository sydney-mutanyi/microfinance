<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Loan;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Penalties are recorded as income when the client pays them. They do not change a loan's balance. */
class PenaltyController extends Controller
{
    public function store(Request $request, Client $client)
    {
        $loans = self::loansFor($client);

        $validated = $request->validate([
            'penalty_amount' => 'required|numeric|min:0.01|max:99999999.99',
            'penalty_date' => 'required|date',
            'penalty_loan_id' => ['nullable', Rule::in($loans->pluck('id'))],
            'penalty_reason' => 'required|string|max:255',
        ], [], [
            'penalty_amount' => 'amount',
            'penalty_date' => 'payment date',
            'penalty_loan_id' => 'loan',
            'penalty_reason' => 'reason',
        ]);

        $loan = $loans->firstWhere('id', $validated['penalty_loan_id'] ?? null);

        Transaction::create([
            'client_id' => $client->id,
            'amount' => $validated['penalty_amount'],
            'type' => 'Penalty',
            'date' => $validated['penalty_date'],
            'description' => 'Penalty' . ($loan ? " for loan {$loan->loan_no}" : '') . ': ' . $validated['penalty_reason'],
            'category' => 'income',
            'loan_id' => $loan?->id,
        ]);

        return redirect()->back()->with('success', 'Penalty payment of Ksh ' . number_format($validated['penalty_amount'], 2) . ' recorded.');
    }

    /** The loans a penalty can be for. Officers see only the loans they created. */
    public static function loansFor(Client $client)
    {
        return Loan::where('client_id', $client->id)
            ->whereIn('status', ['approved', 'closed'])
            ->when(auth()->user()->role !== 'admin', fn ($query) => $query->where('created_by', auth()->id()))
            ->orderByDesc('id')
            ->get();
    }
}
