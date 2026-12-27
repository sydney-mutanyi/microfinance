@extends('users.users.layout')

@section('content')
<div class="page-wrapper">
    <h1 class="ui-sr">Income Report</h1>

    <x-report-filters route="getTransactionReport" :filters="$filters" placeholder="Client, phone or #00012" />
    <x-report-totals route="getTransactionReport" :filters="$filters" :items="$totals" title="All income" :total="$allTotal" :count="$allCount" noun="transaction" />

    <div class="premium-card">
        <div class="section-header">
            <h2 class="section-title">{{ $type ? $totals[$type]['label'] : 'All' }} transactions</h2>
            @if ($type)<a class="ui-btn ui-btn-sm" href="{{ \App\Support\ReportPeriod::link('getTransactionReport', ['type' => null] + $filters) }}">Show all types</a>@endif
        </div>
        <div class="table-container">
            <table class="modern-table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Date</th>
                        <th>Client</th>
                        <th>Details</th>
                        <th>Type</th>
                        <th class="num">Amount (Ksh)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transactions as $transaction)
                        <tr>
                            <td class="muted">#{{ str_pad($transaction->id, 5, '0', STR_PAD_LEFT) }}</td>
                            <td class="nowrap">{{ \App\Support\ReportPeriod::day($transaction->date) }}</td>
                            <td class="nowrap"><a class="ui-link" href="{{ route('client.recentHistory', $transaction->client_id) }}">{{ $transaction->client->name }} {{ $transaction->client->lname }}</a></td>
                            <td>{{ $transaction->description ?: 'N/A' }}</td>
                            <td><span class="ui-badge">{{ $transaction->type_label }}</span></td>
                            <td class="num strong">{{ number_format($transaction->amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="empty">No {{ $type ? $totals[$type]['label'].' income' : 'income' }} found for these filters.</td>
                        </tr>
                    @endforelse

                    @if($transactions->count() > 0)
                        <tr class="totals-row">
                            <td colspan="5" class="num muted">Total {{ $type ? $totals[$type]['label'] : 'income' }}</td>
                            <td class="num">Ksh {{ number_format($totalAmount, 2) }}</td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
        <x-pager :paginator="$transactions" />
    </div>
</div>
@endsection
