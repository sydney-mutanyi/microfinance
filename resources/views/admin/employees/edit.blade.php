@extends('users.users.layout')

@section('content')

<div class="page-wrapper">
    <div class="premium-card narrow">
        <div class="page-header">
            <h1 class="page-title">Edit Employee: {{ $employee->name }}</h1>
            <a href="{{ route('employees.index') }}" class="ui-btn ui-btn-sm"><i class="fas fa-arrow-left"></i> Back to List</a>
        </div>

        <form action="{{ route('employees.update', $employee->id) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="ui-form-section">Personal Information</div>
            <div class="form-grid">
                <div class="form-group">
                    <label>Full Name *</label>
                    <input type="text" name="name" class="form-control" value="{{ old('name', $employee->name) }}" required>
                    @error('name') <span class="ui-error">{{ $message }}</span> @enderror
                </div>
                <div class="form-group">
                    <label>National ID / Passport *</label>
                    <input type="text" name="national_id" class="form-control" value="{{ old('national_id', $employee->national_id) }}" required>
                    @error('national_id') <span class="ui-error">{{ $message }}</span> @enderror
                </div>
                <div class="form-group">
                    <label>Email Address *</label>
                    <input type="email" name="email" class="form-control" value="{{ old('email', $employee->email) }}" required>
                    @error('email') <span class="ui-error">{{ $message }}</span> @enderror
                </div>
                <div class="form-group">
                    <label>Phone Number *</label>
                    <input type="text" name="phone" class="form-control" value="{{ old('phone', $employee->phone) }}" required>
                    @error('phone') <span class="ui-error">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="ui-form-section">Employment Details</div>
            <div class="form-grid">
                <div class="form-group">
                    <label>Department</label>
                    <input type="text" name="department" class="form-control" value="{{ old('department', $employee->department) }}">
                    @error('department') <span class="ui-error">{{ $message }}</span> @enderror
                </div>
                <div class="form-group">
                    <label>Job Title</label>
                    <input type="text" name="job_title" class="form-control" value="{{ old('job_title', $employee->job_title) }}">
                    @error('job_title') <span class="ui-error">{{ $message }}</span> @enderror
                </div>
                <div class="form-group">
                    <label>System Role *</label>
                    <select name="role" class="form-control" required>
                        <option value="officer" {{ old('role', $employee->role) === 'officer' ? 'selected' : '' }}>Officer</option>
                        <option value="admin" {{ old('role', $employee->role) === 'admin' ? 'selected' : '' }}>Admin</option>
                    </select>
                    @error('role') <span class="ui-error">{{ $message }}</span> @enderror
                </div>
                <div class="form-group">
                    <label>Status *</label>
                    <select name="status" class="form-control" required>
                        <option value="active" {{ old('status', $employee->status) === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="inactive" {{ old('status', $employee->status) === 'inactive' ? 'selected' : '' }}>Inactive</option>
                    </select>
                    @error('status') <span class="ui-error">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="ui-form-section">Account Credentials</div>
            <div class="form-grid">
                <div class="form-group" style="grid-column: span 2;">
                    <label>Username *</label>
                    <input type="text" name="username" class="form-control" value="{{ old('username', $employee->username) }}" required>
                    @error('username') <span class="ui-error">{{ $message }}</span> @enderror
                </div>
                <div class="form-group">
                    <label>New Password (Optional)</label>
                    <input type="password" name="password" class="form-control">
                    <div class="hint-text">Leave blank if you don't want to change the password.</div>
                    @error('password') <span class="ui-error">{{ $message }}</span> @enderror
                </div>
                <div class="form-group">
                    <label>Confirm New Password</label>
                    <input type="password" name="password_confirmation" class="form-control">
                </div>
            </div>

            <div class="ui-form-actions"><button type="submit" class="ui-btn ui-btn-primary">Save Changes</button></div>
        </form>
    </div>
</div>
@endsection
