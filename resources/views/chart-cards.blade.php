<div class="chart-cards">
@forelse($charts as $chart)
<article class="chart-card">
<div class="mini-chart" aria-hidden="true"><script type="application/json">{!! Illuminate\Support\Js::encode(['points'=>json_decode($chart->points),'colour'=>$chart->colour,'unit'=>$chart->unit]) !!}</script></div>
<div class="card-body"><small>{{$chart->name}} · Edition {{$chart->number}}</small>
<h3><a href="{{$editing ? url('/studio/datasets/'.$chart->dataset_id).'?chart='.$chart->chart_id.'#editor' : route('visualisation',$chart->slug)}}">{{$chart->title}}</a></h3>
<p>{{$chart->source}}</p>
</div></article>
@empty<p>{{$search ? 'No published charts match this search.' : 'Published charts will appear here.'}}</p>@endforelse
</div>
@if($charts->hasPages()){{$charts->links('pagination::simple-default')}}@endif
