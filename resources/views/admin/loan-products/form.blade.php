{{-- Add or edit a loan product --}}
@extends('users.users.layout')

@section('content')
<div class="page-wrapper">
    <div class="premium-card narrow">
        <div class="page-header">
            <h1 class="page-title">{{ $product->exists ? 'Edit '.$product->name : 'Add Loan Product' }}</h1>
            <a href="{{ route('loan-products.index') }}" class="ui-btn ui-btn-sm"><i class="fas fa-arrow-left"></i> Back to List</a>
        </div>

        <form method="POST" action="{{ $product->exists ? route('loan-products.update', $product) : route('loan-products.store') }}">
            @csrf
            @if ($product->exists) @method('PUT') @endif

            <h2 class="ui-form-section">Product</h2>
            <div class="ui-form-grid">
                <x-field name="name" label="Name" :value="$product->name" maxlength="255" required />
                <x-field name="is_active" label="Status" type="select" hint="Inactive products cannot be chosen for new loans." required>
                    <option value="1" @selected(old('is_active', (int) $product->is_active) == 1)>Active</option>
                    <option value="0" @selected(old('is_active', (int) $product->is_active) == 0)>Inactive</option>
                </x-field>
                <x-field name="description" label="Description" :value="$product->description" maxlength="255" wide />
            </div>

            <h2 class="ui-form-section">Fee and Insurance</h2>
            <div class="ui-form-grid">
                <x-field name="fee_type" label="How the fee is paid" type="select" wide required>
                    @foreach (\App\Models\LoanProduct::FEE_TYPES as $key => $label)
                        <option value="{{ $key }}" @selected(old('fee_type', $product->fee_type) === $key)>{{ $label }}</option>
                    @endforeach
                </x-field>
                @include('admin.loan-products.rule-fields', ['group' => 'fee'])
                @include('admin.loan-products.rule-fields', ['group' => 'insurance'])
            </div>

            <h2 class="ui-form-section">Limits</h2>
            <div class="ui-form-grid">
                @include('admin.loan-products.rule-fields', ['group' => 'amount'])
                @include('admin.loan-products.rule-fields', ['group' => 'interest'])
                @include('admin.loan-products.rule-fields', ['group' => 'period'])
                @include('admin.loan-products.rule-fields', ['group' => 'unpaid_loans'])
                @php $frequencies = $errors->any() ? old('repayment_frequencies', []) : $product->frequencies(); @endphp
                <fieldset @class(['wide', 'has-error' => $errors->has('repayment_frequencies')])>
                    <legend class="ui-label">Repayments can be made <span class="ui-req" aria-hidden="true">*</span></legend>
                    <div class="d-flex flex-wrap" style="gap: 4px 24px;">
                        @foreach (\App\Models\Loan::FREQUENCIES as $key => $label)
                            <label class="d-flex align-items-center mb-0" style="gap: 8px;">
                                <input type="checkbox" name="repayment_frequencies[]" value="{{ $key }}" @checked(in_array($key, $frequencies))>
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    <p class="ui-hint">If you tick more than one, staff choose on each application.</p>
                    @error('repayment_frequencies')<span class="ui-error">{{ $message }}</span>@enderror
                </fieldset>
            </div>

            <h2 class="ui-form-section">Requirements</h2>
            <div class="ui-form-grid">
                @include('admin.loan-products.rule-fields', ['group' => 'guarantors'])
                @include('admin.loan-products.rule-fields', ['group' => 'collateral'])
                @include('admin.loan-products.rule-fields', ['group' => 'documents'])
            </div>

            <div class="ui-form-actions">
                <button type="submit" class="ui-btn ui-btn-primary">{{ $product->exists ? 'Save Changes' : 'Add Loan Product' }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
