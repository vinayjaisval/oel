<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use App\Support\StudentWorkspace;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class StudentWorkspaceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['logging.default' => 'null']);
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'session.driver' => 'array']);
        DB::purge('sqlite');
        $this->app['url']->forceRootUrl('http://localhost');
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        $db = DB::connection();
        $this->assertSame(':memory:', $db->getDatabaseName());
        $db->getPdo()->sqliteCreateFunction('CONCAT_WS', fn ($join, ...$values) => implode($join, $values));
        $db->statement('CREATE TABLE student (id INTEGER PRIMARY KEY, user_id INTEGER, first_name, last_name, email,
            phone_number, profile_complete INTEGER, status_threesixty, added_by INTEGER, created_at, updated_at)');
        $db->statement('CREATE TABLE users (id INTEGER PRIMARY KEY, name)');
        $db->statement('CREATE TABLE tbl_three_sixtee (id INTEGER PRIMARY KEY, sba_id INTEGER, college, courses,
            application, cource_details, fee_amount, visa_apply_date, visa_application, flight_no, hand_holding, hostel)');
        $db->statement('CREATE TABLE master_service (id INTEGER PRIMARY KEY, name, amount)');
        $db->statement('CREATE TABLE payments_link (id INTEGER PRIMARY KEY, token, user_id, program_id, selected_university,
            master_service INTEGER, sub_service, discount, is_discount, email, remarks, payment_mode, payment_type_remarks,
            amount REAL, expired_in, fallowp_unique_id, created_at, updated_at)');
        $db->statement('CREATE TABLE payments (id INTEGER PRIMARY KEY, payment_id, payment_method, fallowp_unique_id,
            customer_name, user_id, customer_email, amount REAL, payment_status, json_response, created_at, updated_at)');
        DB::table('users')->insert(['id' => 7, 'name' => 'Counsellor']);
        DB::table('master_service')->insert(['id' => 1, 'name' => 'Service', 'amount' => 100]);
        foreach (range(1, 30) as $id) {
            Student::create(['id' => $id, 'user_id' => 100 + $id, 'first_name' => 'Test', 'last_name' => 'Student',
                'email' => "person$id@example.test", 'added_by' => $id === 30 ? 8 : 7, 'profile_complete' => $id === 29]);
        }
        $this->actingAs(new WorkspaceTestUser(['id' => 7]));
    }

    public function test_counts_pagination_and_neighbours_share_the_same_scope_and_filters(): void
    {
        $filters = ['view' => 'incomplete', 'q' => 'Test Student', 'pay' => 'none', 'sort' => 'name', 'page' => 2];
        $scope = Student::select('user_id')->where('added_by', 7);
        $workspace = new StudentWorkspace(request()->duplicate($filters), $scope);
        $page = $workspace->page(false);
        $this->assertSame(29, $page['counts']['all']);
        $this->assertSame(1, $page['counts']['ready']);
        $this->assertSame(28, $page['student_profile']->total());
        $this->assertSame(126, $page['student_profile']->first()->user_id);
        $nav = $workspace->navigation(126);
        $this->assertSame([26, 125, 127], [$nav->position_number, $nav->previous_id, $nav->next_id]);
        $this->assertNull($workspace->navigation(130));
        $this->get('/admin/student-list?student=130')->assertNotFound();
        $filters['cns'] = 8;
        $this->assertSame(0, (new StudentWorkspace(request()->duplicate($filters), $scope))->page(false)['counts']['all']);
    }

    public function test_normalized_payment_totals_and_due_filter_include_part_paid(): void
    {
        foreach (['', 'applied_program_pay_later'] as $remark) {
            DB::table('payments_link')->insert(['email' => ' PERSON1@example.test ', 'master_service' => 1,
                'amount' => 42, 'payment_type_remarks' => $remark]);
        }
        $workspace = new StudentWorkspace(request()->duplicate(['pay' => 'due']), Student::select('user_id'));
        $student = $workspace->page(false)['student_profile']->sole();
        $this->assertSame('part', $student->pay_state);
        $this->assertEquals(42, $student->paid);
        $this->assertSame('Counsellor', $student->counsellor->name);
    }

    public function test_payment_validation_and_notification_failure_after_commit(): void
    {
        $url = '/send-payment-link';
        $this->postJson($url, [])->assertStatus(422)->assertJsonValidationErrors(['amount', 'master_service', 'paymentMode']);
        $data = ['student_id' => 101, 'master_service' => 1, 'amount' => 100, 'discount' => 20, 'paymentMode' => 'Cash'];
        $this->postJson($url, ['discount' => 101] + $data)->assertStatus(422)->assertJsonValidationErrors('discount');
        $this->postJson($url, ['amount' => 0] + $data)->assertStatus(422)->assertJsonValidationErrors('amount');
        $this->postJson($url, ['student_id' => 130] + $data)->assertForbidden();
        $levels = [];
        Mail::shouldReceive('raw')->twice()->andReturnUsing(function () use (&$levels) {
            $levels[] = DB::transactionLevel();
            throw new \RuntimeException('Simulated mail failure');
        });
        $this->postJson($url, $data)->assertOk();
        $this->postJson($url, $data)->assertStatus(422);
        $this->postJson($url, ['student_id' => 102, 'paymentMode' => 'Pay later'] + $data)->assertOk();
        $this->assertSame([0, 0], $levels);
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseHas('payments', ['amount' => 80]);
        $this->assertDatabaseCount('payments_link', 2);
    }
}

class WorkspaceTestUser extends User
{
    public function can($abilities, $arguments = [])
    {
        return in_array($abilities, ['student.view', 'application.view'], true);
    }

    public function hasRole($roles, string $guard = null): bool
    {
        return false;
    }
}
