@extends('layouts.app')

@section('content')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
<style>.portal-wrapper { max-width: 1040px; margin: 0 auto; }</style>

<div class="portal-wrapper">
        <div class="ui-hero">
            <div>
                <h1>{{ $client->name }} {{ $client->lname }}</h1>
                <p>{{ $client->client_no }} &nbsp;·&nbsp; {{ $client->phone }}</p>
            </div>
            <div class="text-end">
                <div class="info-card-label">Available LAF Balance</div>
                <div class="info-card-value money" style="font-size: 18px;">Ksh {{ number_format($client->laf_balance, 2) }}</div>
            </div>
        </div>

                <div class="premium-card">
                    <div class="section-header"><h2 class="section-title">My Active Loans</h2></div>
                    
                    @if($client->loans->isEmpty())
                        <div class="empty-state">
                            <i class="fas fa-file-invoice-dollar"></i>
                            <h5>No Active Loans</h5>
                            <p>You currently do not have any active or pending loan applications.</p>
                        </div>
                    @else
                        <div class="table-container">
                            <table class="modern-table">
                                <thead>
                                    <tr>
                                        <th>Loan ID</th>
                                        <th class="num">Amount Applied</th>
                                        <th>Interest Rate</th>
                                        <th class="num">Remaining Balance</th>
                                        <th>Status</th>
                                        <th>Date Applied</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($client->loans as $loan)
                                    <tr>
                                        <td>{{ $loan->loan_no }}</td>
                                        <td class="num strong">Ksh {{ number_format($loan->amount, 2) }}</td>
                                        <td>{{ $loan->interest_rate }}%</td>
                                        <td class="num strong neg">Ksh {{ number_format($loan->loan_balance, 2) }}</td>
                                        <td>
                                            <x-status :value="$loan->status" />
                                        </td>
                                        <td>{{ \Carbon\Carbon::parse($loan->start_date)->format('M d, Y') }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                <div class="premium-card">
                    <div class="section-header"><h2 class="section-title">My Recent Deposits</h2></div>
                    
                    @if($client->deposits->isEmpty())
                        <div class="empty-state">
                            <i class="fas fa-money-bill-wave"></i>
                            <h5>No Recent Deposits</h5>
                            <p>Your deposit history will appear here once you make your first deposit.</p>
                        </div>
                    @else
                        <div class="table-container">
                            <table class="modern-table">
                                <thead>
                                    <tr>
                                        <th>Transaction Date</th>
                                        <th>Reference Type</th>
                                        <th>Narration</th>
                                        <th class="num">Amount (Ksh)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($client->deposits->sortByDesc('created_at')->take(10) as $deposit)
                                    <tr>
                                        <td>{{ \Carbon\Carbon::parse($deposit->created_at)->format('M d, Y') }}</td>
                                        <td><span class="ui-badge info">Deposit</span></td>
                                        <td>{{ $deposit->description ?? 'Account Deposit' }}</td>
                                        <td class="num strong pos">+ Ksh {{ number_format($deposit->amount, 2) }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
</div>
@endsection
