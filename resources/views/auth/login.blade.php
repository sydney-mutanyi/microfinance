@extends('layouts.auth')
@section('title', 'Sign In')

@section('content')
@if ($errors->any() && !$errors->hasAny(['email', 'password']))<div class="auth-error" role="alert">{{ $errors->first() }}</div>@endif
<form method="POST" action="{{ route('login') }}">
    @csrf
    <x-field name="email" label="Email or phone number" required autocomplete="username" autofocus />
    <x-field name="password" label="Password" type="password" required autocomplete="current-password" />
    <div class="auth-row">
        <label><input type="checkbox" name="remember" @checked(old('remember'))> Remember me</label>
        @if (Route::has('password.request'))<a class="ui-link" href="{{ route('password.request') }}">Forgot password?</a>@endif
    </div>
    <button type="submit" class="ui-btn ui-btn-primary">Sign In</button>
</form>
@endsection
