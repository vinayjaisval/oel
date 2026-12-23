<?php

namespace Tests\Feature;

use App\Http\Controllers\OtherMasterDataController;
use App\Models\Specialisations;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SpecializationsKitTest extends TestCase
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
        Schema::create('specialisations', function ($table) {
            $table->id();
            $table->string('name');
            $table->integer('status');
            $table->timestamps();
        });
        Specialisations::create(['name' => 'IELTS', 'status' => 1]);
    }

    public function test_invalid_names_and_statuses_are_rejected()
    {
        $controller = new OtherMasterDataController();
        foreach ([['',1], ['A',1], [str_repeat('a',61),1], ['iElTs',0], ['Valid',2]] as [$name,$status]) {
            try {
                $controller->specializations_store(Request::create('/', 'POST', compact('name','status')));
                $this->fail('Expected validation failure');
            } catch (ValidationException $error) {
                $this->assertArrayHasKey($status === 2 ? 'status' : 'name', $error->errors());
            }
        }
    }

    public function test_edit_excludes_self_and_toggle_can_be_undone()
    {
        $controller = new OtherMasterDataController();
        $controller->specializations_update(Request::create('/', 'POST', ['name'=>'ielts','status'=>1]), 1);
        foreach ([0,1] as $status) {
            $request = Request::create('/', 'POST', ['_status_only'=>1,'status'=>$status]);
            $request->headers->set('Accept','application/json');
            $this->assertSame(200, $controller->specializations_update($request, 1)->status());
            $this->assertDatabaseHas('specialisations', ['id'=>1,'name'=>'ielts','status'=>$status]);
        }
        Specialisations::create(['name'=>'PTE','status'=>1]);
        $this->expectException(ValidationException::class);
        $controller->specializations_update(Request::create('/', 'POST', ['name'=>'pte','status'=>0]), 1);
    }

    public function test_filter_includes_zero_and_retains_counts_across_pages()
    {
        for ($i=0; $i<52; $i++) {
            Specialisations::create(['name'=>'Skill '.$i,'status'=>$i%2]);
        }
        $this->app['request']->query->set('page', 2);
        $request = Request::create('/', 'GET', ['name'=>'Skill','status'=>'0','per_page'=>25]);
        $data = (new OtherMasterDataController())->specializations($request)->getData();
        $this->assertSame(52, $data['counts']->sum());
        $this->assertSame(26, $data['specilization']->total());
        $this->assertCount(1, $data['specilization']);
        $this->assertSame(0, $data['specilization']->first()->status);
        $this->assertSame('₹12,34,567.89', trim(\Illuminate\Support\Facades\Blade::render(
            '<x-oel.money :amount="1234567.89"/>'
        )));
    }
}
