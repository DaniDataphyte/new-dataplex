@extends('auth.shell')
@section('title', 'Forgot your password?')
@section('intro', 'Enter the email address you use for Dataplex.')
@section('form')
<form method="post" action="{{ route('password.email') }}">
    @csrf
    <label>Email address<input type="email" name="email" autocomplete="email" value="{{ old('email') }}" required></label>
    <button>Send reset link</button>
</form>
@endsection
@section('links')
<a href="{{ route('login') }}">Back to sign in</a>
@endsection
