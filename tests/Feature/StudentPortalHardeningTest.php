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
            $app['config']->set('logging.default', 'errorlog');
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

        // The shared admin header reads queues and roles only on full page renders.
        view()->composer('admin.include.header', function () {
            DB::statement('CREATE TABLE IF NOT EXISTS permissions (id INTEGER PRIMARY KEY, name TEXT, guard_name TEXT)');
            DB::statement('CREATE TABLE IF NOT EXISTS agents (email TEXT)');
            foreach (['universities', 'program', 'payments_link', 'student_by_agent'] as $table) {
                DB::statement("CREATE TABLE IF NOT EXISTS $table (id INTEGER PRIMARY KEY)");
                $columns = match ($table) {
                    'payments_link' => ['user_id', 'due_date'],
                    'student_by_agent' => ['assigned_to', 'lead_status', 'updated_at'],
                    default => ['user_id', 'updated_at'],
                };
                foreach ($columns as $column) {
                    if (!DB::getSchemaBuilder()->hasColumn($table, $column)) {
                        DB::statement("ALTER TABLE $table ADD COLUMN $column TEXT");
                    }
                }
            }
            auth()->user()->setRelation('roles', collect([(object) ['name' => 'student']]));
            \Illuminate\Support\Facades\Gate::before(fn ($user, $ability) => in_array($ability, [
                'my_profile.view', 'my_profile.update', 'applied_program.view', 'oel_apply.view', 'dashboard.view',
            ], true));
        });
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

    public function test_document_view_and_delete_use_the_owned_row_and_safe_storage_path(): void
    {
        $inside = tempnam(public_path('imagesapi'), 'student-test-');
        $outside = tempnam(public_path(), 'student-test-');

        try {
            DB::table('student_documents')->insert([
                ['id' => 1, 'student_id' => 51, 'image_url' => 'imagesapi/'.basename($inside)],
                ['id' => 2, 'student_id' => 52, 'image_url' => 'imagesapi/'.basename($inside)],
                ['id' => 3, 'student_id' => 51, 'image_url' => 'imagesapi/../'.basename($outside)],
            ]);

            $this->get('/student/view-document/1')->assertOk();
            $this->get('/student/view-document/2')->assertNotFound();
            $this->get('/student/view-document/3')->assertNotFound();
            $this->artisan('student-documents:list-missing')
                ->expectsOutput('3')
                ->expectsOutput('Missing student documents: 1')
                ->assertExitCode(0);

            $this->getJson('/student/delete-student-document/3')->assertOk();
            $this->assertFileExists($outside);
            $this->getJson('/student/delete-student-document/1')->assertOk();
            $this->assertFileExists($inside); // Another row still references it.

            DB::table('student_documents')->where('id', 2)->update(['student_id' => 51]);
            $this->getJson('/student/delete-student-document/2')->assertOk();
            $this->assertFileDoesNotExist($inside);
        } finally {
            foreach ([$inside, $outside] as $path) {
                if (is_file($path)) {
                    unlink($path);
                }
            }
        }
    }

    public function test_public_document_audit_only_reports_id_and_status(): void
    {
        $http = \Illuminate\Support\Facades\Http::class;
        $http::fake(['*/imagesapi/*' => $http::response('hidden body', 404)]);
        DB::table('student_documents')->insert([
            ['id' => 1, 'student_id' => 51, 'image_url' => 'imagesapi/test file.pdf'],
            ['id' => 2, 'student_id' => 51, 'image_url' => 'imagesapi/../outside.pdf'],
        ]);

        $this->get('/student/view-document/1')->assertRedirect(asset('imagesapi/test%20file.pdf'));
        $this->artisan('student-documents:list-missing', ['--live-urls' => true])
            ->expectsOutput('1 404')->expectsOutput('2 0')->doesntExpectOutput('hidden body')->assertExitCode(0);
        $http::assertSent(fn ($request) => $request->method() === 'HEAD');
        $http::assertSentCount(1);
    }

    public function test_work_and_background_keep_saved_document_references_without_replacements(): void
    {
        $columns = [
            'organization_name', 'position', 'job_profile', 'working_from', 'working_upto',
            'mode_of_selary', 'working_status', 'work_experience', 'working_experience_document',
            'ever_refused_visa', 'visa_documents', 'study_permit', 'study_permit_documents',
            'has_visa', 'visa_details', 'pref_subjects',
        ];
        foreach ($columns as $column) {
            DB::statement("ALTER TABLE student ADD COLUMN {$column} TEXT");
        }
        $files = [
            'working_experience_document' => 'imagesapi/work.pdf',
            'visa_documents' => 'imagesapi/refusal.pdf',
            'study_permit_documents' => 'imagesapi/permit.pdf',
        ];
        DB::table('student')->where('id', 51)->update($files);

        $this->postJson('/student/store-profile', ['tab3' => 1, 'work_experience' => 1])
            ->assertUnprocessable()->assertJsonValidationErrors(['organization_name', 'position', 'working_from']);
        $this->postJson('/student/store-profile', ['tab5' => 1, 'ever_refused_visa' => 'Yes'])
            ->assertUnprocessable()->assertJsonValidationErrors(['visa_details']);
        $this->postJson('/student/store-profile', ['tab3' => 1, 'position' => 'Analyst'])->assertOk();
        $this->postJson('/student/store-profile', ['tab5' => 1, 'visa_details' => 'Saved details'])->assertOk();

        $this->assertDatabaseHas('student', $files + [
            'id' => 51,
            'position' => 'Analyst',
            'visa_details' => 'Saved details',
        ]);
    }

    public function test_edit_profile_loads_documents_by_student_id(): void
    {
        DB::statement('CREATE TABLE country (id INTEGER PRIMARY KEY)');
        DB::statement('CREATE TABLE program_level (id INTEGER PRIMARY KEY)');
        DB::statement('CREATE TABLE program (id INTEGER PRIMARY KEY)');
        DB::statement('CREATE TABLE eng_proficiency_levels (id INTEGER PRIMARY KEY, status INTEGER)');
        DB::statement('CREATE TABLE education_history (id INTEGER PRIMARY KEY, student_id INTEGER)');
        DB::statement('CREATE TABLE documents (id INTEGER PRIMARY KEY, name TEXT, program_level_id INTEGER)');
        DB::statement('CREATE TABLE program_sub_levels (id INTEGER PRIMARY KEY)');
        DB::statement('CREATE TABLE grading_scheme (id INTEGER PRIMARY KEY)');
        DB::statement('ALTER TABLE student_documents ADD COLUMN document_type TEXT');
        DB::table('student_documents')->insert([
            ['id' => 1, 'student_id' => 51],
            ['id' => 2, 'student_id' => 7],
        ]);

        $view = app(\App\Http\Controllers\StudentController::class)->edit_student(request());

        $this->assertSame([1], $view->getData()['student_document']->pluck('id')->all());
        $this->get('/student/edit-profile')
            ->assertOk()
            ->assertSee('Profile complete')
            ->assertSee('id="step3-tab"', false)
            ->assertSee('id="step5-tab"', false)
            ->assertDontSee('id="lead-document"', false)
            ->assertDontSee('lead-visa_document_type', false)
            ->assertSee('data-document-rows', false)
            ->assertSee('name="visa_document_type" value="passport"', false)
            ->assertSee('name="doc_label"', false);
        $this->getJson('/student/edit-profile?progress=1')
            ->assertOk()
            ->assertJsonPath('percent', 0)
            ->assertJsonPath('steps.Documents', false);
        DB::table('test_scores')->insert(['student_id' => 7]);
        $this->getJson('/student/edit-profile?progress=1')->assertJsonPath('percent', 0);
        DB::table('test_scores')->insert(['student_id' => 51]);
        $this->getJson('/student/edit-profile?progress=1')
            ->assertJsonPath('steps.Test scores', true)
            ->assertJsonPath('percent', 17);
    }

    public function test_applied_programs_include_only_the_students_application_links(): void
    {
        DB::statement('CREATE TABLE education_history (student_id INTEGER)');
        DB::statement('ALTER TABLE student_documents ADD COLUMN document_type TEXT');
        DB::statement('CREATE TABLE tbl_three_sixtee (sba_id INTEGER, user_id INTEGER, cource_details INTEGER, application TEXT, visa_application TEXT)');
        DB::statement('CREATE TABLE tbl_three_sixtee_course_status (user_id INTEGER, course_id INTEGER, course_remarks TEXT)');
        DB::statement('CREATE TABLE payments (id INTEGER PRIMARY KEY, fallowp_unique_id TEXT)');
        DB::statement('CREATE TABLE payments_link (id INTEGER PRIMARY KEY, user_id INTEGER, program_id INTEGER, payment_type_remarks TEXT)');
        DB::statement('CREATE TABLE program (id INTEGER PRIMARY KEY, name TEXT, school_id INTEGER)');
        DB::table('payments_link')->insert([
            ['id' => 1, 'user_id' => 7, 'program_id' => 10, 'payment_type_remarks' => 'applied_program'],
            ['id' => 2, 'user_id' => 7, 'program_id' => 11, 'payment_type_remarks' => 'applied_program_pay_later'],
            ['id' => 3, 'user_id' => 8, 'program_id' => 12, 'payment_type_remarks' => 'applied_program_pay_later'],
            ['id' => 4, 'user_id' => 7, 'program_id' => 13, 'payment_type_remarks' => 'other'],
        ]);

        $controller = app(\App\Http\Controllers\StudentController::class);
        DB::table('tbl_three_sixtee_course_status')->insert([
            ['user_id' => 7, 'course_id' => 10, 'course_remarks' => 'Accepted'],
            ['user_id' => 8, 'course_id' => 10, 'course_remarks' => 'Rejected'],
        ]);
        $data = $controller->applied_program()->getData();
        $this->assertSame([1, 2], $data['program_applied']->pluck('id')->all());
        $this->assertSame('Accepted', $data['courseStatuses']->get(10)->course_remarks);
    }

    public function test_student_routes_keep_lookups_and_block_admin_access(): void
    {
        $this->setRoles($this->app['auth']->user(), 'student');
        DB::statement('CREATE TABLE documents (id INTEGER PRIMARY KEY, name TEXT, program_level_id INTEGER)');
        DB::statement('CREATE TABLE program_sub_levels (id INTEGER PRIMARY KEY, program_id INTEGER)');
        DB::statement('CREATE TABLE education_history (student_id INTEGER, program_sub_level TEXT)');
        DB::statement('ALTER TABLE school_attended ADD COLUMN documents TEXT');

        DB::statement('CREATE TABLE tbl_three_sixtee (sba_id INTEGER, joining_date TEXT, visa_application TEXT, portal_password TEXT)');
        DB::table('tbl_three_sixtee')->insert([
            ['sba_id' => 51, 'joining_date' => '2027-03-01', 'visa_application' => 'In Progress', 'portal_password' => 'fixture'],
            ['sba_id' => 52, 'joining_date' => '2027-04-01', 'visa_application' => 'Rejected', 'portal_password' => 'fixture'],
        ]);
        $journey = app(\App\Http\Controllers\StudentController::class)->student_oel_360()->getData()['journey'];
        $this->assertSame(['joining_date' => '2027-03-01', 'visa_application' => 'In Progress'], (array) $journey);

        $this->get('/admin/apply-oel-360')->assertRedirect(route('student-oel-360'));
        foreach (['apply-360/7', 'student-list', 'get-school-attendaned', 'fetch-documents', 'check-education-attended'] as $path) {
            $this->getJson('/admin/'.$path)->assertForbidden();
        }

        $this->getJson('/student/get-school-attendaned?student_id=52')->assertOk()
            ->assertJsonPath('school_attendend', []);
        $this->getJson('/student/fetch-documents?student_id=52&program_level_id=1')->assertOk()
            ->assertJsonPath('disabled_education_history', []);
        $this->getJson('/student/check-education-attended?program_level_id=1&checkedCount=0')->assertOk()
            ->assertJsonPath('status', true);
    }

    public function test_existing_staff_roles_and_revert_continue_to_work(): void
    {
        $this->createRevertFixtures();
        DB::statement('CREATE TABLE documents (id INTEGER PRIMARY KEY, name TEXT, program_level_id INTEGER)');

        foreach (['Administrator', 'agent', 'sub_agent'] as $role) {
            $staff = new User();
            $staff->id = 9;
            $staff->admin_type = $role;
            $this->setRoles($staff, $role);
            $this->actingAs($staff)->getJson('/admin/check-education-attended?program_level_id=1&checkedCount=0')
                ->assertOk()->assertJsonPath('status', true);
        }

        $student = new User(['id' => 7, 'admin_type' => 'student']);
        $sessionAdmin = new User(['id' => 9, 'name' => 'Stale session name']);
        $this->actingAs($student)->withSession(['admin_user' => $sessionAdmin])
            ->get('/admin-management/revert-to-admin')
            ->assertRedirect(route('dashboard'))
            ->assertSessionMissing('admin_user');
        $this->assertAuthenticatedAs(User::findOrFail(9));
        $this->assertSame('Current staff name', auth()->user()->name);
    }

    public function test_revert_logs_out_when_staff_session_is_missing_or_stale(): void
    {
        $this->createRevertFixtures();

        foreach ([null, 99, 10, 11] as $invalidUserId) {
            $student = new User(['id' => 7, 'admin_type' => 'student']);
            $stale = new User(['id' => $invalidUserId, 'is_active' => 1]);
            $this->setRoles($stale, 'Administrator');

            $this->actingAs($student)->withSession(['admin_user' => $invalidUserId === null ? null : $stale])
                ->get('/admin-management/revert-to-admin')
                ->assertRedirect(route('login'))
                ->assertSessionMissing('admin_user');
            $this->assertGuest();
        }
    }

    private function createRevertFixtures(): void
    {
        DB::statement('CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT, is_active INTEGER)');
        DB::statement('CREATE TABLE roles (id INTEGER PRIMARY KEY, name TEXT, guard_name TEXT)');
        DB::statement('CREATE TABLE model_has_roles (role_id INTEGER, model_id INTEGER, model_type TEXT)');
        DB::table('users')->insert([
            ['id' => 9, 'name' => 'Current staff name', 'is_active' => 1],
            ['id' => 10, 'name' => 'Disabled staff', 'is_active' => 0],
            ['id' => 11, 'name' => 'Current student', 'is_active' => 1],
        ]);
        DB::table('roles')->insert([
            ['id' => 1, 'name' => 'Administrator', 'guard_name' => 'web'],
            ['id' => 2, 'name' => 'student', 'guard_name' => 'web'],
        ]);
        DB::table('model_has_roles')->insert([
            ['role_id' => 1, 'model_id' => 9, 'model_type' => User::class],
            ['role_id' => 1, 'model_id' => 10, 'model_type' => User::class],
            ['role_id' => 2, 'model_id' => 11, 'model_type' => User::class],
        ]);
    }

    public function test_student_portal_renders_full_pages_and_ajax_fragments_at_the_same_url(): void
    {
        DB::statement('CREATE TABLE tbl_three_sixtee (sba_id INTEGER, joining_date TEXT, visa_application TEXT)');

        $this->get('/student/oel-360')
            ->assertOk()
            ->assertSee('id="sidebar"', false)
            ->assertSee('id="mobile_btn"', false)
            ->assertDontSee('id="student-sidebar"', false)
            ->assertSee('data-student-shell', false)
            ->assertSee('student-profile.css?v=', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('data-student-page="student-oel-360"', false);

        $this->get('/student/oel-360', ['X-Student-Portal' => 'partial'])
            ->assertOk()
            ->assertSee('data-student-page="student-oel-360"', false)
            ->assertDontSee('data-student-shell', false);
    }

    public function test_journey_shows_only_owned_services_and_staff_contact(): void
    {
        $this->app['auth']->user()->email = 'student@example.test';
        DB::statement('CREATE TABLE tbl_three_sixtee (sba_id INTEGER, joining_date TEXT, visa_application TEXT, portal_password TEXT)');
        DB::statement('CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT, phone_number TEXT, email TEXT, is_active INTEGER, admin_type TEXT)');
        DB::statement('CREATE TABLE student_by_agent (student_user_id INTEGER, assigned_to INTEGER)');
        DB::statement('CREATE TABLE master_service (id INTEGER PRIMARY KEY, name TEXT)');
        DB::statement('CREATE TABLE payments_link (id INTEGER PRIMARY KEY, user_id INTEGER, master_service INTEGER, amount REAL, fallowp_unique_id TEXT, payment_link TEXT)');
        DB::statement('CREATE TABLE payments (customer_email TEXT, fallowp_unique_id TEXT, payment_status TEXT, created_at TEXT)');
        DB::table('tbl_three_sixtee')->insert([
            'sba_id' => 51, 'joining_date' => '2027-03-01', 'visa_application' => 'Rejected', 'portal_password' => 'internal-password',
        ]);
        DB::table('users')->insert([
            'id' => 9, 'name' => 'Assigned counsellor', 'phone_number' => '+911234567890',
            'email' => 'counsellor@example.test', 'is_active' => 1, 'admin_type' => 'agent',
        ]);
        DB::table('student_by_agent')->insert(['student_user_id' => 7, 'assigned_to' => 9]);
        DB::table('master_service')->insert([['id' => 1, 'name' => 'Visa processing'], ['id' => 2, 'name' => 'Other student fee']]);
        DB::table('payments_link')->insert([
            ['user_id' => 7, 'master_service' => 1, 'amount' => 30, 'fallowp_unique_id' => 'owned', 'payment_link' => 'javascript:alert(1)'],
            ['user_id' => 8, 'master_service' => 2, 'amount' => 40, 'fallowp_unique_id' => 'other', 'payment_link' => null],
        ]);
        DB::table('payments')->insert([
            'customer_email' => 'another@example.test', 'fallowp_unique_id' => 'owned',
            'payment_status' => 'success', 'created_at' => '2027-01-01',
        ]);

        $this->get('/student/oel-360')
            ->assertOk()->assertSee('Visa processing')->assertSee('Due')->assertSee('Assigned counsellor')
            ->assertDontSee('Other student fee')->assertDontSee('internal-password')->assertDontSee('javascript:alert(1)', false);
    }

    public function test_document_upload_rejects_duplicate_content_invalid_mime_and_duplicate_other_names(): void
    {
        foreach (['document_type', 'file_type', 'file_client_name', 'image_name', 'file_hash', 'doc_label'] as $column) {
            DB::statement("ALTER TABLE student_documents ADD COLUMN {$column} TEXT");
        }
        DB::statement('CREATE TABLE documents (id INTEGER PRIMARY KEY, name TEXT, program_level_id INTEGER)');

        $upload = function ($type, $contents, $name = 'sample.pdf', $label = null) {
            return $this->post('/student/store-profile', [
                'tab6' => 1,
                'visa_document_type' => $type,
                'document' => [\Illuminate\Http\UploadedFile::fake()->createWithContent($name, $contents)],
                'doc_label' => $label,
            ], ['Accept' => 'application/json']);
        };

        try {
            $upload('cv', "%PDF-1.7\nfirst")->assertOk();
            $upload('statement_of_purpose', "%PDF-1.7\nfirst", 'renamed.pdf')
                ->assertUnprocessable()->assertJsonValidationErrors('document');
            $upload('cv', 'plain text')->assertUnprocessable()->assertJsonValidationErrors('document.0');
            $upload('cv', "%PDF-1.7\n".str_repeat('x', 5 * 1024 * 1024))
                ->assertUnprocessable()->assertJsonValidationErrors('document.0');
            $upload('additional_documents', "%PDF-1.7\nunnamed")
                ->assertUnprocessable()->assertJsonValidationErrors('doc_label');
            $upload('cv', "%PDF-1.7\nreplacement")->assertOk();
            $this->assertSame(1, DB::table('student_documents')->where('document_type', 'cv')->count());
            $cv = DB::table('student_documents')->where('document_type', 'cv')->first();
            $this->getJson(route('get-student-document'))->assertOk()
                ->assertJsonPath('documents.0.image_name', 'sample.pdf')
                ->assertJsonPath('documents.0.size_bytes', strlen("%PDF-1.7\nreplacement"))
                ->assertJsonPath('documents.0.view_url', route('student-view-document', $cv->id))
                ->assertJsonStructure(['documents' => [['uploaded_at']]]);
            for ($i = 0; $i < 3; $i++) {
                $upload('letter_of_recommendation', "%PDF-1.7\nletter-{$i}")->assertOk();
            }
            $upload('letter_of_recommendation', "%PDF-1.7\nover-limit")
                ->assertUnprocessable()->assertJsonValidationErrors('document');
            $upload('additional_documents', "%PDF-1.7\nother", 'example.pdf', 'Gap certificate')->assertOk();
            $upload('additional_documents', "%PDF-1.7\nother again", 'example.pdf', 'GAP CERTIFICATE')
                ->assertUnprocessable()->assertJsonValidationErrors('doc_label');
        } finally {
            foreach (DB::table('student_documents')->pluck('image_url') as $storedPath) {
                $path = \App\Support\StudentDocumentFile::path($storedPath);
                if ($path !== null) unlink($path);
            }
        }
    }

    public function test_education_keeps_other_schools_and_updates_legacy_certificate_ids_to_canonical_ids(): void
    {
        DB::statement('CREATE TABLE education_history (student_id INTEGER, education_level_id INTEGER, program_sub_level TEXT)');
        DB::statement('CREATE TABLE program_sub_levels (id INTEGER PRIMARY KEY, program_id INTEGER)');
        DB::statement('CREATE TABLE documents (id INTEGER PRIMARY KEY, name TEXT, program_level_id INTEGER)');
        DB::statement('CREATE TABLE grading_scheme (id INTEGER PRIMARY KEY)');
        DB::statement('ALTER TABLE student_documents ADD COLUMN document_type TEXT');
        foreach (['documents', 'education_level_id', 'name', 'board_university', 'attended_from', 'attended_to',
            'grading_scheme_id', 'max_score', 'grading_average'] as $column) {
            DB::statement("ALTER TABLE school_attended ADD COLUMN {$column} TEXT");
        }
        DB::table('program_sub_levels')->insert(['id' => 13, 'program_id' => 4]);
        DB::table('grading_scheme')->insert(['id' => 1]);
        DB::table('student_documents')->insert([
            ['student_id' => 51, 'document_type' => '73'],
            ['student_id' => 51, 'document_type' => '2'],
        ]);
        DB::table('school_attended')->insert([
            ['id' => 1, 'student_id' => 51, 'documents' => '73'],
            ['id' => 2, 'student_id' => 51, 'documents' => '1'],
        ]);
        $record = [
            'name' => 'Example School', 'board_university' => 'State Board', 'attended_from' => '2018-06-01',
            'attended_to' => '2019-05-01', 'grading_scheme_id' => 1, 'max_score' => 100, 'grading_average' => 80,
        ];
        $request = ['tab2' => 1, 'education_level_id' => 4, 'program_sub_level' => [13],
            'schools' => ['10' => $record, '12' => array_replace($record, ['attended_from' => '2019-06-01', 'attended_to' => '2021-05-01'])]];

        $this->postJson('/student/store-profile', $request)->assertOk();
        $this->assertDatabaseHas('school_attended', ['id' => 1, 'documents' => '3']);
        $this->assertDatabaseHas('school_attended', ['id' => 2, 'documents' => '1']);
        $this->assertDatabaseHas('school_attended', ['student_id' => 51, 'documents' => '14']);
        $this->assertDatabaseHas('education_history', ['student_id' => 51, 'program_sub_level' => '13']);

        $request['schools']['12']['attended_from'] = '2018-01-01';
        $this->postJson('/student/store-profile', $request)->assertUnprocessable()
            ->assertJsonValidationErrors('schools.12.attended_from');
    }

    public function test_personal_and_test_score_validation_rejects_invalid_values(): void
    {
        DB::statement('CREATE TABLE country (id INTEGER PRIMARY KEY)');
        DB::statement('CREATE TABLE users (id INTEGER PRIMARY KEY, email TEXT)');
        DB::statement('CREATE TABLE eng_proficiency_levels (id INTEGER PRIMARY KEY, name TEXT)');
        DB::table('country')->insert(['id' => 101]);
        DB::table('eng_proficiency_levels')->insert(['id' => 2, 'name' => 'IELTS']);

        $this->postJson('/student/store-profile', [
            'tab1' => 1, 'first_name' => '', 'last_name' => 'Student', 'email' => 'student@example.test',
            'gender' => 'Female', 'passport_status' => 'I have', 'passport_number' => '11111111',
            'dob' => '2020-01-01', 'country_id' => 101, 'city' => 'Pune', 'zip' => '012345',
        ])->assertUnprocessable()->assertJsonValidationErrors(['first_name', 'passport_number', 'dob', 'zip']);
        $this->postJson('/student/update-test-score', [
            'type' => 'IELTS', 'eng_prof_level_result' => 1, 'exam_date' => '2024-10-01',
            'listening_score' => 9.2, 'reading_score' => 7.3, 'writing_score' => 7, 'speaking_score' => 7,
            'total_score' => 7.5,
        ])->assertUnprocessable()->assertJsonValidationErrors(['listening_score', 'reading_score']);
    }

    private function setRoles(User $user, string $name): void
    {
        $user->setRelation('roles', collect([new \Spatie\Permission\Models\Role(['name' => $name, 'guard_name' => 'web'])]));
    }
}
