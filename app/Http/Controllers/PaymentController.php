<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use Illuminate\Http\Request;

/**
 * Lets any officer find a loan and record a payment on it. Officers cannot open
 * each other's loans, so this shows only the client's name, loan number and balance.
 * The payment itself is saved by LoanController::payLoan.
 */
class PaymentController extends Controller
{
    public function create(Request $request)
    {
        $request->validate(['search' => 'nullable|string|max:100']);
        $search = trim((string) $request->query('search'));

        // Nothing is listed until something is searched for
        $loans = $search === '' ? null : Loan::with('client:id,name,lname')
            ->select('id', 'client_id', 'loan_balance')
            ->where('status', 'approved')
            ->search($search)
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        return view('users.loans.payments', compact('loans', 'search'));
    }
}
