@extends('layout')
@section('title','Data library')
@section('body')
<section class="library-head">
<p class="kicker">Dataphyte publications</p>
<h1>Data library</h1>
<p class="intro">Explore published charts and the figures behind them.</p>
@include('search', ['label'=>'Search by chart, dataset or geography'])
</section>
<div class="collection-title"><h2>{{$search ? 'Search results' : 'Published visualisations'}}</h2><span>{{$charts->total()}} {{Str::plural('chart',$charts->total())}}</span></div>
@include('chart-cards', ['editing'=>false])
@endsection
