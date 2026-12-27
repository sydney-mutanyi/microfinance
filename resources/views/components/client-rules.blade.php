{{-- The rules this client has that differ from the loan products, and every change made to them. Only admins can change them. --}}
@props(['client'])

@php
    $isAdmin = auth()->user()->role === 'admin';
    $history = $client->overrides()->with('product')->orderByDesc('id')->get();
    $latest = $history->unique('loan_product_id')->keyBy('loan_product_id');
@endphp
<div class="premium-card">
    <div class="section-header">
        <h2 class="section-title">
            Loan Rules for This Client
        </h2>
    </div>

    <div class="table-container">
        <table class="modern-table">
            <thead>
                <tr>
                    <th>Loan Product</th>
                    <th>Different for This Client</th>
                    <th>Applies Until</th>
                    @if ($isAdmin)<th class="actions">Action</th>@endif
                </tr>
            </thead>
            <tbody>
                @forelse (\App\Models\LoanProduct::orderBy('id')->get() as $product)
                    @php $override = $latest->get($product->id); @endphp
                    <tr>
                        <td class="strong">{{ $product->name }}</td>
                        <td>
                            @if ($override?->inForce())
                                <div>
                                    @foreach ($override->labels() as $label => $text)
                                        <div><span class="muted">{{ $label }}:</span> {{ $text }}</div>
                                    @endforeach
                                </div>
                            @else
                                <span class="muted">Follows the product</span>
                            @endif
                        </td>
                        <td>
                            @if ($override?->inForce())
                                {{ $override->expires_on?->format('M d, Y') ?? 'No end date' }}
                            @elseif ($override?->rules)
                                <span class="muted">Expired {{ $override->expires_on->format('M d, Y') }}</span>
                            @else
                                <span class="muted">—</span>
                            @endif
                        </td>
                        @if ($isAdmin)
                            <td class="actions"><a href="{{ route('client-overrides.edit', [$client, $product]) }}" class="ui-btn ui-btn-sm">Change Rules</a></td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty">No loan products yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($history->isNotEmpty())
        <h3 class="section-title mt-4 mb-3">Change History</h3>
        <div class="table-container">
            <table class="modern-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Changed By</th>
                        <th>Loan Product</th>
                        <th>Rules Set</th>
                        <th>Reason</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($history as $change)
                        <tr>
                            <td>{{ $change->created_at->format('M d, Y H:i') }}</td>
                            <td>{{ $change->created_by_name }}</td>
                            <td>{{ $change->product->name }}</td>
                            <td>
                                <div>
                                    @forelse ($change->labels() as $label => $text)
                                        <div><span class="muted">{{ $label }}:</span> {{ $text }}</div>
                                    @empty
                                        Back to the product's rules
                                    @endforelse
                                    @if ($change->expires_on)<div class="muted small-text">Until {{ $change->expires_on->format('M d, Y') }}</div>@endif
                                </div>
                            </td>
                            <td>{{ $change->reason }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
