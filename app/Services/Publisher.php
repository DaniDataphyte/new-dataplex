<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Publisher
{
    private function refuse(string $message): never
    {
        throw ValidationException::withMessages(['studio' => $message]);
    }

    public function dataset(int $id): object
    {
        return DB::table('datasets')->find($id) ?? abort(404);
    }

    private function lock(int $id): void
    {
        DB::table('datasets')->where('id', $id)->lockForUpdate()->first() ?? abort(404);
    }

    public function upload(int $id, UploadedFile $file): int
    {
        $stream = fopen($file->getRealPath(), 'rb');
        try {
            $headers = fgetcsv($stream, 0, ',', '"', '');
            if (! $headers) {
                $this->refuse('The CSV is empty.');
            }
            $headers = array_map(fn ($h) => trim((string) $h), $headers);
            $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', $headers[0]);
            if (count($headers) < 3 || count($headers) > 64 || in_array('', $headers, true) || count(array_unique($headers)) !== count($headers)) {
                $this->refuse('Provide 3–64 distinct, named columns.');
            }
            $rows = [];
            while (($row = fgetcsv($stream, 0, ',', '"', '')) !== false) {
                if ($row === [null]) {
                    continue;
                }
                if (count($row) !== count($headers)) {
                    $this->refuse('Column count differs at data row '.(count($rows) + 1).'.');
                }
                $rows[] = $row;
                if (count($rows) > 10000) {
                    $this->refuse('Each batch supports up to 10,000 rows.');
                }
            }
        } finally {
            fclose($stream);
        }
        if (! $rows || ! mb_check_encoding([$headers, $rows], 'UTF-8')) {
            $this->refuse('Provide at least one data row in a UTF-8 CSV.');
        }
        $digest = hash_file('sha256', $file->getRealPath());

        return DB::transaction(function () use ($id, $digest, $file, $headers, $rows) {
            $this->lock($id);
            $existing = DB::table('batches')->where(['dataset_id' => $id, 'digest' => $digest])->value('id');
            if ($existing) {
                return $existing;
            }
            $path = $file->storeAs("sources/$id", $digest.'.csv', 'local');
            if (! $path) {
                throw new \RuntimeException('Could not archive CSV.');
            }

            return DB::table('batches')->insertGetId(['dataset_id' => $id, 'filename' => Str::limit(basename($file->getClientOriginalName()), 180, ''), 'digest' => $digest, 'path' => $path, 'headers' => json_encode($headers, JSON_THROW_ON_ERROR), 'records' => json_encode($rows, JSON_THROW_ON_ERROR), 'created_at' => now(), 'updated_at' => now()]);
        });
    }

    private function points(object $batch, array $mapping): array
    {
        $headers = json_decode($batch->headers, true);
        $positions = [];
        foreach (['series', 'period', 'value'] as $field) {
            $positions[$field] = array_search($mapping[$field] ?? null, $headers, true);
            if ($positions[$field] === false) {
                $this->refuse("Select a valid $field column.");
            }
        }
        if (count(array_unique($positions)) !== 3) {
            $this->refuse('Select three different columns.');
        }
        $result = [];
        foreach (json_decode($batch->records, true) as $i => $row) {
            $series = trim($row[$positions['series']]);
            $period = trim($row[$positions['period']]);
            $value = trim($row[$positions['value']]);
            if ($series === '' || $period === '' || ! is_numeric($value) || ! is_finite((float) $value)) {
                $this->refuse('Check data row '.($i + 1)." in {$batch->filename}. Series and period are required, and value must be numeric.");
            }
            $result[] = ['series' => $series, 'period' => $period, 'value' => (float) $value];
        }

        return $result;
    }

    public function release(int $id, int $batchId, array $mapping): int
    {
        return DB::transaction(function () use ($id, $batchId, $mapping) {
            $this->lock($id);
            $batch = DB::table('batches')->where(['dataset_id' => $id, 'id' => $batchId])->first() ?? abort(404);
            if ($batch->mapping) {
                $this->refuse('This batch has already been published.');
            }
            $previous = DB::table('releases')->where('dataset_id', $id)->orderByDesc('number')->first();
            $rows = $previous ? json_decode($previous->points, true) : [];
            $seen = [];
            foreach ($rows as $row) {
                $seen[serialize([$row['series'], $row['period']])] = true;
            }
            foreach ($this->points($batch, $mapping) as $row) {
                $key = serialize([$row['series'], $row['period']]);
                if (isset($seen[$key])) {
                    $this->refuse("Overlapping observation: {$row['series']} / {$row['period']}. Upload a corrected batch.");
                }
                $seen[$key] = true;
                $rows[] = $row;
            }
            $ids = $previous ? json_decode($previous->batch_ids, true) : [];
            $ids[] = $batchId;
            DB::table('batches')->where('id', $batchId)->update(['mapping' => json_encode($mapping), 'updated_at' => now()]);

            return DB::table('releases')->insertGetId(['dataset_id' => $id, 'number' => ($previous->number ?? 0) + 1, 'points' => json_encode($rows, JSON_THROW_ON_ERROR), 'batch_ids' => json_encode($ids), 'created_at' => now(), 'updated_at' => now()]);
        });
    }

    public function chart(int $id, array $form): object
    {
        return DB::transaction(function () use ($id, $form) {
            $this->lock($id);
            if ($this->dataset($id)->access !== 'public') {
                $this->refuse('This dataset is internal. Public chart publishing requires public display rights.');
            }
            $release = DB::table('releases')->where(['id' => $form['release_id'], 'dataset_id' => $id])->first() ?? abort(404);
            if (! empty($form['chart_id'])) {
                $chart = DB::table('charts')->where(['dataset_id' => $id, 'id' => $form['chart_id']])->first() ?? abort(404);
            } else {
                $chartId = DB::table('charts')->insertGetId(['dataset_id' => $id, 'slug' => (string) Str::uuid(), 'created_at' => now(), 'updated_at' => now()]);
                $chart = DB::table('charts')->find($chartId);
            }
            $next = 1 + (int) DB::table('editions')->where('chart_id', $chart->id)->max('number');
            DB::table('editions')->insert(['chart_id' => $chart->id, 'release_id' => $release->id, 'number' => $next, 'title' => $form['title'], 'colour' => $form['colour'], 'template' => 'line', 'renderer' => 'line-v5', 'brand_version' => 3, 'created_at' => now(), 'updated_at' => now()]);

            return $chart;
        });
    }
}
