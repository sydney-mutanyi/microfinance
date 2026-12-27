<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ClientOverride;
use App\Models\LoanProduct;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ClientOverrideController extends Controller
{
    public function edit(Client $client, LoanProduct $loanProduct)
    {
        $override = $client->overrideFor($loanProduct);

        return view('admin.client-overrides.form', [
            'client' => $client,
            'product' => $loanProduct,
            'override' => $override,
            'effective' => $loanProduct->withOverride($override),
        ]);
    }

    public function update(Request $request, Client $client, LoanProduct $loanProduct)
    {
        $groups = $request->validate([
            'groups' => 'required|array',
            'groups.*' => [Rule::in(array_keys(LoanProduct::RULE_GROUPS))],
        ], ['groups.required' => 'Tick at least one rule to change for this client.'])['groups'];

        // Only the ticked rules are read; the rest keep following the product
        $fields = collect($groups)->flatMap(fn ($group) => LoanProduct::RULE_GROUPS[$group]['fields'])->unique();
        $rules = collect(LoanProduct::ruleValidation())->filter(fn ($rule, $name) => $fields->contains(strtok($name, '.')))->all();

        $validated = $request->validate($rules + [
            'reason' => 'required|string|max:500',
            'expires_on' => 'nullable|date|after_or_equal:today',
        ], LoanProduct::RULE_MESSAGES);

        $values = $fields->mapWithKeys(fn ($field) => [$field => $validated[$field] ?? null])->all();
        if ($fields->contains('required_documents')) {
            $values['required_documents'] = array_values($values['required_documents'] ?? []);
        }

        $this->record($client, $loanProduct, $values, $validated['reason'], $validated['expires_on'] ?? null);

        return redirect()->route('client.recentHistory', $client)
            ->with('success', "{$loanProduct->name} rules for this client saved. They apply to new applications.");
    }

    public function destroy(Request $request, Client $client, LoanProduct $loanProduct)
    {
        $request->validate(
            ['removal_reason' => 'required|string|max:500'],
            ['removal_reason.required' => 'Give a reason for going back to the product\'s rules.']
        );

        if (!$client->overrideFor($loanProduct)) {
            return redirect()->route('client.recentHistory', $client)->with('error', "This client already follows the {$loanProduct->name} rules.");
        }

        $this->record($client, $loanProduct, [], $request->input('removal_reason'));

        return redirect()->route('client.recentHistory', $client)->with('success', "This client is back on the {$loanProduct->name} rules.");
    }

    private function record(Client $client, LoanProduct $product, array $rules, string $reason, ?string $expiresOn = null): void
    {
        ClientOverride::create([
            'client_id' => $client->id,
            'loan_product_id' => $product->id,
            'rules' => $rules,
            'reason' => $reason,
            'expires_on' => $expiresOn,
            'created_by' => auth()->id(),
            'created_by_name' => auth()->user()->name,
        ]);
    }
}
