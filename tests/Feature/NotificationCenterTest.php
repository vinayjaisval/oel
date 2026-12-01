<?php

namespace Tests\Feature;

use App\Models\StudentByAgent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class NotificationCenterTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:',
            'session.driver' => 'array', 'permission.cache.store' => 'array',
        ]);
        DB::purge('sqlite');
        $this->app['url']->forceRootUrl('http://localhost');
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        $registrar = app(\Spatie\Permission\PermissionRegistrar::class);
        $registrar->initializeCache();
        $registrar->forgetCachedPermissions();

        DB::statement('CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT, email TEXT, added_by INTEGER, admin_type TEXT, is_active INTEGER, is_approve INTEGER, status INTEGER)');
        DB::statement('CREATE TABLE student (id INTEGER PRIMARY KEY, user_id INTEGER, added_by INTEGER)');
        DB::statement('CREATE TABLE tbl_three_sixtee (id INTEGER PRIMARY KEY, sba_id INTEGER)');
        DB::statement('CREATE TABLE student_by_agent (id INTEGER PRIMARY KEY, name TEXT, email TEXT, user_id INTEGER, assigned_to INTEGER, added_by_agent_id INTEGER, next_calling_date TEXT, created_at TEXT, updated_at TEXT)');
        DB::statement('CREATE TABLE user_follow_up (id INTEGER PRIMARY KEY, student_id INTEGER, user_id INTEGER, next_calling_date TEXT)');
        DB::statement('CREATE TABLE payments_link (id INTEGER PRIMARY KEY, user_id INTEGER, email TEXT, fallowp_unique_id TEXT, program_id INTEGER, payment_type TEXT, payment_type_remarks TEXT, payment_date TEXT, app_id INTEGER, status INTEGER, created_at TEXT)');
        DB::statement('CREATE TABLE payments (id INTEGER PRIMARY KEY, fallowp_unique_id TEXT, payment_status TEXT, created_at TEXT, amount REAL)');
        DB::statement('CREATE TABLE universities (id INTEGER PRIMARY KEY, university_name TEXT, is_draft INTEGER, is_approved INTEGER, user_id INTEGER, created_at TEXT)');
        require_once database_path('migrations/2023_02_21_085748_create_permission_tables.php');
        (new \CreatePermissionTables)->up();
        (require database_path('migrations/2026_11_30_160000_add_notification_center_state.php'))->up();

        $permission = Permission::create(['name' => 'leads_lists.view']);
        $review = Permission::create(['name' => 'un_approve_university.un_approve_university_view']);
        foreach (['Administrator', 'agent', 'sub_agent'] as $name) {
            $role = Role::create(['name' => $name]);
            $role->givePermissionTo($permission);
            if ($name === 'Administrator') {
                $role->givePermissionTo($review);
            }
        }
    }

    private function recipient(int $id, string $role, ?int $owner = null): User
    {
        DB::table('users')->insert(['id' => $id, 'name' => "User {$id}", 'added_by' => $owner, 'admin_type' => $role,
            'is_active' => 1, 'is_approve' => 1, 'status' => 1]);
        $user = User::findOrFail($id);
        $user->assignRole($role);

        return $user;
    }

    private function feed(array $query = [])
    {
        return $this->getJson(route('notification-center.feed', $query))->assertOk();
    }

    public function test_scopes_reads_and_reassignment_across_two_teams(): void
    {
        $admin = $this->recipient(1, 'Administrator');
        $agentA = $this->recipient(10, 'agent');
        $agentB = $this->recipient(20, 'agent');
        $subA = $this->recipient(11, 'sub_agent', 10);
        $subB = $this->recipient(21, 'sub_agent', 20);
        $leadA = StudentByAgent::create(['name' => 'Team A', 'assigned_to' => $subA->id]);
        StudentByAgent::create(['name' => 'Team B', 'assigned_to' => $subB->id]);
        StudentByAgent::create(['name' => 'Unassigned']);
        DB::table('student_by_agent')->insert(['name' => 'Legacy backlog', 'created_at' => now()]);
        DB::table('universities')->insert(['university_name' => 'Recent review', 'is_draft' => 0, 'created_at' => now()]);
        DB::table('universities')->insert(['university_name' => 'Stale review', 'is_draft' => 0, 'created_at' => now()->subMonths(3)]);

        $this->getJson(route('notification-center.feed'))->assertUnauthorized();
        $this->actingAs($admin);
        $this->feed()->assertJsonPath('unread', 2)->assertJsonMissing(['context' => 'Legacy backlog']);
        $this->actingAs($agentA);
        $teamA = $this->feed()->assertJsonPath('unread', 1)->assertJsonPath('items.0.context', 'Team A')->json('items.0.url');
        $this->postJson(route('notification-center.read-all'))->assertOk()->assertJsonPath('unread', 0);
        $this->postJson(route('notification-center.read-all'))->assertOk()->assertJsonPath('unread', 0);
        $this->feed(['count_only' => 1])->assertExactJson(['unread' => 0]);
        $this->feed(['unread' => 1])->assertJsonCount(0, 'items');
        $this->feed()->assertJsonPath('items.0.unread', false);
        $this->actingAs($agentB);
        $this->feed()->assertJsonPath('items.0.context', 'Team B')->assertJsonPath('unread', 1);
        $this->postJson($teamA)->assertNotFound();
        $this->get(route('manage-lead', $leadA->id))->assertNotFound();

        $this->actingAs($subA);
        $direct = $this->feed()->assertJsonPath('unread', 1)->assertJsonPath('items.0.title', 'Lead assigned to you')->json('items.0.url');
        $this->postJson($direct)->assertJsonPath('destination', route('manage-lead', $leadA->id));
        $this->feed()->assertJsonPath('unread', 0);
        $this->actingAs($subB);
        $this->feed()->assertJsonPath('items.0.context', 'Team B')->assertJsonPath('unread', 1);

        $this->actingAs($admin)->postJson(route('assign-leads'), ['agentId' => $agentB->id, 'leadIds' => [$leadA->id]])->assertOk();
        $this->actingAs($agentB)->postJson(route('assign-leads'), ['agentId' => $subB->id, 'leadIds' => [$leadA->id]])->assertOk();
        $this->actingAs($subA);
        $this->feed()->assertJsonCount(0, 'items')->assertJsonPath('unread', 0);
        $this->postJson($direct)->assertNotFound();
        $this->get(route('manage-lead', $leadA->id))->assertNotFound();
        $this->actingAs($agentA);
        $this->feed()->assertJsonCount(0, 'items');
        $this->actingAs($subB);
        $this->feed()->assertJsonPath('unread', 2);
        $this->actingAs($agentB);
        $this->feed()->assertJsonPath('unread', 2);

        $permission = Role::findByName('agent');
        $permission->revokePermissionTo('leads_lists.view');
        $this->actingAs($agentB->fresh());
        $this->feed()->assertJsonPath('unread', 0);
        $this->get(route('manage-lead', $leadA->id))->assertForbidden();
    }

    public function test_due_followup_is_for_its_owner_and_payment_attempts_collapse(): void
    {
        $agent = $this->recipient(10, 'agent');
        $sub = $this->recipient(11, 'sub_agent', 10);
        $due = now()->startOfDay()->toDateTimeString();
        $lead = StudentByAgent::create([
            'name' => 'Scheduled lead', 'assigned_to' => $sub->id,
            'email' => 'lead@example.test', 'next_calling_date' => $due,
        ]);
        DB::table('user_follow_up')->insert(['student_id' => $lead->id, 'user_id' => $sub->id, 'next_calling_date' => $due]);
        DB::table('payments_link')->insert(['user_id' => $lead->id, 'email' => $lead->email, 'fallowp_unique_id' => 'payment-a']);
        for ($attempt = 0; $attempt < 2; $attempt++) {
            DB::table('payments')->insert(['fallowp_unique_id' => 'payment-a', 'payment_status' => 'success', 'created_at' => now()]);
        }
        $this->actingAs($sub);
        $this->feed()->assertJsonPath('unread', 3)->assertJsonFragment(['title' => 'Follow-up due today']);
        $this->actingAs($agent);
        $this->feed()->assertJsonPath('unread', 2)->assertJsonMissing(['title' => 'Follow-up due today']);
    }

    public function test_application_notifications_follow_workspace_ownership_and_student_identity(): void
    {
        Role::create(['name' => 'student']);
        $agent = $this->recipient(10, 'agent');
        $other = $this->recipient(20, 'agent');
        $sub = $this->recipient(11, 'sub_agent', 10);
        $student = $this->recipient(100, 'student');
        $otherStudent = $this->recipient(101, 'student');
        Role::findByName('agent')->givePermissionTo(Permission::create(['name' => 'student.view']));
        Role::findByName('agent')->givePermissionTo(Permission::create(['name' => 'application.view']));
        $statusPermission = Permission::create(['name' => 'application_status.view']);
        Role::findByName('student')->givePermissionTo($statusPermission);
        Role::findByName('sub_agent')->givePermissionTo(['student.view', 'application_status.view']);

        DB::table('student')->insert([['user_id' => 100, 'added_by' => $sub->id], ['user_id' => 101, 'added_by' => $other->id]]);
        foreach ([100, 101] as $id) {
            $email = "student{$id}@example.test";
            DB::table('student_by_agent')->insert(['email' => $email]);
            DB::table('payments_link')->insert(['user_id' => $id, 'email' => $email, 'program_id' => 8,
                'payment_type_remarks' => 'applied_program', 'created_at' => now()]);
        }

        $this->actingAs($agent);
        $url = $this->feed()->assertJsonPath('unread', 1)->assertJsonPath('items.0.context', 'User 100')->json('items.0.url');
        $this->actingAs($other);
        $this->feed()->assertJsonPath('unread', 1)->assertJsonPath('items.0.context', 'User 101');
        $this->postJson($url)->assertNotFound();
        $this->actingAs($student);
        $self = $this->feed()->assertJsonPath('unread', 1)->assertJsonPath('items.0.context', 'User 100')->json('items.0.url');
        $this->postJson($self)->assertOk()->assertJsonPath('destination', route('applied-program'));
        $this->actingAs($otherStudent);
        $this->postJson($self)->assertNotFound();
        $this->feed()->assertJsonPath('unread', 1)->assertJsonPath('items.0.context', 'User 101');

        DB::table('tbl_three_sixtee')->insert([
            'sba_id' => DB::table('student')->where('user_id', 100)->value('id'),
            'notification_application_version' => 'status-version-a', 'notification_application_at' => now(),
        ]);
        $this->actingAs($sub);
        $status = $this->feed()->assertJsonPath('unread', 1)
            ->assertJsonPath('items.0.title', 'Application status updated')->json('items.0.url');
        $this->postJson($status)->assertOk()->assertJsonPath('destination', route('student-list', ['view' => 'all', 'student' => 100]));
        $this->actingAs($student);
        $this->feed()->assertJsonPath('unread', 1)->assertJsonFragment(['title' => 'Application status updated']);
        $this->actingAs($otherStudent);
        $this->feed()->assertJsonMissing(['title' => 'Application status updated']);
    }
}
