{{-- The fields of one group in LoanProduct::RULE_GROUPS, filled from $product. Used for products and for client overrides. --}}
@switch($group)
    @case('fee')
        <x-field name="fee_min" label="Lowest fee (% of the loan)" type="number" step="0.01" min="0" max="100" :value="$product->fee_min" required />
        <x-field name="fee_max" label="Highest fee (% of the loan)" type="number" step="0.01" min="0" max="100" :value="$product->fee_max" hint="Same as the lowest for a fixed fee. Otherwise staff enter it on each application." required />
        @break
    @case('insurance')
        <x-field name="insurance_percentage" label="Insurance (% of the loan)" type="number" step="0.01" min="0" max="100" :value="$product->insurance_percentage" hint="0 for none. Otherwise it must be paid before the loan is approved." required />
        @break
    @case('amount')
        <x-field name="amount_min" label="Lowest amount (Ksh)" type="number" step="0.01" min="1" :value="$product->amount_min" required />
        <x-field name="amount_max" label="Highest amount (Ksh)" type="number" step="0.01" min="1" :value="$product->amount_max" hint="Leave empty for no limit." />
        @break
    @case('interest')
        <x-field name="interest_min" label="Lowest interest rate (%)" type="number" step="0.01" min="0" :value="$product->interest_min" required />
        <x-field name="interest_max" label="Highest interest rate (%)" type="number" step="0.01" min="0" :value="$product->interest_max" hint="Leave empty for no limit." />
        @break
    @case('period')
        <x-field name="period_max" label="Longest term (months)" type="number" min="1" max="600" :value="$product->period_max" hint="Leave empty for no limit." />
        @break
    @case('unpaid_loans')
        <x-field name="unpaid_loans_max" label="Other unpaid loans allowed" type="number" min="0" max="50" :value="$product->unpaid_loans_max" hint="0 for none. Leave empty for no limit." />
        @break
    @case('guarantors')
        <x-field name="guarantors_required" label="Guarantors needed" type="number" min="0" max="20" :value="$product->guarantors_required" hint="0 for none." required />
        @break
    @case('collateral')
        <x-field name="collateral_percentage" label="Collateral value (% of the loan)" type="number" min="0" max="1000" :value="$product->collateral_percentage" hint="0 for none. 100 means worth at least the loan amount." required />
        @break
    @case('documents')
        @php
            // After a mistake, an empty old list means every box was unticked, if this group was sent at all
            $documents = $errors->any() && in_array('documents', old('groups', ['documents'])) ? old('required_documents', []) : $product->required_documents;
        @endphp
        <fieldset class="wide">
            <legend class="ui-label">Documents needed</legend>
            <div class="ui-form-grid" style="gap: 4px 12px;">
                @foreach (\App\Models\LoanDocument::TYPES as $type)
                    @continue($type === 'Other')
                    <label class="d-flex align-items-center mb-0" style="gap: 8px;">
                        <input type="checkbox" name="required_documents[]" value="{{ $type }}" @checked(in_array($type, $documents))>
                        <span>{{ $type }}</span>
                    </label>
                @endforeach
            </div>
        </fieldset>
        @break
@endswitch
