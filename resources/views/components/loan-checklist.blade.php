{{--
    What a loan's product requires and what is still missing. $items comes from Loan::requirements().
    With $loan, an admin can also waive a missing requirement or withdraw a waiver.
--}}
@props(['items', 'loan' => null])

@php $canWaive = $loan && auth()->user()->role === 'admin' && in_array($loan->status, ['draft', 'pending']); @endphp
<ul class="list-unstyled mb-0">
    @foreach ($items as $item)
        @php $waiver = $item['waiver'] ?? null; @endphp
        <li class="d-flex align-items-center flex-wrap py-1" style="gap: 10px;">
            <span @class(['ui-badge', 'info' => $waiver, 'ok' => $item['met'] && !$waiver, 'wait' => !$item['met']])>{{ $waiver ? 'Waived' : ($item['met'] ? 'Done' : 'Needed') }}</span>
            <span class="strong">{{ $item['label'] }}</span>
            <span class="muted">{{ $waiver ? $waiver->reason.' ('.$waiver->created_by_name.')' : $item['detail'] }}</span>
            @if ($canWaive && $waiver)
                <form method="POST" action="{{ route('loan-waivers.destroy', [$loan, $waiver]) }}" class="m-0"
                    data-confirm="{{ $item['label'] }} will be needed again for this loan." data-confirm-title="Withdraw this waiver?" data-confirm-button="Withdraw Waiver">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="ui-btn ui-btn-sm" aria-label="Withdraw waiver for {{ $item['label'] }}">Withdraw</button>
                </form>
            @elseif ($canWaive && !$item['met'])
                @php $modalId = 'waive'.$loop->index; @endphp
                <button type="button" class="ui-btn ui-btn-sm" data-bs-toggle="modal" data-bs-target="#{{ $modalId }}" aria-label="Waive {{ $item['label'] }}">Waive</button>
                <x-modal :id="$modalId" title="Waive this requirement?" :subtitle="$item['label']" :action="route('loan-waivers.store', $loan)" submit="Waive for This Loan">
                    <input type="hidden" name="requirement" value="{{ $item['id'] }}">
                    <x-field name="reason" :id="$modalId.'-reason'" label="Reason" type="textarea" rows="2" maxlength="500" hint="Applies to this loan only, and stays on its record." wide required />
                </x-modal>
            @endif
        </li>
    @endforeach
</ul>
