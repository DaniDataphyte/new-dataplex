@extends('layout')
@section('body')
@if(request()->routeIs('login'))
<aside class="account-art" aria-label="Discovery and verification">
    <h2>Look beyond the numbers to find what’s worth investigating.</h2>
    <svg viewBox="2 8 102 82" aria-hidden="true">
        <g fill="none" stroke-width="11" stroke-linejoin="round">
            <path class="trace" style="--delay:.3s" pathLength="1" stroke-dasharray="1 1" stroke="white" d="M10 19h22q10 0 17 10l15 22q6 9 17 9h8"/>
            <path class="trace" style="--delay:.58s" pathLength="1" stroke-dasharray="1 1" stroke="#96c8f6" d="M10 48h15q9 0 14-6"/>
            <path class="trace" style="--delay:.82s" pathLength="1" stroke-dasharray="1 1" stroke="#5290c9" d="M10 78h15q10 0 17-9l7-9"/>
        </g>
        <circle class="finding" cx="89" cy="60" r="8" fill="white"/>
    </svg>
    <div class="account-art-footer"><p>We bring evidence from multiple sources together to verify a finding.</p></div>
</aside>
@endif
<section class="account-form" aria-labelledby="account-heading">
    <h1 id="account-heading">@yield('title')</h1>
    <p class="account-intro">@yield('intro')</p>
    @if(request()->routeIs('login'))
        @if(session('status'))<p role="status" class="notice">{{session('status')}}</p>@endif
        @if($errors->any())<aside class="error" role="alert">@foreach($errors->all() as $error)<p>{{$error}}</p>@endforeach</aside>@endif
    @endif
    @yield('form')
    <div class="account-links">@yield('links')</div>
</section>
@endsection
