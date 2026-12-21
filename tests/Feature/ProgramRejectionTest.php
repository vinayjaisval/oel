<?php

namespace Tests\Feature;

use App\Models\Program;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProgramRejectionTest extends TestCase
{
    private bool $staff = true;
    private const REJECT = ['id' => 1, 'status' => 0, 'action' => 'reject'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->app['env'] = 'testing';
        config(['session.driver' => 'array', 'app.url' => 'http://localhost']);
        url()->forceRootUrl('http://localhost');
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'cache.default' => 'array']);
        DB::purge('sqlite');
        DB::statement('CREATE TABLE program (id INTEGER PRIMARY KEY, name, school_id, user_id, length, intake,
            year, is_approved INTEGER, rejection_reason, rejection_note, rejected_by INTEGER, rejected_at,
            updated_at, created_at, program_level_id, scholarship_available, programType, programCampus,
            grading_number, fieldsofstudytype, description, program_sub_level, education_level_id, grading_scheme_id,
            application_fee, other_exam, application_apply_date, application_closing_date, program_discipline,
            program_subdiscipline, tution_fee, currency, min_gpa, other_requirements, extra_notes, work_experience,
            priority, cost_of_living_fee, cost_of_living, scholarship_name, scholarship_amount, scholarship_currency)');
        DB::statement('CREATE TABLE universities (id INTEGER PRIMARY KEY, university_name)');
        DB::statement('CREATE TABLE users (id INTEGER PRIMARY KEY, name)');
        DB::table('users')->insert(['id' => 7, 'name' => 'Reviewer']);
        Program::create(['id' => 1, 'name' => 'Test course', 'is_approved' => 0]);
        $user = \Mockery::mock(User::class)->makePartial();
        $user->id = 7;
        $user->shouldReceive('can', 'canAny')->andReturnUsing(fn () => $this->staff);
        $this->actingAs($user);
    }

    private function reject(): void
    {
        $this->postJson(route('toggle.approval'), self::REJECT + [
            'rejection_reason' => 'Other', 'rejection_note' => 'Private note',
        ])->assertOk();
    }

    public function test_reason_required_and_review_can_be_changed_approved_and_undone(): void
    {
        $url = route('toggle.approval');
        $this->postJson($url, self::REJECT)->assertUnprocessable()->assertJsonValidationErrors('rejection_reason');
        $this->reject();
        $review = Program::findOrFail(1);
        $this->assertEquals(7, $review->rejected_by);
        $this->assertNotNull($review->rejected_at);
        $this->assertArrayNotHasKey('rejection_note', $review->toArray());
        $this->assertArrayNotHasKey('rejection_reason', $review->toArray());
        $token = $this->postJson($url, [
            'id' => 1, 'status' => 0, 'action' => 'reason', 'rejection_reason' => 'Wrong university',
        ])->assertOk()->json('undo');
        $this->assertDatabaseHas('program', ['rejection_reason' => 'Wrong university', 'rejection_note' => null]);
        $this->postJson($url, ['id' => 1, 'status' => 0, 'undo' => $token])->assertOk();
        $this->assertSame('Private note', $review->refresh()->rejection_note);
        $this->postJson($url, ['id' => 1, 'status' => 1])->assertOk();
        $this->assertDatabaseHas('program', ['is_approved' => 1, 'rejection_reason' => null,
            'rejection_note' => null, 'rejected_by' => null, 'rejected_at' => null]);
    }

    public function test_filter_handles_separate_notes_and_legacy_notes_and_blocks_nonstaff(): void
    {
        $this->reject();
        Program::create(['name' => 'Legacy', 'is_approved' => 0, 'rejection_reason' => 'Duplicate program — old note']);
        $this->withHeader('X-Requested-With', 'XMLHttpRequest');
        $url = route('manage-program', ['tab' => 'rejected']);
        $html = $this->getJson($url.'&reason=Other')->assertOk()->json('html');
        $this->assertStringContainsString('Private note', $html);
        $this->assertStringNotContainsString('Legacy', $html);
        $this->assertStringContainsString('old note', $this->getJson($url.'&reason=Duplicate%20program')->assertOk()->json('html'));
        $this->staff = false;
        $this->getJson($url)->assertForbidden();
        $this->postJson(route('toggle.approval'), ['id' => 1, 'status' => 1])->assertForbidden();
    }

    public function test_resubmission_only_clears_rejection_on_valid_save(): void
    {
        $this->reject();
        $url = route('update-program', 1);
        $this->postJson($url, ['resubmit' => 1])->assertUnprocessable();
        $this->assertSame('Other', Program::find(1)->rejection_reason);
        $data = array_fill_keys(['school_id', 'name', 'length', 'programType', 'programCampus', 'lang_spec_for_program',
            'program_level', 'application_fee', 'application_apply_date', 'tution_fee', 'currency', 'intake', 'year',
            'program_discipline', 'work_experience', 'resubmit'], '1');
        $this->post($url, $data)->assertRedirect(route('manage-program', ['tab' => 'pending']));
        $this->assertDatabaseHas('program', ['is_approved' => 0, 'rejection_reason' => null,
            'rejection_note' => null, 'rejected_by' => null, 'rejected_at' => null]);
    }
}
