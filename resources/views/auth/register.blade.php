@extends('layouts.auth')
@section('title', 'Create Account')

@section('content')
<form method="POST" action="{{ route('register') }}">
    @csrf
    <x-field name="name" label="Full name" required autocomplete="name" autofocus />
    <x-field name="phone" label="Phone number" placeholder="e.g. 0712345678" required autocomplete="tel" />
    <x-field name="password" label="Password" type="password" required autocomplete="new-password" />
    <x-field name="password_confirmation" label="Confirm password" type="password" required autocomplete="new-password" />
    <button type="submit" class="ui-btn ui-btn-primary">Create Account</button>
</form>
<p class="auth-foot">Already have an account? <a class="ui-link" href="{{ route('login') }}">Sign in</a></p>
@endsection
