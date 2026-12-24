<?php

namespace Tests\Feature;

use App\Http\Controllers\OtherMasterDataController;
use App\Models\Source;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SourceKitTest extends TestCase
{
    public function createApplication()
    {
        $app = require __DIR__.'/../../bootstrap/app.php';
        // Provide the two lookup tables read by AppServiceProvider during boot.
        $app->booting(function () {
            config(['database.default' => 'kit', 'database.connections.kit' => [
                'driver' => 'sqlite', 'database' => ':memory:',
            ]]);
            Schema::create('countries', function ($table) {
                $table->id();
            });
            Schema::create('bookings', function ($table) {
                $table->date('date');
                $table->string('status');
            });
        });
        $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        Schema::create('source', function ($table) {
            $table->id();
            $table->string('name');
            $table->integer('status');
            $table->timestamps();
        });
        Source::create(['name' => 'IELTS', 'status' => 1]);
    }

    public function test_filter_includes_zero_and_retains_counts_across_pages()
    {
        for ($i=0; $i<52; $i++) {
            Source::create(['name'=>'Skill '.$i,'status'=>$i%2]);
        }
        $this->app['request']->query->set('page', 2);
        $request = Request::create('/', 'GET', ['name'=>'Skill','status'=>'0','per_page'=>25]);
        $data = (new OtherMasterDataController())->source($request)->getData();
        $this->assertSame(52, $data['counts']->sum());
        $this->assertSame(26, $data['source']->total());
        $this->assertCount(1, $data['source']);
        $this->assertSame(0, $data['source']->first()->status);
    }

    public function test_list_respects_permissions()
    {
        $view = (new OtherMasterDataController())->source(request());
        $body = preg_replace('/^@(extends|section|endsection).*$/m', '', file_get_contents($view->getPath()));
        $render = fn () => \Illuminate\Support\Facades\Blade::render($body, $view->getData());
        $html = $render();
        $this->assertStringContainsString('IELTS', $html);
        $this->assertStringNotContainsString('edit-source/', $html);
        $this->assertStringNotContainsString('delete-source/', $html);

        \Illuminate\Support\Facades\Gate::before(fn ($user = null) => true);
        $html = $render();
        $this->assertStringContainsString('edit-source/1', $html);
        $this->assertStringContainsString('delete-source/1', $html);
        $this->assertStringContainsString('value="DELETE"', $html);
    }

    public function test_delete_requires_delete_method_and_permission()
    {
        $route = app('router')->getRoutes()->getByName('delete-source');
        $this->assertSame(['DELETE'], $route->methods());
        $this->assertContains('can:source.delete', $route->middleware());
    }

    public function test_status_toggle_preserves_name()
    {
        $request = Request::create('/', 'POST', ['_status_only'=>1, 'status'=>0, 'name'=>'Changed']);
        $request->headers->set('Accept', 'application/json');
        (new OtherMasterDataController())->source_update($request, 1);
        $this->assertDatabaseHas('source', ['id'=>1, 'name'=>'IELTS', 'status'=>0]);
    }
}
