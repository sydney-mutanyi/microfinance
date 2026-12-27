{{--
    Approve or Reject button for a pending loan. Both ask for confirmation, naming the client and amount.
    Rejecting a loan that LAF was paid for also asks whether to return or keep that LAF.
--}}
@props(['loan', 'decision'])

@php
    $approve = $decision === 'approve';
    $summary = $loan->loan_no.' for '.trim(($loan->client->name ?? '').' '.($loan->client->lname ?? '')).', Ksh '.number_format($loan->amount, 2);
    $laf = $approve ? 0 : $loan->lafPaid();
    $buttonClasses = ['ui-btn', 'ui-btn-primary' => $approve, 'ui-btn-quiet-danger' => !$approve];
@endphp
@if ($laf > 0)
    @php $modalId = 'rejectLoan'.$loan->id; @endphp
    <button type="button" data-bs-toggle="modal" data-bs-target="#{{ $modalId }}" {{ $attributes->class($buttonClasses) }}>Reject</button>
    <div style="white-space: normal; text-align: left;">
        <x-modal :id="$modalId" title="Reject this loan?" :subtitle="$summary" :action="route('loan.reject', $loan->id)" submit="Reject Loan">
            <fieldset class="wide">
                <legend class="ui-label">The client paid Ksh {{ number_format($laf, 2) }} LAF for this loan. What should happen to it?</legend>
                <label class="d-flex mb-2" style="gap: 8px;">
                    <input type="radio" name="laf_action" value="return" required>
                    <span>Return it to the client's LAF balance</span>
                </label>
                <label class="d-flex mb-0" style="gap: 8px;">
                    <input type="radio" name="laf_action" value="keep" required>
                    <span>Keep it</span>
                </label>
            </fieldset>
        </x-modal>
    </div>
@else
    <form method="POST" action="{{ route($approve ? 'approveLoan' : 'loan.reject', $loan->id) }}"
        data-confirm="{{ $summary }}." data-confirm-title="{{ $approve ? 'Approve this loan?' : 'Reject this loan?' }}"
        data-confirm-button="{{ $approve ? 'Approve Loan' : 'Reject Loan' }}" @if (!$approve) data-danger @endif>
        @csrf
        <button type="submit" {{ $attributes->class($buttonClasses) }}>{{ $approve ? 'Approve' : 'Reject' }}</button>
    </form>
@endif
