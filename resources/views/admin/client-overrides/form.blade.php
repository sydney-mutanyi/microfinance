{{-- Change the rules one client gets under one loan product --}}
@extends('users.users.layout')

@section('content')
@php
    $changed = $errors->any() ? old('groups', []) : ($override ? array_keys(array_filter(
        \App\Models\LoanProduct::RULE_GROUPS,
        fn ($group) => array_key_exists($group['fields'][0], $override->rules)
    )) : []);
@endphp
<div class="page-wrapper">
    <div class="premium-card narrow">
        <div class="page-header">
            <div>
                <h1 class="page-title">{{ $product->name }} rules for {{ $client->name }} {{ $client->lname }}</h1>
                <p class="page-subtitle">Tick only the rules that differ. The rest keep following the product. Loans already applied for do not change.</p>
            </div>
            <a href="{{ route('client.recentHistory', $client) }}" class="ui-btn ui-btn-sm"><i class="fas fa-arrow-left"></i> Back to Client</a>
        </div>

        <form method="POST" action="{{ route('client-overrides.update', [$client, $product]) }}">
            @csrf
            @method('PUT')

            @foreach (\App\Models\LoanProduct::RULE_GROUPS as $key => $group)
                <div class="py-2" style="border-bottom: 1px solid var(--ui-line);">
                    <label class="d-flex align-items-center flex-wrap mb-0" style="gap: 10px;">
                        <input type="checkbox" name="groups[]" value="{{ $key }}" data-rule="rule-{{ $key }}" @checked(in_array($key, $changed))>
                        <span class="strong">{{ $group['label'] }}</span>
                        <span class="muted">Product: {{ $product->ruleText($key) }}</span>
                    </label>
                    <fieldset id="rule-{{ $key }}" class="ui-form-grid mt-2">
                        @include('admin.loan-products.rule-fields', ['group' => $key, 'product' => $effective])
                    </fieldset>
                </div>
            @endforeach

            <div class="ui-form-grid mt-3">
                <x-field name="reason" label="Reason for this change" type="textarea" rows="2" maxlength="500" hint="Kept in the client's history." wide required />
                <x-field name="expires_on" label="Last day it applies" type="date" :min="today()->toDateString()" :value="$override?->expires_on?->toDateString()" hint="Leave empty if it does not expire." />
            </div>

            <div class="ui-form-actions">
                <button type="submit" class="ui-btn ui-btn-primary">Save Client Rules</button>
            </div>
        </form>
    </div>

    @if ($override)
        <div class="premium-card narrow">
            <h2 class="section-title mb-3">Go back to the product's rules</h2>
            <form method="POST" action="{{ route('client-overrides.destroy', [$client, $product]) }}">
                @csrf
                @method('DELETE')
                <x-field name="removal_reason" label="Reason" maxlength="500" hint="The history is kept." required />
                <div class="ui-form-actions">
                    <button type="submit" class="ui-btn ui-btn-quiet-danger">Remove Client Rules</button>
                </div>
            </form>
        </div>
    @endif
</div>

<script>
    // The fields of a rule show only while it is ticked
    document.querySelectorAll('[data-rule]').forEach(function (box) {
        var fields = document.getElementById(box.getAttribute('data-rule'));
        var sync = function () { fields.hidden = fields.disabled = !box.checked; fields.style.display = box.checked ? '' : 'none'; };
        box.addEventListener('change', sync);
        sync();
    });
</script>
@endsection
