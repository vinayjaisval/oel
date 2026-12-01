<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StudentPortalHardeningTest extends TestCase
{
    public function createApplication()
    {
        $app = require __DIR__.'/../../bootstrap/app.php';
        $app->booting(function ($app) {
            $app['config']->set('app.url', 'http://localhost');
            $app['config']->set('session.driver', 'array');
            $app['config']->set('cache.default', 'array');
            $app['config']->set('database.default', 'sqlite');
            $app['config']->set('database.connections.sqlite', [
                'driver' => 'sqlite',
                'database' => ':memory:',
            ]);
            $db = $app['db']->connection();
            $db->statement('CREATE TABLE countries (id INTEGER PRIMARY KEY)');
            $db->statement('CREATE TABLE bookings (id INTEGER PRIMARY KEY, date TEXT, status TEXT)');
        });
        $app->make(Kernel::class)->bootstrap();
        $app->instance('env', 'testing');
        $app['url']->forceRootUrl('http://localhost');

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        DB::statement('CREATE TABLE student (id INTEGER PRIMARY KEY, user_id INTEGER)');
        DB::statement('CREATE TABLE test_scores (id INTEGER PRIMARY KEY, student_id INTEGER)');
        DB::statement('CREATE TABLE school_attended (id INTEGER PRIMARY KEY, student_id INTEGER)');
        DB::statement('CREATE TABLE student_documents (id INTEGER PRIMARY KEY, student_id INTEGER, image_url TEXT)');
        DB::statement('CREATE TABLE additional_qualification (id INTEGER PRIMARY KEY, student_id INTEGER, type TEXT)');

        DB::table('student')->insert([['id' => 51, 'user_id' => 7], ['id' => 52, 'user_id' => 8]]);
        $user = new User();
        $user->id = 7;
        $user->admin_type = 'student';
        $this->actingAs($user);
    }

    public function test_student_rows_are_scoped_to_their_profile(): void
    {
        foreach (['test_scores', 'school_attended', 'student_documents'] as $table) {
            DB::table($table)->insert([['id' => 1, 'student_id' => 51], ['id' => 2, 'student_id' => 52]]);
        }
        DB::table('additional_qualification')->insert([
            ['id' => 1, 'student_id' => 52, 'type' => 'GRE'],
            ['id' => 2, 'student_id' => 52, 'type' => 'GMAT'],
        ]);

        $this->getJson('/student/edit-test-score/1')->assertOk()->assertJsonPath('student_id', 51);
        $this->getJson('/student/get-student-attendence/1')->assertOk()->assertJsonPath('school_attended.student_id', 51);

        foreach (['edit-test-score', 'delete-student-test-score', 'get-student-attendence', 'delete-student-attendence', 'delete-student-document'] as $action) {
            $this->getJson('/student/'.$action.'/2')->assertNotFound();
        }
        $this->postJson('/student/update-test-score', ['update_test_score' => 1, 'test_score_id' => 2])->assertNotFound();
        $this->postJson('/student/update-gre-exam-data/1')->assertNotFound();
        $this->postJson('/student/update-gmat-exam-data/2')->assertNotFound();

        foreach (['test_scores', 'school_attended', 'student_documents'] as $table) {
            $this->assertDatabaseHas($table, ['id' => 2, 'student_id' => 52]);
        }
    }
}


