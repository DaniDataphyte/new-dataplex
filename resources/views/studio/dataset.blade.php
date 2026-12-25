@extends('layout')
@section('title',$dataset->name)
@section('body')
<a class="back" href="/studio">← Dataset library</a>
<div class="heading"><div><p class="kicker">Dataset</p><h1>{{$dataset->name}}</h1><p class="intro">{{$dataset->coverage}}</p></div><span class="tag">{{ucfirst($dataset->access)}}</span></div>
<div class="meta"><div><small>Source</small>{{$dataset->source}}</div><div><small>Unit</small>{{$dataset->unit}}</div><div><small>Published releases</small>{{$releases->count()}}</div></div>
<div class="columns"><section class="panel"><h2>Upload a batch</h2><p>Choose a UTF-8 CSV with columns for series, period and value. Review the column mapping before publishing.</p><form method="post" enctype="multipart/form-data" action="/studio/datasets/{{$dataset->id}}/batches">@csrf<label>CSV file <small>Up to 2 MB and 10,000 rows</small><input type="file" name="csv" accept=".csv" required></label><button>Upload for review</button></form></section>
<section class="panel"><h2>Batch history</h2>@forelse($batches as $b)<a class="item" href="/studio/datasets/{{$dataset->id}}/batches/{{$b->id}}"><strong>{{$b->filename}}</strong><span class="tag">{{$b->mapping?'Published':'Draft'}}</span></a>@empty<p>No batches uploaded yet.</p>@endforelse</section></div>
@if($releases->isNotEmpty())
<section class="panel"><h2>Dataset releases</h2><div class="scroll"><table><thead><tr><th>Version</th><th>Batches</th><th>Observations</th><th>Published</th></tr></thead><tbody>@foreach($releases as $r)<tr><th>V{{$r->number}}</th><td>{{count(json_decode($r->batch_ids))}}</td><td>{{count(json_decode($r->points))}}</td><td>{{$r->created_at}}</td></tr>@endforeach</tbody></table></div></section>
@if($dataset->access==='public')
<section class="panel" id="editor"><h2>Chart editor</h2><div class="editor-grid"><form method="post" action="/studio/datasets/{{$dataset->id}}/charts">@csrf
<label>Visualisation<select id="chart-choice" name="chart_id">@foreach($charts->unique('chart_id') as $c)<option @selected(request('chart') == $c->chart_id) value="{{$c->chart_id}}" data-title="{{$c->title}}" data-colour="{{$c->colour}}">New version of {{$c->title}}</option>@endforeach<option value="" data-title="{{$dataset->name}}" data-colour="#5290c9">Create a new visualisation</option></select></label>
<label>Dataset release<select name="release_id">@foreach($releases as $r)<option value="{{$r->id}}">V{{$r->number}}</option>@endforeach</select></label>
<label>Chart title<input name="title" maxlength="150" value="{{old('title',$charts->first()->title??$dataset->name)}}" required></label><label>Primary series colour<input name="colour" type="color" value="{{old('colour',$charts->first()->colour??'#5290c9')}}"></label><button>Publish chart version</button>
</form><div id="chart-editor"></div></div>
<script id="editor-data" type="application/json">{!! Illuminate\Support\Js::encode(['unit'=>$dataset->unit,'releases'=>$releases->mapWithKeys(fn($r)=>[$r->id=>json_decode($r->points)])]) !!}</script></section>
@else<p class="panel">This release is internal. Public chart publishing requires public display rights.</p>@endif
@endif
@if($charts->isNotEmpty())<section class="panel"><h2>Published visualisations</h2>
@foreach($charts->groupBy('slug') as $slug=>$versions)<article><h3>{{$versions->first()->title}}</h3><a href="{{route('visualisation',$slug)}}">Open main visualisation ↗</a>
@foreach($versions as $v)@php($url=route('visualisation',[$slug,$v->number]))
<div class="edition"><a href="{{$url}}">Chart V{{$v->number}}</a> · Dataset V{{$v->release_number}} @if($loop->first)<span class="tag">Current</span>@endif
<label>Pinned embed code<textarea readonly onclick="this.select()" rows="2">&lt;iframe src="{{$url}}" title="{{htmlspecialchars($v->title, ENT_QUOTES)}}" width="100%" height="480" loading="lazy"&gt;&lt;/iframe&gt;</textarea></label></div>
@endforeach</article>@endforeach</section>@endif
@endsection
