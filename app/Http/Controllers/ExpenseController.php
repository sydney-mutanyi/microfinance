<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Expense;
use App\Models\ExpenseType;


class ExpenseController extends Controller
{


    public function create(Request $request) {
        $query = Expense::query();

        // Admin sees all expenses, officers see only their own
        if (auth()->user()->role !== 'admin') {
            $query->where('user_id', auth()->id());
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(fn ($q) => $q->where('description', 'like', "%{$search}%")
                ->orWhereHas('expenseType', fn ($type) => $type->where('name', 'like', "%{$search}%")));
        }

        // Either end of the date range can be left open
        $query->when($request->filled('start_date'), fn ($q) => $q->whereDate('date', '>=', $request->start_date))
            ->when($request->filled('end_date'), fn ($q) => $q->whereDate('date', '<=', $request->end_date));

        $expenseType = ExpenseType::orderBy('id')->get();
        $type = $expenseType->firstWhere('id', (int) $request->input('type'));

        // Totals of each type for the same search and dates, whichever type is chosen.
        // With many types, only the ones in use are shown.
        $found = (clone $query)->selectRaw('expense_type_id, SUM(amount) AS total, COUNT(*) AS count')
            ->groupBy('expense_type_id')->get()->keyBy('expense_type_id');
        $totals = $expenseType->keyBy('id')
            ->filter(fn ($item) => $expenseType->count() <= 6 || $found->has($item->id) || $item->is($type))
            ->map(fn ($item) => ['label' => $item->name, 'total' => (float) ($found[$item->id]->total ?? 0), 'count' => (int) ($found[$item->id]->count ?? 0)]);
        $allTotal = $totals->sum('total');
        $allCount = $totals->sum('count');
        $totalAmount = $type ? $totals[$type->id]['total'] : $allTotal;

        $expenses = $query->when($type, fn ($q) => $q->where('expense_type_id', $type->id))->with('expenseType')->orderBy('date', 'desc')->orderBy('id', 'desc')
            ->paginate(15)->withQueryString();

        $filters = [
            'search' => $request->input('search'),
            'type' => $type?->id,
            'start_date' => $request->input('start_date'),
            'end_date' => $request->input('end_date'),
        ];

        return view('admin.createExpense', compact('expenseType', 'expenses', 'filters', 'type', 'totals', 'allTotal', 'allCount', 'totalAmount'));
    }
    public function create12(){

        $expenseType = ExpenseType::all();

        $expenses = Expense::orderBy('created_at', 'desc')->get();

        return view('admin.createExpense',compact('expenseType','expenses'));
    }

    public function store(Request $request)
{
    $validated = $request->validate([
        'amount' => 'required|numeric',
        'description' => 'required|string',
        'expense_type_id' => 'required|exists:expense_types,id',
        'date' => 'required',

    ]);

    $validated['user_id'] = auth()->id();

    Expense::create($validated);

    return redirect()->back()->with('success', 'Expense recorded successfully.');
}

}
