<?php

namespace Tests\Unit;

use App\Support\StudentDocumentUploads;
use App\Support\StudentJourney;
use App\Support\StudentProfileCompletion;
use PHPUnit\Framework\TestCase;

final class StudentPortalProgressTest extends TestCase
{
    public function test_completion_uses_saved_answers_and_legacy_certificate_types(): void
    {
        $student = (object) [
            'first_name' => 'Test', 'last_name' => 'Student', 'email' => 'student@example.test',
            'gender' => 'Other', 'dob' => '2000-01-01', 'country_id' => 1, 'city' => 'City', 'zip' => '12345',
            'work_experience' => 0, 'ever_refused_visa' => 'No', 'has_visa' => 'No',
        ];
        $history = (object) ['education_level_id' => 4, 'program_sub_level' => '13'];
        $school = ['name' => 'School', 'board_university' => 'Board', 'attended_from' => '2015-01-01',
            'attended_to' => '2019-01-01', 'grading_scheme_id' => 1, 'grading_average' => 0];
        $schools = collect([(object) ($school + ['documents' => 73]), (object) ($school + ['documents' => 6])]);
        $documents = collect(['passport', 'moi', 'statement_of_purpose', '73', '6'])
            ->map(fn ($type) => (object) ['document_type' => $type]);
        $service = new StudentProfileCompletion;
        $cards = StudentDocumentUploads::CERTIFICATES;

        $this->assertSame(100, $service->calculate($student, $history, $schools, $documents, true, $cards)['percent']);
        $partial = $service->calculate($student, $history, $schools, $documents->slice(0, -1), true, $cards);
        $this->assertSame(['Class 12'], $partial['missingCertificates']);
        $this->assertSame([10 => true, 12 => false], $partial['schools']);
        $this->assertFalse($partial['steps']['Education']);
        $this->assertFalse($partial['steps']['Documents']);
        $this->assertSame(67, $partial['percent']);
    }

    public function test_rejected_visa_keeps_all_travel_steps_pending(): void
    {
        $record = (object) [
            'visa_application' => 'Rejected',
            'flight_name' => 'Airline', 'flight_no' => '123', 'flight_dep_date' => '2027-01-01',
            'hostel' => 'Direct', 'portal_password' => 'private',
        ];
        $timeline = StudentJourney::timeline($record, 'Course', 'University');

        $this->assertTrue($timeline['visaRejected']);
        $this->assertSame('Visa status', $timeline['current']);
        $this->assertSame(11, count(array_merge(...array_values($timeline['steps']))));
        $this->assertSame([false, false, false, false], array_column($timeline['steps']['Travel'], 2));
        $this->assertStringNotContainsString('private', json_encode($timeline));
    }
}
