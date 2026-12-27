@extends('users.users.layout')

{{-- Officers cannot open each other's loans, so show only the client's name, loan number and balance here. --}}
@section('content')
<div class="page-wrapper">
    <div class="premium-card">
        <h1 class="ui-sr">Record Payment</h1>
        <form method="GET" action="{{ route('payments.create') }}" class="ui-filters">
            <div class="grow">
                <label class="ui-sr" for="search">Search</label>
                <input type="search" id="search" name="search" class="ui-input" placeholder="Client, phone or loan ID" value="{{ $search }}" maxlength="100" required>
            </div>
            <button type="submit" class="ui-btn ui-btn-primary">Search</button>
        </form>

        <div class="table-container">
            <table class="modern-table">
                <thead>
                    <tr>
                        <th>Loan ID</th>
                        <th>Client</th>
                        <th class="num">Balance (Ksh)</th>
                        <th class="actions">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($loans ?? [] as $loan)
                    <tr>
                        <td>{{ $loan->loan_no }}</td>
                        <td class="strong">{{ $loan->client->name }} {{ $loan->client->lname }}</td>
                        <td class="num strong">{{ number_format($loan->loan_balance, 2) }}</td>
                        <td class="actions">
                            <div class="row-actions">
                                <button type="button" class="ui-btn ui-btn-sm" data-bs-toggle="modal" data-bs-target="#payLoan{{ $loan->id }}">Record Payment</button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="empty">{{ $loans ? 'No loans with a balance to pay match your search.' : 'Search for the client or loan to record a payment.' }}</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($loans)<x-pager :paginator="$loans" />@endif
    </div>
</div>

@foreach ($loans ?? [] as $loan)
    {{-- Not x-field: after a mistake it would put the typed amount in every loan's form --}}
    @php
        $modalId = 'payLoan'.$loan->id;
        $returned = old('_modal') === $modalId;
    @endphp
    <x-modal :id="$modalId" title="Record Payment" :subtitle="$loan->loan_no.' for '.$loan->client->name.' '.$loan->client->lname" :action="route('loan.pay', $loan->id)" submit="Record Payment">
        <div class="ui-field">
            <label class="ui-label" for="{{ $modalId }}Amount">Amount paid (Ksh) <span class="ui-req" aria-hidden="true">*</span></label>
            <input type="number" step="0.01" min="0.01" max="{{ $loan->loan_balance }}" id="{{ $modalId }}Amount" name="amount_paid" class="ui-input" value="{{ $returned ? old('amount_paid') : '' }}" required>
            <p class="ui-hint">Loan balance: Ksh {{ number_format($loan->loan_balance, 2) }}</p>
            @if ($returned) @error('amount_paid')<span class="ui-error">{{ $message }}</span>@enderror @endif
        </div>
        <div class="ui-field">
            <label class="ui-label" for="{{ $modalId }}Date">Payment date <span class="ui-req" aria-hidden="true">*</span></label>
            <input type="date" id="{{ $modalId }}Date" name="payment_date" class="ui-input" value="{{ $returned ? old('payment_date') : now('Africa/Nairobi')->toDateString() }}" required>
            @if ($returned) @error('payment_date')<span class="ui-error">{{ $message }}</span>@enderror @endif
        </div>
        <x-payment-method :id="$modalId" :returned="$returned" />
    </x-modal>
@endforeach
@endsection
