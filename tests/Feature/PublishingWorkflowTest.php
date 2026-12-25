<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublishingWorkflowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertSame('sqlite', config('database.default'));
        $this->artisan('migrate', ['--no-interaction' => true]);
        Storage::fake('local');
    }

    private function staff(): void
    {
        $u = User::factory()->create();
        $u->is_staff = true;
        $u->save();
        $this->actingAs($u);
    }

    private function dataset(string $access = 'public'): string
    {
        $this->post('/studio/datasets', ['name' => 'Example', 'coverage' => 'Oyo', 'unit' => 'NGN', 'source' => 'Illustrative records', 'access' => $access])->assertRedirect();

        return '/studio/datasets/'.DB::table('datasets')->max('id');
    }

    private function upload(string $base, string $csv): string
    {
        $response = $this->post($base.'/batches', ['csv' => UploadedFile::fake()->createWithContent('data.csv', $csv)]);
        $response->assertRedirect();

        return parse_url($response->headers->get('Location'), PHP_URL_PATH);
    }

    public function test_staff_boundary(): void
    {
        $this->get('/studio')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/studio')->assertForbidden();
    }

    public function test_release_and_chart_history_survive_new_batches_and_retries(): void
    {
        $this->staff();
        $base = $this->dataset();
        $mapping = ['series' => 'State', 'period' => 'Year', 'value' => 'Value'];
        $slug = null;
        foreach ([1, 2] as $v) {
            $csv = "State,Year,Value\nOyo,202$v,".(100 * $v)."\n";
            $batch = $this->upload($base, $csv);
            $this->assertSame($batch, $this->upload($base, $csv));
            $this->get($batch)->assertOk();
            $this->post($batch.'/publish', $mapping)->assertSessionHasNoErrors();
            $this->post($batch.'/publish', $mapping)->assertSessionHasErrors('studio');
            $form = ['release_id' => DB::table('releases')->max('id'), 'title' => "Report $v", 'colour' => '#007755'];
            if ($v === 2) {
                $form['chart_id'] = DB::table('charts')->value('id');
            }
            $this->post($base.'/charts', $form)->assertSessionHasNoErrors();
            $slug = DB::table('charts')->value('slug');
            $this->get("/v/$slug")->assertSee("Report $v")->assertSee("brand/v3/publisher.svg");
        }
        // Model an edition published before the square Confluence identity.
        DB::table('editions')->where('number', 1)->update(['brand_version' => 2]);
        $this->get("/v/$slug/1")->assertSee('brand/v2/publisher.svg')->assertDontSee('brand/v3/');
        $this->get("/v/$slug/1")->assertOk()->assertSee('Report 1')->assertDontSee('2022');
        $this->get("/v/$slug/2")->assertSee('2021')->assertSee('2022');
        $this->get("/v/$slug/20")->assertNotFound();
        $this->get($base)->assertOk();
        $overlap = $this->upload($base, "State,Year,Value\nOyo,2021,999\n");
        $this->post($overlap.'/publish', $mapping)->assertSessionHasErrors('studio');
        $this->assertDatabaseCount('releases', 2);
        $this->assertDatabaseCount('editions', 2);
        $this->post('/logout');
        $reader = User::factory()->create();
        $this->get("/v/$slug/1")->assertOk();
        $this->get('/login')->assertOk();
        $this->post('/login', ['email' => $reader->email, 'password' => 'password'])->assertRedirect("/v/$slug/1");

    }

    public function test_internal_dataset_cannot_publish_public_chart(): void
    {
        $this->staff();
        $base = $this->dataset('internal');
        $this->post($base.'/charts', ['release_id' => 1, 'title' => 'Secret', 'colour' => '#123456'])->assertSessionHasErrors('studio');
        $this->assertDatabaseCount('charts',0);
    }
}
