@extends('users.users.layout')

@section('content')
<div class="page-wrapper">
    <div class="premium-card">
        <h1 class="ui-sr">Pending Approvals</h1>
        <form method="GET" action="{{ route('loans.pending') }}" class="ui-filters">
            <div class="grow">
                <label class="ui-sr" for="search">Search</label>
                <input type="search" id="search" name="search" class="ui-input" placeholder="Client, phone or loan ID" value="{{ request('search') }}">
            </div>
            <button type="submit" class="ui-btn">Search</button>
        </form>

        <div class="table-container">
            <table class="modern-table">
                <thead>
                    <tr>
                        <th>Loan ID</th>
                        <th>Client</th>
                        <th>Phone</th>
                        <th class="num">Amount (Ksh)</th>
                        <th>Date applied</th>
                        <th class="actions">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($loans as $loan)
                    <tr>
                        <td><a href="{{ route('client.viewLoan', $loan->id) }}" class="ui-link">{{ $loan->loan_no }}</a></td>
                        <td class="strong">{{ $loan->client->name }} {{ $loan->client->lname }}</td>
                        <td>{{ $loan->client->phone }}</td>
                        <td class="num strong">{{ number_format($loan->amount, 2) }}</td>
                        <td>{{ $loan->created_at->format('M d, Y') }}</td>
                        <td class="actions">
                            <div class="row-actions">
                                <a href="{{ route('client.viewLoan', $loan->id) }}" class="ui-btn ui-btn-sm">Review</a>
                                <x-loan-decision :loan="$loan" decision="reject" class="ui-btn-sm" />
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="empty"><i class="fas fa-check-circle"></i> No pending loans found.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-pager :paginator="$loans" />
    </div>
</div>
@endsection
