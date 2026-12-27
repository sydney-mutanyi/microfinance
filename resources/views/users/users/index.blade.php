@extends('users.users.layout')

@section('content')
<div class="page-wrapper">
    
    {{-- Banner when arriving via 'New Loan' from dashboard --}}
    @if(request('action') === 'new_loan')
    <div class="ui-note"><strong>Select a client to create a new loan.</strong> Click <strong>New Loan</strong> next to the client's name.</div>
    @endif

    <div class="premium-card">
        <h1 class="ui-sr">Clients</h1>
        <div class="ui-filters">
            <form method="GET" action="{{ route('clients.index') }}" class="grow" role="search">
                @if(request('action'))<input type="hidden" name="action" value="{{ request('action') }}">@endif
                <input type="search" class="ui-input" id="searchInput" name="search" value="{{ $search }}" aria-label="Search clients" placeholder="Name, ID or phone, then press Enter">
            </form>
            <button type="button" class="ui-btn ui-btn-primary end" id="addBtn" data-bs-toggle="modal" data-bs-target="#addClientModal"><i class="fas fa-plus"></i> New Client</button>
        </div>

        <div class="table-container">
            <table class="modern-table">
                <thead>
                    <tr>
                        <th>Client No</th>
                        <th>Client Name</th>
                        <th>Group</th>
                        <th>Contact</th>
                        <th>Address</th>
                        <th>Registered Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($clients as $x)
                        <tr>
                            <td>
                                <a href="{{ route('client.recentHistory', $x->id) }}" class="ui-link">
                                    {{ $x->client_no }}
                                </a>
                            </td>
                            <td>
                                <div class="strong">{{ $x->name }} {{ $x->lname }}</div>
                            </td>
                            <td>
                                <span class="ui-badge">{{ $x->group->name ?? 'N/A' }}</span>
                            </td>
                            <td>{{ $x->phone }}</td>
                            <td><span class="muted">{{ $x->address }}</span></td>
                            <td>{{ $x->created_at->format('M d, Y') }}</td>
                            <td>
                                <a href="{{ route('client.loan.create', $x->id) }}" class="ui-btn ui-btn-sm">New Loan</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="empty">
                                <i class="fas fa-folder-open"></i>
                                {{ $search !== '' ? 'No clients match "'.$search.'".' : 'No registered clients found.' }}
                                @if($search !== '')<br><a href="{{ route('clients.index', request()->only('action')) }}">Clear search</a>@endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-pager :paginator="$clients" />

    </div>
</div>

<!-- Modals -->
@include('components.modals.addClient')
@endsection
