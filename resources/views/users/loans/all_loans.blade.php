@extends('users.users.layout')

@php
    use App\Support\ReportPeriod;

    $status = $filters['status'];
    $link = fn (?string $to) => ReportPeriod::link('loans.index', ['status' => $to] + $filters);
    $toRepay = $stats['repaid'] + $stats['balance'];
    $names = ['draft' => 'Draft', 'pending' => 'Pending', 'approved' => 'Approved', 'closed' => 'Closed', 'rejected' => 'Rejected'];
@endphp

@section('content')
<div class="page-wrapper">
    <h1 class="ui-sr">All Loans</h1>

    <x-report-filters route="loans.index" :filters="$filters" by="status" placeholder="Client, phone or loan number" />

    <section class="ui-totals is-loans" aria-label="Loan totals">
        <div class="ui-type">
            <div class="ui-type-name">Total lent</div>
            <div class="ui-type-amount">Ksh {{ number_format($stats['lent'], 2) }}</div>
            <small>{{ $counts['approved'] + $counts['closed'] }} {{ str('loan')->plural($counts['approved'] + $counts['closed']) }} given out</small>
        </div>
        <div class="ui-type">
            <div class="ui-type-name">Repaid</div>
            <div class="ui-type-amount">Ksh {{ number_format($stats['repaid'], 2) }}</div>
            <small>{{ $toRepay > 0 ? floor($stats['repaid'] / $toRepay * 100) : 0 }}% of loans plus interest</small>
        </div>
        <div class="ui-type">
            <div class="ui-type-name">Balance owed</div>
            <div class="ui-type-amount">Ksh {{ number_format($stats['balance'], 2) }}</div>
            <small>On {{ $counts['approved'] }} {{ str('loan')->plural($counts['approved']) }}, with interest</small>
        </div>
        <a @class(['ui-type', 'is-late' => $stats['overdue_count']]) href="{{ $link('overdue') }}" @if ($status === 'overdue') aria-current="true" @endif>
            <div class="ui-type-name">Overdue</div>
            <div class="ui-type-amount">Ksh {{ number_format($stats['overdue'], 2) }}</div>
            <small>{{ $stats['overdue_count'] ? $stats['overdue_count'].' '.str('loan')->plural($stats['overdue_count']).' behind on payments' : 'No late payments' }}</small>
        </a>
    </section>

    {{-- Click a status to see only those loans --}}
    <nav class="ui-totals is-statuses" aria-label="Loans by status">
        <a class="ui-type" href="{{ $link(null) }}" @if (!$status) aria-current="true" @endif>
            <span class="ui-type-name">All</span><span class="ui-type-amount">{{ number_format(array_sum($counts)) }}</span>
        </a>
        @foreach ($names as $key => $name)
            <a @class(['ui-type', 'is-zero' => !$counts[$key]]) href="{{ $link($key) }}" @if ($status === $key) aria-current="true" @endif>
                <span class="ui-type-name">{{ $name }}</span><span class="ui-type-amount">{{ number_format($counts[$key]) }}</span>
            </a>
        @endforeach
    </nav>

    <div class="premium-card">
        <div class="section-header">
            <h2 class="section-title">{{ $status ? ($names[$status] ?? 'Overdue') : 'All' }} loans</h2>
            @if ($status)<a class="ui-btn ui-btn-sm" href="{{ $link(null) }}">Show all loans</a>@endif
        </div>
        <div class="table-container">
            <table class="modern-table">
                <thead>
                    <tr>
                        <th>Loan</th>
                        <th>Client</th>
                        <th class="num">Amount (Ksh)</th>
                        <th class="num">Balance</th>
                        <th>Next payment</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($loans as $loan)
                        @php $due = $loan->nextDue(); @endphp
                        <tr>
                            <td class="nowrap"><div><a href="{{ route('client.viewLoan', $loan->id) }}" class="ui-link">{{ $loan->loan_no }}</a><small>{{ $loan->created_at->timezone(ReportPeriod::ZONE)->format('M j, Y') }}</small></div></td>
                            <td><div class="strong">{{ $loan->client->name }} {{ $loan->client->lname }}<small>{{ $loan->client->phone }}</small></div></td>
                            <td class="num strong">{{ number_format($loan->amount, 2) }}</td>
                            <td class="num">{{ in_array($loan->status, ['approved', 'closed']) ? number_format($loan->loan_balance, 2) : '—' }}</td>
                            <td class="nowrap">
                                <div>{{ $due ? ReportPeriod::day($due['due_date']) : '—' }}@if ($due && $due['overdue'] > 0)<small class="neg">Overdue Ksh {{ number_format($due['overdue'], 2) }}</small>@endif</div>
                            </td>
                            <td><div class="row-actions"><x-status :value="$loan->status" /><x-continue-application :loan="$loan" label="Continue" class="ui-btn-sm" /></div></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="empty">{{ array_filter($filters) ? 'No loans found for these filters.' : 'No loans yet.' }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-pager :paginator="$loans" />
    </div>
</div>
@endsection
