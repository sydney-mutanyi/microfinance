@extends('users.users.layout')

@section('content')
<div class="page-wrapper">
    <h1 class="ui-sr">Expenses</h1>

    <x-report-filters route="expense.index" :filters="$filters" placeholder="Details or expense type" />
    <x-report-totals route="expense.index" :filters="$filters" :items="$totals" title="{{ Auth::user()->role === 'admin' ? 'All expenses' : 'My expenses' }}" :total="$allTotal" :count="$allCount" noun="expense" />

    <div class="premium-card">
        <div class="section-header">
            <h2 class="section-title">{{ $type ? $type->name.' expenses' : 'All types' }}</h2>
            <div class="header-actions">
                @if ($type)<a class="ui-btn ui-btn-sm" href="{{ \App\Support\ReportPeriod::link('expense.index', ['type' => null] + $filters) }}">Show all types</a>@endif
                <button type="button" class="ui-btn ui-btn-sm ui-btn-primary" id="addBtn" data-bs-toggle="modal" data-bs-target="#addExpenseModal"><i class="fas fa-plus"></i> Add Expense</button>
            </div>
        </div>
        <div class="table-container">
            <table class="modern-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Details</th>
                        <th>Type</th>
                        <th class="num">Amount (Ksh)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($expenses as $x)
                        <tr>
                            <td class="nowrap">{{ \App\Support\ReportPeriod::day($x->date) }}</td>
                            <td>{{ $x->description ?: 'N/A' }}</td>
                            <td><span class="ui-badge">{{ $x->expenseType->name }}</span></td>
                            <td class="num strong">{{ number_format($x->amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="empty">{{ array_filter($filters) ? 'No expenses found for these filters.' : 'No expenses recorded yet.' }}</td>
                        </tr>
                    @endforelse

                    @if($expenses->count() > 0)
                        <tr class="totals-row">
                            <td colspan="3" class="num muted">Total {{ $type ? $type->name : 'expenses' }}</td>
                            <td class="num">Ksh {{ number_format($totalAmount, 2) }}</td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
        <x-pager :paginator="$expenses" />
    </div>
</div>

@include('components.modals.addExpense', [$expenseType])
@endsection
