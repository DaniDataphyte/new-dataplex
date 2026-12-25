<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>{{$edition->title}} · Dataplex</title>
@if($edition->renderer === 'line-v5')
<link rel="stylesheet" href="{{asset('fonts/nunito/5.3.1/nunito.css')}}">
@endif
<style>
*{box-sizing:border-box}body{font:15px system-ui;color:#19342e;margin:0;background:white}main{max-width:900px;margin:auto;padding:clamp(14px,3vw,32px)}h1{font:600 clamp(23px,4vw,38px) Georgia;margin:.2em 0}p{color:#536a62}#plot{height:clamp(220px,54vh,390px)}footer{border-top:1px solid #dce5e1;padding:12px 0;color:#51645e;font-size:13px}small{color:#147563;font-weight:700}table{border-collapse:collapse;width:100%}td,th{text-align:left;padding:7px;border-bottom:1px solid #ddd}summary{cursor:pointer}
@if(in_array($edition->renderer, ['line-v4', 'line-v5'], true))
body,h1{color:#274472}small,summary{color:#3376b2}p,footer{color:#495d73}footer{border-color:#c3e0e5}
@endif
@if($edition->renderer === 'line-v5')
body,h1{font-family:Nunito,sans-serif}h1{font-weight:700}table{font-variant-numeric:tabular-nums}td:last-child,th:last-child{text-align:right}
@endif
</style></head><body><main>
@if(empty($edition->brand_version))<small>Dataplex</small>@endif<h1>{{$edition->title}}</h1><p>{{$dataset->coverage}} · {{$dataset->unit}}</p><div id="plot" aria-label="Line chart. Values are in the data table below."></div><footer>@if(in_array((int) ($edition->brand_version ?? 0), [1, 2, 3], true))
<img src="{{asset('brand/v'.$edition->brand_version.'/publisher.svg')}}" alt="Dataplex by Dataphyte" width="162" style="display:block;max-width:100%;margin-bottom:8px">
@endif
Source: {{$dataset->source}} · Dataset V{{$release->number}} · Chart V{{$edition->number}}</footer>
<details><summary>View data table</summary><table><thead><tr><th>Series</th><th>Period</th><th>{{$dataset->unit}}</th></tr></thead><tbody>@foreach(json_decode($release->points) as $p)<tr><td>{{$p->series}}</td><td>{{$p->period}}</td><td>{{$p->value}}</td></tr>@endforeach</tbody></table></details>
<script id="chart-data" type="application/json">{!! Illuminate\Support\Js::encode(['points'=>json_decode($release->points),'colour'=>$edition->colour,'unit'=>$dataset->unit]) !!}</script><script src="{{asset('renderers/'.$edition->renderer.'.js')}}" defer></script></main></body></html>
