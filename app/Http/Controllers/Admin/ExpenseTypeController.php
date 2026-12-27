<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExpenseType;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExpenseTypeController extends Controller
{
    public function index()
    {
        return view('admin.setup.index', [
            'title' => 'Expense Types',
            'singular' => 'expense type',
            'routes' => 'expense-types',
            'items' => ExpenseType::withCount('expenses as used_count')->orderBy('name')->get(),
            'usedBy' => 'Expenses',
            'hasDescription' => false,
        ]);
    }

    public function store(Request $request)
    {
        ExpenseType::create($this->validated($request));

        return redirect()->route('expense-types.index')->with('success', 'Expense type added.');
    }

    public function update(Request $request, ExpenseType $expenseType)
    {
        $expenseType->update($this->validated($request, $expenseType));

        return redirect()->route('expense-types.index')->with('success', 'Expense type updated.');
    }

    public function destroy(ExpenseType $expenseType)
    {
        if ($expenseType->expenses()->exists()) {
            return redirect()->route('expense-types.index')->with('error', "\"{$expenseType->name}\" has recorded expenses, so it cannot be deleted.");
        }

        $expenseType->delete();

        return redirect()->route('expense-types.index')->with('success', 'Expense type deleted.');
    }

    private function validated(Request $request, ?ExpenseType $expenseType = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('expense_types')->ignore($expenseType?->id)],
        ]);
    }
}
