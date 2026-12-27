@extends('users.users.layout')
@section('content')
    <div class="page-wrapper">

        <!-- Client Profile Hero -->
        <div class="ui-hero">
            <div class="ui-hero-text">
                <h1>{{ $client->name }} {{ $client->lname ?? '' }}</h1>
                <p>Client No: {{ $client->client_no }} &nbsp;·&nbsp; {{ $client->phone }} &nbsp;·&nbsp; {{ $client->email ?? 'No email' }}</p>
            </div>
            <div class="ui-hero-actions">
                <button class="ui-btn" data-bs-toggle="modal" data-bs-target="#addLafModal">
                    <i class="fas fa-plus"></i> LAF Payment
                </button>
                <button class="ui-btn" data-bs-toggle="modal" data-bs-target="#addPenaltyModal">
                    <i class="fas fa-plus"></i> Penalty
                </button>
                <a href="{{ route('client.loan.create', $client->id) }}" class="ui-btn">
                    <i class="fas fa-file-invoice-dollar"></i> Apply Loan
                </a>
                @if (Auth::user()->role === 'admin')
                    <form method="POST" action="{{ route('clients.resetPassword', $client) }}" data-confirm="Give this client a new portal password? The old one will stop working." data-confirm-title="Reset Portal Password" data-confirm-button="Reset Password">
                        @csrf
                        <button type="submit" class="ui-btn"><i class="fas fa-key"></i> Reset Portal Password</button>
                    </form>
                @endif
            </div>
        </div>

        <!-- Info Cards -->
        <div class="info-cards">
            <div class="info-card">
                <div class="info-card-label">ID Number</div>
                <div class="info-card-value">{{ $client->id_no ?? 'N/A' }}</div>
            </div>
            <div class="info-card">
                <div class="info-card-label">KRA Pin</div>
                <div class="info-card-value">{{ $client->pin_no ?? 'N/A' }}</div>
            </div>
            <div class="info-card">
                <div class="info-card-label">Date of Birth</div>
                <div class="info-card-value">{{ $client->dob ?? 'N/A' }}</div>
            </div>
            <div class="info-card">
                <div class="info-card-label">County</div>
                <div class="info-card-value">{{ $client->county ?? 'N/A' }}</div>
            </div>
            <div class="info-card">
                <div class="info-card-label">Location</div>
                <div class="info-card-value">{{ $client->village ?? '' }}{{ $client->town ? ', '.$client->town : '' }}</div>
            </div>
            <div class="info-card">
                <div class="info-card-label">LAF Balance</div>
                <div class="info-card-value money">Ksh {{ number_format($client->laf_balance ?? 0, 2) }}</div>
            </div>
        </div>

        <!-- Recent Loan Applications -->
        <div class="premium-card">
            <div class="section-header">
                <h2 class="section-title">
                    Recent Loan Applications
                </h2>
                <a href="{{ route('client.showLoans', $client->id) }}" class="ui-btn ui-btn-sm">
                    <i class="fas fa-list"></i> All Loans
                </a>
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
                        @forelse($clientLoans as $x)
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
                                    @if($x->status === 'pending' && auth()->user()->role === 'admin')
                                    <x-loan-decision :loan="$x" decision="approve" class="ui-btn-sm" />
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

        <x-client-rules :client="$client" />

        <!-- Recent Loan Payments -->
        <div class="premium-card">
            <div class="section-header">
                <h2 class="section-title">
                    Recent Loan Payments
                </h2>
            </div>

            <div class="table-container">
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th>Transaction Date</th>
                            <th>Loan No</th>
                            <th class="num">Amount Paid</th>
                            <th class="num">Remaining Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($loan_payments as $x)
                            <tr>
                                <td>{{ $x->payment_date ? \Carbon\Carbon::parse($x->payment_date)->format('M d, Y') : $x->payment_date }}</td>
                                <td>
                                    <span class="ui-link" style="cursor:default;">{{ $x->loan->loan_no }}</span>
                                </td>
                                @if($x->reversed_at)
                                <td class="num muted"><s>Ksh {{ number_format($x->amount_paid, 2) }}</s></td>
                                <td class="num"><span class="ui-badge bad">Reversed</span></td>
                                @else
                                <td class="num strong pos">Ksh {{ number_format($x->amount_paid, 2) }}</td>
                                <td class="num strong">Ksh {{ number_format($x->remaining_balance, 2) }}</td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="empty">
                                    <i class="fas fa-inbox"></i>
                                    No payment records found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <x-modal id="addLafModal" title="LAF Payment" :subtitle="$client->name.' '.$client->lname" :action="route('payLaf', $client->id)" submit="Record Payment">
        <x-field name="amount_paid" label="Amount paid (Ksh)" type="number" min="0" placeholder="e.g. 5000" :hint="'Current LAF balance: Ksh '.number_format($client->laf_balance ?? 0, 2)" required />
        <x-field name="payment_date" label="Payment date" type="date" required />
    </x-modal>

    <x-modal id="addPenaltyModal" title="Record Penalty Payment" :subtitle="$client->name.' '.$client->lname" :action="route('penalties.store', $client)" submit="Record Penalty">
        <x-field name="penalty_amount" label="Amount paid (Ksh)" type="number" step="0.01" min="0.01" hint="Record it only once the money is received" required />
        <x-field name="penalty_date" label="Payment date" type="date" :value="now('Africa/Nairobi')->toDateString()" required />
        <x-field name="penalty_loan_id" label="Loan" type="select" hint="The loan's balance does not change" wide>
            <option value="">Not for a particular loan</option>
            @foreach ($penaltyLoans as $loan)
                <option value="{{ $loan->id }}" @selected(old('penalty_loan_id') == $loan->id)>{{ $loan->loan_no }}, Ksh {{ number_format($loan->amount, 2) }}</option>
            @endforeach
        </x-field>
        <x-field name="penalty_reason" label="Reason" placeholder="e.g. Late payment" maxlength="255" wide required />
    </x-modal>
@endsection
