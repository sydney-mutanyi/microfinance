@extends('users.users.layout')

@section('content')
    <div class="page-wrapper">

        <!-- Client Hero -->
        <div class="ui-hero">
            <div class="ui-hero-text">
                <h1>{{ $client->name }}'s Loan Portfolio</h1>
                <p>{{ $client->email ?? 'No email' }} &nbsp;·&nbsp; {{ $client->phone ?? 'N/A' }}</p>
            </div>
            <div class="ui-hero-actions">
                <a href="{{ route('client.recentHistory', $client->id) }}" class="ui-btn">
                    <i class="fas fa-arrow-left"></i> Deposits
                </a>
                <a href="{{ route('client.loan.create', $client->id) }}" class="ui-btn">
                    <i class="fas fa-plus"></i> New Application
                </a>
            </div>
        </div>

        <!-- Loans Table -->
        <div class="premium-card">
            <div class="section-header">
                <h2 class="section-title">
                    All Loan Applications
                </h2>
            </div>

            <div class="table-container">
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th>Loan No</th>
                            <th>Start Date</th>
                            <th class="num">Principal</th>
                            <th>Period</th>
                            <th>Interest</th>
                            <th class="num">Balance</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($client->loans as $x)
                            <tr>
                                <td>
                                    <a href="{{ route('client.viewLoan', $x->id) }}" class="ui-link">
                                        {{ $x->loan_no }}
                                    </a>
                                </td>
                                <td>{{ $x->start_date ? \Carbon\Carbon::parse($x->start_date)->format('M d, Y') : 'N/A' }}</td>
                                <td class="num strong">Ksh {{ number_format($x->amount, 0) }}</td>
                                <td>{{ $x->term }}</td>
                                <td>{{ $x->interest_rate }}%</td>
                                <td class="num strong pos">Ksh {{ number_format($x->loan_balance, 0) }}</td>
                                <td>
                                    <x-status :value="$x->status" />
                                </td>
                                <td>
                                    @if($x->status === 'pending')
                                        @if(auth()->user()->role === 'admin')
                                            <x-loan-decision :loan="$x" decision="approve" class="ui-btn-sm" />
                                        @else
                                            <span class="muted">Awaiting admin</span>
                                        @endif
                                    @elseif($x->status === 'draft')
                                        <x-continue-application :loan="$x" label="Continue" class="ui-btn-sm" />
                                    @else
                                        <span class="muted">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="empty">
                                    <i class="fas fa-folder-open"></i>
                                    No loan applications found for this client.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
