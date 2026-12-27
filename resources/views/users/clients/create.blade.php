@extends('users.users.layout')

@section('content')
<div class="page-wrapper">
    <div class="premium-card narrow">
        <div class="page-header">
            <div>
                <h1 class="ui-sr">Register New Client</h1>
                <p class="page-subtitle">Fields marked * are required.</p>
            </div>
        </div>

        <form id="addClientForm" method="post" action="{{ route('clients.store') }}">
            @csrf
            <div class="ui-form-grid">
                <x-field name="name" label="First name" placeholder="e.g. John" required />
                <x-field name="lname" label="Last name" placeholder="e.g. Doe" required />
                <x-field name="phone" label="Phone number" type="tel" placeholder="e.g. 0712345678" required />
                <x-field name="email" label="Email" type="email" placeholder="e.g. john@example.com" />
                <x-field name="address" label="Physical address" placeholder="e.g. Nairobi, Kenya" required />
                <x-field name="group_id" label="Group or organization" type="select" required>
                    <option value="" selected disabled>Choose a group</option>
                    @foreach ($groups as $x)
                        <option value="{{ $x->id }}" @selected(old('group_id') == $x->id)>{{ $x->name }}</option>
                    @endforeach
                </x-field>
            </div>
            <div class="ui-form-actions">
                <button type="submit" class="ui-btn ui-btn-primary">Register Client</button>
                <a href="{{ route('clients.index') }}" class="ui-btn">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
