<x-modal id="addExpenseModal" title="New Expense" :action="route('expense.store')" submit="Save Expense">
    <x-field name="description" label="Details" placeholder="What was the money spent on?" wide required />
    <x-field name="expense_type_id" label="Category" type="select" wide required>
        <option value="" selected disabled>Select category</option>
        @foreach ($expenseType as $x)
            <option value="{{ $x->id }}" @selected(old('expense_type_id') == $x->id)>{{ $x->name }}</option>
        @endforeach
    </x-field>
    <x-field name="amount" label="Amount (Ksh)" type="number" step="0.01" required />
    <x-field name="date" label="Date" type="date" required />
</x-modal>
