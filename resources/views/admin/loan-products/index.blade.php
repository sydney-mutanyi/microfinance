@extends('users.users.layout')

@section('content')
<div class="page-wrapper">
    <div class="premium-card">
        <div class="page-header">
            <div>
                <h1 class="ui-sr">Loan Products</h1>
                <p class="page-subtitle">Changes apply to new applications only. Existing loans keep their own rules.</p>
            </div>
            <a href="{{ route('loan-products.create') }}" class="ui-btn ui-btn-primary"><i class="fas fa-plus"></i> Add Loan Product</a>
        </div>

        <div class="table-container">
            <table class="modern-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Limits</th>
                        <th>Requirements</th>
                        <th>Loans</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($products as $product)
                        <tr>
                            <td>
                                <div>
                                    <div class="strong">{{ $product->name }}</div>
                                    <div class="muted small-text">{{ $product->description }}</div>
                                </div>
                            </td>
                            <td>
                                <div>
                                    <div>{{ $product->feeLabel() }}</div>
                                    <div>{{ $product->amountLabel() }}</div>
                                    <div>{{ $product->interestLabel() }} interest</div>
                                    <div>{{ $product->period_max ? 'Up to '.$product->period_max.' months' : 'Any term' }}</div>
                                    <div>Repaid: {{ $product->frequencyLabel() }}</div>
                                </div>
                            </td>
                            <td>
                                <div>
                                    @forelse ($product->requirementLabels() as $label)
                                        <div>{{ $label }}</div>
                                    @empty
                                        <span class="muted">None</span>
                                    @endforelse
                                </div>
                            </td>
                            <td>{{ $product->loans_count }}</td>
                            <td><x-status :value="$product->is_active ? 'active' : 'inactive'" /></td>
                            <td class="actions">
                                <div class="row-actions">
                                    <a href="{{ route('loan-products.edit', $product) }}" class="ui-btn ui-btn-sm">Edit</a>
                                    <form method="POST" action="{{ route('loan-products.destroy', $product) }}" data-danger
                                        data-confirm="&quot;{{ $product->name }}&quot; will be removed." data-confirm-title="Delete this loan product?" data-confirm-button="Delete">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="ui-btn ui-btn-sm ui-btn-quiet-danger" @disabled($product->loans_count || $product->overrides_count) @if ($product->loans_count || $product->overrides_count) title="Has loans or client rules, so it cannot be deleted" @endif>Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty">No loan products. Add one so that loans can be applied for.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
