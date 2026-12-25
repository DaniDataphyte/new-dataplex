@extends('auth.shell')
@section('title', 'Sign in to Dataplex')
@section('intro', 'Continue with your Dataplex account.')
@section('form')
<form method="post" action="{{ route('login') }}">
    @csrf
    <label>Email address<input type="email" autocomplete="username" name="email" value="{{ old('email') }}" required></label>
    <div class="password-label"><label for="password">Password</label><a href="{{ route('password.request') }}">Forgot password?</a></div>
    <input id="password" type="password" autocomplete="current-password" name="password" required>
    <button>Sign in</button>
</form>
@endsection
@section('links')
New to Dataplex? <a href="{{ route('register') }}">Create an account</a>
@endsection
