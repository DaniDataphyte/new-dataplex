@extends('auth.shell')
@section('title', 'Create an account')
@section('intro', 'Create your Dataplex reader account.')
@section('form')
<form method="post" action="{{ route('register') }}">
    @csrf
    <label>Name<input name="name" autocomplete="name" maxlength="255" value="{{ old('name') }}" required></label>
    <label>Email address<input type="email" name="email" autocomplete="email" maxlength="255" value="{{ old('email') }}" required></label>
    @include('auth.new-password')
    <button>Create account</button>
</form>
@endsection
@section('links')
Already have an account? <a href="{{ route('login') }}">Sign in</a>
@endsection
