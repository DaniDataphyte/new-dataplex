@extends('layout')
@section('title', 'Access restricted')
@section('body')
<section class="account-form"><h1>Access restricted</h1><p>Your account does not have permission to open this page.</p><a href="{{ route('library') }}">Browse the data library</a></section>
@endsection
