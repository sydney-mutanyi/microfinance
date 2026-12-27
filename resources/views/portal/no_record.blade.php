@extends('layouts.app')

@section('content')
<div class="container" style="max-width: 640px;">
    <div class="card shadow-sm border-0">
        <div class="card-body p-5 text-center">
            <h2 class="h4 mb-3">Welcome, {{ $user->name }}</h2>
            <p>Your account is ready, but there is no client record for {{ $user->phone ?: 'your phone number' }} yet.</p>
            <p class="text-muted mb-0">Please visit or call our office to be registered as a client. Your loans and deposits will appear here once an officer has registered you with the same phone number.</p>
        </div>
    </div>
</div>
@endsection
