<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>@yield('title','Studio') · Dataplex</title><link rel="icon" type="image/svg+xml" href="{{asset('brand/v3/icon.svg')}}"><link rel="stylesheet" href="{{asset('fonts/nunito/5.3.1/nunito.css')}}">@vite(['resources/css/app.css','resources/ts/studio.ts'])</head><body>
@php($accountPage = request()->routeIs('login', 'register', 'password.*'))
@php($darkAccount = request()->routeIs('login'))
<body @class(['account-motion' => $darkAccount])>
@if($darkAccount)<div class="account-field" aria-hidden="true"></div>@endif
<header><div class="bar">
    <a class="brand" href="{{ route('library') }}"><img src="{{asset($darkAccount ? 'brand/v3/masthead-dark.svg' : 'brand/v3/masthead.svg')}}" alt="Dataplex home" width="{{ $darkAccount ? 145 : 125 }}"></a>
    @if($accountPage)
        <a class="studio-link" href="{{ route('library') }}">Browse library →</a>
    @else
        <span class="divider"></span><span>{{ request()->is('studio*') ? 'Dataphyte Studio' : 'Data library' }}</span>
        @guest
            <a class="studio-link" href="{{ route('login', ['from' => request()->getRequestUri()]) }}">Sign in</a>
        @endguest
        @can('studio')
            @if(request()->routeIs('library'))<a class="studio-link" href="/studio">Staff studio ↗</a>@endif
        @endcan
        @auth
            <form class="logout" method="post" action="{{ route('logout') }}">@csrf<button class="quiet">Sign out</button></form>
        @endauth
    @endif
</div></header>
<main>@unless($darkAccount)@if(session('status'))<p role="status" class="notice">{{session('status')}}</p>@endif
@if($errors->any())<aside class="error" role="alert">@foreach($errors->all() as $error)<p>{{$error}}</p>@endforeach</aside>@endif @endunless
@yield('body')</main></body></html>
