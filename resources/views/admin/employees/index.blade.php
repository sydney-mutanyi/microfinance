@extends('users.users.layout')

@section('content')
<div class="page-wrapper">
    <div class="premium-card">
        <div class="ui-filters">
            <h1 class="ui-sr">Employees</h1>
            <a href="{{ route('employees.create') }}" class="ui-btn ui-btn-primary end">
                <i class="fas fa-plus"></i> Add Employee
            </a>
        </div>

        <div class="table-container">
            <table class="modern-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Contact</th>
                        <th>Role / Title</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($employees as $employee)
                    <tr>
                        <td>
                            <div class="strong">{{ $employee->name }}</div>
                            @if ($employee->national_id)<div class="muted small-text">ID: {{ $employee->national_id }}</div>@endif
                        </td>
                        <td>
                            <div>{{ $employee->email }}</div>
                            @if ($employee->phone)<div class="muted small-text">{{ $employee->phone }}</div>@endif
                        </td>
                        <td>
                            <span class="ui-badge">{{ ucfirst($employee->role) }}</span>
                            @if($employee->job_title)
                                <div class="muted small-text">{{ $employee->job_title }}</div>
                            @endif
                        </td>
                        <td>
                            <x-status :value="$employee->status ?? 'active'" />
                        </td>
                        <td>
                            <div class="row-actions">
                                <a href="{{ route('employees.edit', $employee->id) }}" class="ui-btn ui-btn-sm">Edit</a>
                                <form action="{{ route('employees.toggleStatus', $employee->id) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="ui-btn ui-btn-sm">{{ $employee->status === 'active' ? 'Deactivate' : 'Activate' }}</button>
                                </form>
                                <form action="{{ route('employees.destroy', $employee->id) }}" method="POST" data-danger
                                    data-confirm="{{ $employee->name }} will be deleted and can no longer sign in." data-confirm-title="Delete this employee?" data-confirm-button="Delete employee">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="ui-btn ui-btn-sm ui-btn-quiet-danger">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="empty">
                            <i class="fas fa-users-slash"></i>
                            No employees found.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
