@extends('layout')
@section('title','Publishing studio')
@section('body')
<div class="workspace">
    <div class="workspace-top">
        <h1>Publishing studio</h1>
        <a class="button create-action" href="{{route('studio.datasets.create')}}"><span aria-hidden="true">＋</span> Create dataset</a>
    </div>
    @include('search', ['label'=>'Search datasets and visualisations'])
    <div class="workspace-collections">
        <section aria-labelledby="visualisations-title">
            <div class="workspace-section"><h2 id="visualisations-title">Published visualisations</h2><span>{{$charts->total()}}</span></div>
            @include('chart-cards', ['editing'=>true])
        </section>
        <section aria-labelledby="datasets-title">
            <div class="workspace-section"><h2 id="datasets-title">Datasets</h2><span>{{$datasets->total()}}</span></div>
            <div class="dataset-list">
                @forelse($datasets as $dataset)
                    <a class="dataset-entry" href="/studio/datasets/{{$dataset->id}}">
                        <span class="table-icon" aria-hidden="true">▦</span>
                        <span><strong>{{$dataset->name}}</strong><small>{{$dataset->coverage}}</small><em>{{ucfirst($dataset->access)}}</em></span>
                        <span aria-hidden="true">›</span>
                    </a>
                @empty
                    <p>{{$search ? 'No datasets match this search.' : 'Create your first dataset to begin.'}}</p>
                @endforelse
                @if($datasets->hasPages()){{$datasets->links('pagination::simple-default')}}@endif
            </div>
        </section>
    </div>
</div>
@endsection
