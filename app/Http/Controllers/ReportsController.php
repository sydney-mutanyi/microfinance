<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Loan;
use App\Models\Transaction;


class ReportsController extends Controller
{
    public function getTransactionReport(Request $request)
    {
        $searchTerm = trim((string) $request->input('search', ''));
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $type = array_key_exists((string) $request->input('type'), Transaction::INCOME_TYPES) ? $request->input('type') : null;

        $query = Transaction::where('category', 'income');

        if ($searchTerm !== '') {
            $query->where(function ($q) use ($searchTerm) {
                // Types are searched by the name shown, e.g. "insurance"
                $types = array_keys(array_filter(Transaction::INCOME_TYPES, fn ($label) => stripos($label, $searchTerm) !== false));

                $q->where('description', 'like', "%$searchTerm%")
                  ->orWhereIn('type', $types)
                  ->orWhereHas('client', function ($client) use ($searchTerm) {
                      $client->whereRaw("CONCAT(name, ' ', lname) LIKE ?", ["%$searchTerm%"])
                             ->orWhere('phone', 'like', "%$searchTerm%");
                  });

                // Transaction numbers are displayed as #00012
                if (preg_match('/^(?:TRN-|#)?0*(\d+)$/i', $searchTerm, $match)) {
                    $q->orWhere('id', $match[1]);
                }
            });
        }

        // Either end of the date range can be left open
        $query->when($startDate, fn ($q) => $q->whereDate('date', '>=', $startDate))
            ->when($endDate, fn ($q) => $q->whereDate('date', '<=', $endDate));

        // Totals of each type for the same search and dates, whichever type is chosen
        // Reversed transactions are listed but never counted
        $found = (clone $query)->counted()->selectRaw('type, SUM(amount) AS total, COUNT(*) AS count')->groupBy('type')->get()->keyBy('type');
        $totals = collect(Transaction::INCOME_TYPES)
            ->filter(fn ($label, $key) => $found->has($key) || $key === $type || in_array($key, Transaction::MAIN_INCOME_TYPES))
            ->map(fn ($label, $key) => ['label' => $label, 'total' => (float) ($found[$key]->total ?? 0), 'count' => (int) ($found[$key]->count ?? 0)]);
        $allTotal = $totals->sum('total');
        $allCount = $totals->sum('count');
        $totalAmount = $type ? $totals[$type]['total'] : $allTotal;

        $transactions = $query->when($type, fn ($q) => $q->where('type', $type))
            ->with('client')->orderBy('date', 'desc')->orderBy('id', 'desc')->paginate(15)->withQueryString();

        $filters = ['search' => $searchTerm, 'type' => $type, 'start_date' => $startDate, 'end_date' => $endDate];

        return view('admin.incomeTransactions', compact('transactions', 'filters', 'type', 'totals', 'allTotal', 'allCount', 'totalAmount'));
    }


    public function getIncomeReport(Request $request)
    {
        // Example: Summing all income transactions for a specific period
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $income = Transaction::where('type', 'LAF Payment')
                    ->whereBetween('date', [$startDate, $endDate])
                    ->sum('amount');

        return view('admin.incomeTransactions');

       // return response()->json(['total_income' => $income]);
    }
}
