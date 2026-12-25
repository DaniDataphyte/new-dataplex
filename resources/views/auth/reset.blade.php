@extends('auth.shell')
@section('title', 'Choose a new password')
@section('intro', 'Use your account email and enter a new password.')
@section('form')
<form method="post" action="{{ route('password.update') }}">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <label>Email address<input type="email" name="email" autocomplete="username" value="{{ old('email', $email) }}" required></label>
    @include('auth.new-password')
    <button>Update password</button>
</form>
@endsection
@section('links')
<a href="{{ route('password.request') }}">Request a new link</a> · <a href="{{ route('login') }}">Sign in</a>
@endsection
