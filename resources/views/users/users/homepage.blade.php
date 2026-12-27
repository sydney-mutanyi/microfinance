@extends('users.users.layout')

@section('content')
@php
    $isAdmin = auth()->user()->role === 'admin';
    // Officers see only the loans and expenses they recorded, as on the pages these boxes open
    $loans = fn () => \App\Models\Loan::query()->when(!$isAdmin, fn ($q) => $q->where('created_by', auth()->id()));
    $expenses = \App\Models\Expense::query()->when(!$isAdmin, fn ($q) => $q->where('user_id', auth()->id()));
    $stats = [
        ['Clients', number_format(\App\Models\Client::count()), route('clients.index')],
        [$isAdmin ? 'All Loans' : 'My Loans', number_format($loans()->count()), route('loans.index')],
        ['Awaiting Approval', number_format($loans()->where('status', 'pending')->count()), route('loans.index', ['status' => 'pending'])],
        ['Active Loans', number_format($loans()->where('status', 'approved')->count()), route('loans.index', ['status' => 'approved'])],
        // Income is for admins only, like the Income Report
        ...($isAdmin ? [['Total Income', 'Ksh '.number_format(\App\Models\Transaction::counted()->where('category', 'income')->sum('amount'), 0), route('getTransactionReport')]] : []),
        [$isAdmin ? 'Total Expenses' : 'My Expenses', 'Ksh '.number_format($expenses->sum('amount'), 0), route('expense.index')],
    ];
    $recentLoans = $loans()->with('client')->latest()->take(10)->get();
@endphp
<div class="page-wrapper">
    <h1 class="ui-sr">Dashboard</h1>

    <div class="info-cards ui-stats">
        @foreach ($stats as [$label, $value, $url])
            <{!! $url ? 'a href="'.e($url).'"' : 'div' !!} class="info-card">
                <div class="info-card-label">{{ $label }}</div>
                <div class="info-card-value">{{ $value }}</div>
            </{{ $url ? 'a' : 'div' }}>
        @endforeach
    </div>

    <div class="premium-card">
        <div class="section-header">
            <h2 class="section-title">Recent Loan Applications</h2>
            <a href="{{ route('loans.index') }}" class="ui-link">View all</a>
        </div>
        <div class="table-container">
            <table class="modern-table">
                <thead>
                    <tr>
                        <th>Loan ID</th>
                        <th>Client</th>
                        <th class="num">Amount (Ksh)</th>
                        <th>Status</th>
                        <th>Applied</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentLoans as $loan)
                        <tr>
                            <td><a href="{{ route('client.viewLoan', $loan->id) }}" class="ui-link">{{ $loan->loan_no }}</a></td>
                            <td class="strong">{{ $loan->client->name ?? 'N/A' }} {{ $loan->client->lname ?? '' }}</td>
                            <td class="num strong">{{ number_format($loan->amount, 2) }}</td>
                            <td><x-status :value="$loan->status" /></td>
                            <td class="muted">{{ $loan->created_at->diffForHumans() }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty">No loan applications yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
