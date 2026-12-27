<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Loan;
use App\Models\LoanProduct;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LoanProductController extends Controller
{
    public function index()
    {
        return view('admin.loan-products.index', [
            'products' => LoanProduct::withCount(['loans', 'overrides'])->orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return view('admin.loan-products.form', [
            'product' => new LoanProduct([
                'is_active' => true, 'fee_type' => 'standard', 'fee_min' => 10, 'fee_max' => 10, 'insurance_percentage' => 0, 'interest_min' => 0, 'repayment_frequencies' => ['monthly'],
                'amount_min' => 1, 'guarantors_required' => 1, 'collateral_percentage' => 100, 'required_documents' => ['National ID Copy'],
            ]),
        ]);
    }

    public function store(Request $request)
    {
        LoanProduct::create($this->validated($request));

        return redirect()->route('loan-products.index')->with('success', 'Loan product added.');
    }

    public function edit(LoanProduct $loanProduct)
    {
        return view('admin.loan-products.form', ['product' => $loanProduct]);
    }

    public function update(Request $request, LoanProduct $loanProduct)
    {
        $loanProduct->update($this->validated($request, $loanProduct));

        return redirect()->route('loan-products.index')->with('success', 'Loan product updated. Existing loans keep the rules they were applied for with.');
    }

    public function destroy(LoanProduct $loanProduct)
    {
        if ($loanProduct->loans()->exists() || $loanProduct->overrides()->exists()) {
            return redirect()->route('loan-products.index')->with('error', "\"{$loanProduct->name}\" has loans or client rules, so it cannot be deleted. Make it inactive instead.");
        }

        $loanProduct->delete();

        return redirect()->route('loan-products.index')->with('success', 'Loan product deleted.');
    }

    private function validated(Request $request, ?LoanProduct $product = null): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('loan_products')->ignore($product?->id)],
            'description' => 'nullable|string|max:255',
            'is_active' => 'required|boolean',
            'fee_type' => ['required', Rule::in(array_keys(LoanProduct::FEE_TYPES))],
            'repayment_frequencies' => 'required|array',
            'repayment_frequencies.*' => [Rule::in(array_keys(Loan::FREQUENCIES))],
        ] + LoanProduct::ruleValidation(), LoanProduct::RULE_MESSAGES + [
            'repayment_frequencies.required' => 'Tick at least one repayment frequency.',
        ]);

        // No box ticked means nothing is sent
        $validated['required_documents'] = array_values($validated['required_documents'] ?? []);

        $validated['repayment_frequencies'] = array_values($validated['repayment_frequencies']);

        return $validated;
    }
}
