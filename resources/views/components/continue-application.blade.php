{{-- Link back into the wizard for a draft loan. Shown only to those LoanController::authorizeLoan lets in. --}}
@props(['loan', 'label' => 'Continue Application'])

@if ($loan->status === 'draft' && (auth()->user()->role === 'admin' || (int) $loan->created_by === (int) auth()->id()))
    <a href="{{ route('loan.application.requirements', $loan->id) }}" aria-label="Continue application {{ $loan->loan_no }}" {{ $attributes->class('ui-btn ui-btn-primary') }}>{{ $label }}</a>
@endif
