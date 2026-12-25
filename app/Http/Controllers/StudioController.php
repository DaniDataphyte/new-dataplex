<?php

namespace App\Http\Controllers;

use App\Services\Publisher;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class StudioController extends Controller
{
    public function __construct(private Publisher $publisher) {}

    private function publishedCharts(string $search)
    {
        return DB::table('charts as c')
            ->join('datasets as d', 'd.id', '=', 'c.dataset_id')
            ->join('editions as e', 'e.chart_id', '=', 'c.id')
            ->join('releases as r', 'r.id', '=', 'e.release_id')
            ->where('d.access', 'public')
            ->whereRaw('e.number = (select max(current_e.number) from editions current_e where current_e.chart_id = c.id)')
            ->when($search !== '', fn ($query) => $query->where(fn ($match) => $match
                ->whereLike('e.title', "%{$search}%")->orWhereLike('d.name', "%{$search}%")->orWhereLike('d.coverage', "%{$search}%")))
            ->orderByDesc('e.id')
            ->select('c.slug', 'c.id as chart_id', 'c.dataset_id', 'e.number', 'e.title', 'e.colour', 'd.name', 'd.unit', 'd.source', 'r.points')
            ->paginate(6, ['*'], 'charts_page')->withQueryString();
    }

    public function library(Request $request)
    {
        $search = trim($request->string('q')->toString());

        return view('library', ['charts' => $this->publishedCharts($search), 'search' => $search]);
    }

    public function index(Request $request)
    {
        $search = trim($request->string('q')->toString());
        $datasets = DB::table('datasets')->when($search !== '', fn ($query) => $query->whereLike('name', "%{$search}%"))
            ->orderByDesc('id')->paginate(20)->withQueryString();

        return view('studio.index', ['datasets' => $datasets, 'charts' => $this->publishedCharts($search), 'search' => $search]);
    }

    public function create(Request $request)
    {
        $form = $request->validate(['name' => 'required|string|max:150', 'source' => 'required|string|max:1000', 'coverage' => 'required|string|max:500', 'unit' => 'required|string|max:80', 'access' => 'required|in:public,internal']);
        $id = DB::table('datasets')->insertGetId($form + ['created_at' => now(), 'updated_at' => now()]);

        return redirect("/studio/datasets/$id");
    }

    public function show(int $id)
    {
        $dataset = $this->publisher->dataset($id);
        $releases = DB::table('releases')->where('dataset_id', $id)->orderByDesc('number')->get();
        $batches = DB::table('batches')->where('dataset_id', $id)->orderByDesc('id')->get(['id', 'filename', 'mapping']);
        $charts = DB::table('charts')->join('editions', 'charts.id', '=', 'editions.chart_id')->join('releases', 'editions.release_id', '=', 'releases.id')->where('charts.dataset_id', $id)->orderByDesc('editions.id')->get(['charts.slug', 'charts.id as chart_id', 'editions.number', 'editions.title', 'editions.colour', 'releases.number as release_number']);

        return view('studio.dataset', compact('dataset', 'batches', 'releases', 'charts'));
    }

    public function upload(int $id, Request $r)
    {
        $r->validate(['csv' => 'required|file|max:2048|extensions:csv']);
        $batch = $this->publisher->upload($id, $r->file('csv'));

        return redirect("/studio/datasets/$id/batches/$batch");
    }

    public function review(int $id, int $batch)
    {
        $dataset = $this->publisher->dataset($id);
        $batch = DB::table('batches')->where(['dataset_id' => $id, 'id' => $batch])->first() ?? abort(404);
        $records = json_decode($batch->records, true);
        $page = min(LengthAwarePaginator::resolveCurrentPage(), max(1, (int) ceil(count($records) / 20)));
        $rows = new LengthAwarePaginator(array_slice($records, ($page - 1) * 20, 20), count($records), 20, $page, ['path' => request()->url()]);

        return view('studio.review', ['dataset' => $dataset, 'batch' => $batch, 'headers' => json_decode($batch->headers, true), 'rows' => $rows]);
    }

    public function release(int $id, int $batch, Request $r)
    {
        $this->publisher->release($id, $batch, $r->validate(['series' => 'required|string', 'period' => 'required|string', 'value' => 'required|string']));

        return redirect("/studio/datasets/$id")->with('status', 'Dataset release published.');
    }

    public function publish(int $id, Request $r)
    {
        $form = $r->validate(['title' => 'required|string|max:150', 'colour' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'], 'release_id' => 'required|integer', 'chart_id' => 'nullable|integer']);
        $this->publisher->chart($id, $form);

        return redirect("/studio/datasets/$id")->with('status', 'Chart version published. Copy its pinned embed below.');
    }

    public function visualisation(string $slug, ?int $version = null)
    {
        $chart = DB::table('charts')->where('slug', $slug)->first() ?? abort(404);
        $dataset = $this->publisher->dataset($chart->dataset_id);
        abort_unless($dataset->access === 'public', 404);
        $query = DB::table('editions')->where('chart_id', $chart->id);
        if ($version !== null) {
            $query->where('number', $version);
        }
        $edition = $query->orderByDesc('number')->first() ?? abort(404);
        $release = DB::table('releases')->find($edition->release_id);

        return response()->view('visualisation', compact('chart', 'dataset', 'edition', 'release'))->header('Content-Security-Policy','frame-ancestors *')->header('Cache-Control',$version === null ? 'no-cache' : 'public, max-age=3600');
    }
}
