@extends('layout')
@section('title','Review batch')
@section('body')
<a class="back" href="/studio/datasets/{{$dataset->id}}">← {{$dataset->name}}</a>
<div class="heading"><div><p class="kicker">Batch review</p><h1>{{$batch->filename}}</h1><p class="intro">{{$rows->total()}} rows · {{$dataset->unit}}</p></div><span class="tag">{{$batch->mapping?'Published':'Draft'}}</span></div>
<section class="panel"><h2>Source preview</h2><p>Showing rows {{$rows->firstItem()}}–{{$rows->lastItem()}} of {{$rows->total()}} rows.</p><div class="scroll"><table><thead><tr>@foreach($headers as $h)<th>{{$h}}</th>@endforeach</tr></thead><tbody>@foreach($rows as $row)<tr>@foreach($row as $v)<td>{{$v}}</td>@endforeach</tr>@endforeach</tbody></table></div><nav aria-label="Source rows">@if($rows->previousPageUrl())<a href="{{$rows->previousPageUrl()}}">Previous rows</a> @endif @if($rows->nextPageUrl())<a href="{{$rows->nextPageUrl()}}">Next rows</a>@endif</nav></section>
<section class="panel"><h2>Column mapping</h2>
@if($batch->mapping)@foreach(json_decode($batch->mapping,true) as $key=>$column)<p><strong>{{ucfirst($key)}}</strong> · {{$column}}</p>@endforeach
@else<form method="post" action="/studio/datasets/{{$dataset->id}}/batches/{{$batch->id}}/publish">@csrf<div class="fields">
@foreach(['series'=>'Series or location','period'=>'Period','value'=>'Numeric value'] as $field=>$label)<label>{{$label}}<select name="{{$field}}" required>@foreach($headers as $i=>$h)<option @selected(old($field,$headers[array_search($field,['series','period','value'])] ?? '')===$h)>{{$h}}</option>@endforeach</select></label>@endforeach</div>
<p>This batch will be added to the previous release. Each series and period must have one value.</p><button>Publish dataset release</button></form>@endif</section>
@endsection
