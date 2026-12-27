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
                        <th>Recorded By</th>
                        <th class="num">Amount (Ksh)</th>
                        <th class="actions">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transactions as $transaction)
                        <tr>
                            <td class="muted">#{{ str_pad($transaction->id, 5, '0', STR_PAD_LEFT) }}</td>
                            <td class="nowrap">{{ \App\Support\ReportPeriod::day($transaction->date) }}</td>
                            <td class="nowrap"><a class="ui-link" href="{{ route('client.recentHistory', $transaction->client_id) }}">{{ $transaction->client->name }} {{ $transaction->client->lname }}</a></td>
                            <td>
                                {{ $transaction->description ?: 'N/A' }}
                                @if ($transaction->reversed_at)<small>Reversed by {{ $transaction->reversed_by_name }}, {{ $transaction->reversed_at->timezone(\App\Support\ReportPeriod::ZONE)->format('M d, Y H:i') }}: {{ $transaction->reversal_reason }}</small>@endif
                            </td>
                            <td><span class="ui-badge">{{ $transaction->type_label }}</span></td>
                            <td>{{ $transaction->recorded_by_name ?? '—' }}</td>
                            @if ($transaction->reversed_at)
                            <td class="num muted"><s>{{ number_format($transaction->amount, 2) }}</s></td>
                            <td class="actions"><span class="ui-badge bad">Reversed</span></td>
                            @else
                            <td class="num strong">{{ number_format($transaction->amount, 2) }}</td>
                            <td class="actions">
                                @if ($transaction->type !== 'Fee')
                                <button type="button" class="ui-btn ui-btn-sm ui-btn-quiet-danger" data-bs-toggle="modal" data-bs-target="#reverseTransaction{{ $transaction->id }}">Reverse</button>
                                @elseif ($transaction->loan_id)
                                <a class="ui-btn ui-btn-sm" href="{{ route('client.viewLoan', $transaction->loan_id) }}">Open Loan</a>
                                @endif
                            </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="empty">No {{ $type ? $totals[$type]['label'].' income' : 'income' }} found for these filters.</td>
                        </tr>
                    @endforelse

                    @if($transactions->count() > 0)
                        <tr class="totals-row">
                            <td colspan="6" class="num muted">Total {{ $type ? $totals[$type]['label'] : 'income' }}</td>
                            <td class="num">Ksh {{ number_format($totalAmount, 2) }}</td>
                            <td></td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
        <x-pager :paginator="$transactions" />
    </div>
</div>

{{-- Interest is reversed with its repayment, on the loan's page --}}
@foreach ($transactions->whereNull('reversed_at')->where('type', '!=', 'Fee') as $transaction)
    <x-reverse-modal :id="'reverseTransaction'.$transaction->id" :action="route('transactions.reverse', $transaction)"
        :subtitle="$transaction->type_label.' of Ksh '.number_format($transaction->amount, 2).', '.$transaction->client->name.' '.$transaction->client->lname">
        It will no longer count as income.
        @switch ($transaction->type)
            @case ('LAF Payment') The amount is also taken off the client's LAF balance. @break
            @case ('Insurance') The loan will need its insurance paid again. @break
            @case ('Application Fee') The loan will need its fee paid again. @break
        @endswitch
    </x-reverse-modal>
@endforeach
@endsection
