<?php

namespace Tests\Feature;

use App\Http\Controllers\HeaderSearchController;
use App\Http\Controllers\NotificationCenterController;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HeaderTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.connections.header_test' => ['driver' => 'sqlite', 'database' => ':memory:']]);
        DB::setDefaultConnection('header_test');
        DB::statement('CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT, added_by INTEGER, admin_type TEXT)');
        DB::statement('CREATE TABLE student (id INTEGER PRIMARY KEY, user_id INTEGER, first_name TEXT, last_name TEXT, email TEXT, phone_number TEXT, added_by INTEGER, profile_complete INTEGER)');
        DB::statement('CREATE TABLE student_by_agent (id INTEGER PRIMARY KEY, name TEXT, email TEXT, phone_number TEXT, assigned_to INTEGER, created_at TEXT)');
        DB::statement('CREATE TABLE program (id INTEGER PRIMARY KEY, name TEXT, is_approved INTEGER)');
    }

    private function account(string $role, int $id, array $permissions = []): User
    {
        $user = $this->createPartialMock(User::class, ['can', 'hasRole']);
        $user->id = $id;
        $user->method('hasRole')->willReturnCallback(fn ($roles) => in_array($role, (array) $roles, true));
        $user->method('can')->willReturnCallback(fn ($key) => in_array($key, $permissions, true));
        return $user;
    }

    private function queryFor(User $user, array $params): Request
    {
        $request = Request::create('/', 'GET', $params, [], [], ['HTTP_ACCEPT' => 'application/json']);
        $request->setUserResolver(fn () => $user);
        return $request;
    }

    public function test_agent_search_masks_phones_and_limits_results_to_visible_people(): void
    {
        DB::statement("INSERT INTO users VALUES (8,'Team member',7,'sub_agent')");
        foreach ([99, 8, 7] as $id) {
            DB::statement("INSERT INTO student VALUES (?,?,'Anya','Lee','a@example.org','9812345210',?,1)", [$id,$id,$id]);
            DB::statement("INSERT INTO student_by_agent VALUES (?,'Anya','a@example.org','9812345210',?,NULL)", [$id,$id]);
        }
        for ($id = 1; $id <= 6; $id++) {
            DB::statement("INSERT INTO program VALUES (?, 'Analytics', 1)", [$id]);
        }
        DB::statement("INSERT INTO program VALUES (7, 'Analytics private', 0)");
        $agent = $this->account('agent', 7, ['student.view','leads_lists.view']);
        $data = app(HeaderSearchController::class)($this->queryFor($agent, ['q' => 'an']))->getData(true);
        foreach (['Leads','Students'] as $group) {
            $this->assertSame([8,7], array_column($data[$group], 'id'));
            $this->assertSame("98\u{2022}\u{2022}\u{2022}\u{2022}\u{2022}210", $data[$group][0]['phone']);
        }
        $this->assertCount(4, $data['Programs']);
        $this->assertArrayNotHasKey('Universities', $data);
        $this->assertStringNotContainsString('9812345210', json_encode($data));
    }

    public function test_student_search_is_forbidden(): void
    {
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        app(HeaderSearchController::class)($this->queryFor($this->account('student', 9), ['q' => 'an']));
    }

    public function test_today_uses_the_meeting_list_scope_and_excludes_cancelled_bookings(): void
    {
        DB::statement('CREATE TABLE bookings (id INTEGER PRIMARY KEY, date TEXT, counselor_id INTEGER, status TEXT)');
        foreach ([[7,'pending'],[8,'completed'],[7,'cancelled']] as [$id,$status]) {
            DB::table('bookings')->insert(['date' => today('Asia/Kolkata'), 'counselor_id' => $id, 'status' => $status]);
        }
        $this->assertSame(1, Booking::scheduledToday($this->account('agent', 7))->count());
        $this->assertSame(2, Booking::scheduledToday($this->account('Administrator', 16))->count());
    }

    public function test_student_feed_filters_failures_and_marks_only_own_items_read(): void
    {
        DB::statement('CREATE TABLE crm_notification_reads (user_id INTEGER, kind TEXT, source_id INTEGER, version TEXT, read_at TEXT, PRIMARY KEY(user_id,kind,source_id,version))');
        DB::statement('CREATE TABLE payments_link (id INTEGER PRIMARY KEY, user_id INTEGER, email TEXT, payment_type_remarks TEXT, program_id INTEGER, link_status TEXT, fallowp_unique_id TEXT, created_at TEXT, updated_at TEXT)');
        DB::statement('CREATE TABLE payments (id INTEGER PRIMARY KEY, payment_status TEXT, fallowp_unique_id TEXT, created_at TEXT)');
        DB::statement('CREATE TABLE student_documents (id INTEGER PRIMARY KEY, student_id INTEGER, created_at TEXT, updated_at TEXT)');
        foreach ([7, 8] as $id) {
            DB::table('users')->insert(['id' => $id, 'name' => 'Test']);
            DB::table('student')->insert(['user_id' => $id, 'email' => "$id@example.org"]);
            DB::table('student_documents')->insert(['student_id' => $id, 'created_at' => now()]);
            foreach (['failed','bounced'] as $status) {
                DB::table('payments_link')->insert(['user_id' => $id, 'email' => "$id@example.org",
                    'link_status' => $status, 'created_at' => now()]);
            }
        }
        $user = $this->account('student', 7);
        $request = $this->queryFor($user, ['tab' => 'pay']);
        $center = app(NotificationCenterController::class);
        $this->assertSame(3, $center->unread($user));
        $items = $center->feed($request)->getData()->items;
        $this->assertEqualsCanonicalizing(['student-failed','student-bounced'], array_column($items, 'kind'));
        $parts = explode('/', parse_url($items[0]->url, PHP_URL_PATH));
        [$kind, $source, $version] = array_slice($parts, -4, 3);
        $center->open($request, $kind, (int) $source, rawurldecode($version));
        $this->assertSame(2, $center->unread($user));
        $this->assertSame(0, $center->readAll($request)->getData()->unread);
        $this->assertSame(3, $center->unread($this->account('student', 8)));
    }
}
