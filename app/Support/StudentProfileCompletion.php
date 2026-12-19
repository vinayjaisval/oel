<?php

namespace App\Support;

use Illuminate\Support\Collection;

final class StudentProfileCompletion
{
    public function calculate(
        object $student, ?object $history, Collection $schools, Collection $documents,
        bool $hasTests, array $cards
    ): array {
        $types = $documents->pluck('document_type')->map(fn ($type) => (string) $type);
        $schoolByLevel = collect($cards)->map(fn ($card) => $schools->first(
            fn ($school) => in_array((string) ($school->documents ?? ''), $card[2], true)
        ));
        $parent = (int) ($history->education_level_id ?? 0);
        $saved = explode(',', (string) ($history->program_sub_level ?? ''));
        $sublevel = (int) collect($saved)->first(fn ($id) => (StudentEducation::PATHS[$id][0] ?? null) === $parent);
        if (!$sublevel && $parent === 4 && $schoolByLevel['12']) {
            $sublevel = 13;
        }
        $diploma = in_array($sublevel, [2, 3], true);
        $path = (new StudentEducation)->path(
            $sublevel, !$diploma && $schoolByLevel['diploma'] && !$schoolByLevel['12'],
            $diploma && (bool) $schoolByLevel['12']
        );

        $missingCertificates = [];
        $schoolStatus = [];
        $educationComplete = $path !== [];
        foreach ($path as $level) {
            $school = $schoolByLevel[$level];
            $hasCertificate = $types->intersect($cards[$level][2])->isNotEmpty();
            if (!$hasCertificate) {
                $missingCertificates[] = $cards[$level][0];
            }
            $fields = ['name', 'board_university', 'attended_from', 'attended_to', 'grading_scheme_id', 'grading_average'];
            if (!in_array($level, ['10', '12'], true)) {
                $fields[] = 'degree_awarded';
            }
            $schoolStatus[$level] = $hasCertificate && $this->filled($school, $fields);
            $educationComplete = $educationComplete && $schoolStatus[$level];
        }

        $requiredDocuments = [];
        foreach (['passport', 'english_scorecard', 'statement_of_purpose'] as $key) {
            [$label, , $aliases] = StudentDocumentUploads::CATEGORIES[$key];
            $requiredDocuments[$label] = ($key === 'passport' && filled($student->passport_document ?? null))
                || $types->intersect([$key, ...$aliases])->isNotEmpty();
        }
        $steps = [
            'Personal' => $this->filled($student, ['first_name', 'last_name', 'email', 'gender', 'dob', 'country_id', 'city'])
                && ((int) $student->country_id !== 101 || filled($student->zip ?? null))
                && (($student->passport_status ?? null) !== 'I have' || filled($student->passport_number ?? null)),
            'Education' => $educationComplete,
            'Work experience' => in_array((string) ($student->work_experience ?? ''), ['0', '1'], true)
                && (!$student->work_experience || $this->filled($student, ['organization_name', 'position', 'working_from'])),
            'Test scores' => $hasTests,
            'Background' => $this->filled($student, ['ever_refused_visa', 'has_visa'])
                && (!in_array(strtolower((string) $student->ever_refused_visa), ['1', 'yes'], true)
                    || filled($student->visa_details ?? null)),
            'Documents' => !in_array(false, $requiredDocuments, true) && $missingCertificates === [],
        ];

        return [
            'steps' => $steps,
            'schools' => $schoolStatus,
            'percent' => (int) round(count(array_filter($steps)) / count($steps) * 100),
            'missingCertificates' => $missingCertificates,
            'requiredDocuments' => $requiredDocuments,
        ];
    }

    private function filled(?object $record, array $fields): bool
    {
        foreach ($fields as $field) {
            if (blank($record->{$field} ?? null)) {
                return false;
            }
        }

        return true;
    }
}
