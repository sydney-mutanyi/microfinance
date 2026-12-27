{{--
    Loan application progress, shared by every page of the wizard.
    $done: keys of the steps that are really complete. The first one that is not is the current step.
--}}
@php
    $steps = [
        'client' => 'Select Client',
        'details' => 'Loan Details',
        'guarantors' => 'Guarantors',
        'collateral' => 'Collateral',
        'documents' => 'Documents',
    ];
    $current = collect(array_keys($steps))->first(fn ($key) => !in_array($key, $done));
@endphp
<style>
    .steps-row { display: flex; align-items: center; margin-bottom: 12px; }
    .step-item { display: flex; align-items: center; gap: 6px; flex: 1; color: var(--ui-muted); font-size: 13px; font-weight: 500; white-space: nowrap; }
    .step-item:last-child { flex: 0 0 auto; }
    .step-item:not(:last-child)::after { content: ''; flex: 1; height: 1px; background: #cbd5e1; margin: 0 10px; }
    .step-item.done:not(:last-child)::after { background: var(--ui-accent); }
    .step-num { width: 22px; height: 22px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; border: 1px solid #cbd5e1; border-radius: 50%; background: #fff; font-size: 12px; }
    .step-item.done .step-num { background: var(--ui-accent); border-color: var(--ui-accent); color: #fff; font-size: 10px; }
    .step-item.active .step-num { border-color: var(--ui-accent); color: var(--ui-accent); font-weight: 600; }
    .step-item.active { color: var(--ui-ink); font-weight: 600; }
    /* Phones: only the current step keeps its name on screen */
    @media (max-width: 767.98px) {
        .step-item:not(.active) .step-text { position: absolute; width: 1px; height: 1px; overflow: hidden; clip-path: inset(50%); }
        .step-item:not(:last-child)::after { margin: 0 6px; }
    }
</style>
<div class="steps-row">
    @foreach ($steps as $key => $label)
        @php $state = in_array($key, $done) ? 'done' : ($key === $current ? 'active' : 'inactive'); @endphp
        <div class="step-item {{ $state }}" @if ($state === 'active') aria-current="step" @endif>
            <div class="step-num">@if ($state === 'done')<i class="fas fa-check"></i>@else{{ $loop->iteration }}@endif</div>
            <div class="step-text">{{ $label }}</div>
        </div>
    @endforeach
</div>
