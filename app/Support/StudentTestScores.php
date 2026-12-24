<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StudentTestScores
{
    public function validateEnglish(Request $request, int $studentId, ?object $previous): void
    {
        $suffix = $previous ? '_edit' : '';
        $type = $previous->type ?? $request->input('type');
        $waiver = $request->boolean('ielts_waiver'.$suffix);
        $received = $request->boolean('eng_prof_level_result'.$suffix);
        $date = 'exam_date'.$suffix;
        $rules = ['eng_prof_level_result'.$suffix => 'required_without:ielts_waiver'.$suffix.'|nullable|boolean'];
        if ($waiver) {
            if (!$request->boolean('english_marks_check') && !$request->boolean('moi')) {
                throw ValidationException::withMessages(['moi' => 'Choose English marks or medium of instruction.']);
            }
            $rules['english_marks'] = 'required_if:english_marks_check,1|nullable|numeric|between:0,100';
        } else {
            if (!$previous) $rules['type'] = 'required|string|exists:eng_proficiency_levels,name';
            $rules[$date] = 'required|date_format:Y-m-d';
            if ($received) {
                $exam = strtoupper((string) $type);
                $range = match (true) {
                    $exam === 'IELTS' => [0, 9, 0, 9, true],
                    $exam === 'PTE' => [10, 90, 10, 90, true],
                    $exam === 'DET' => [10, 160, 10, 160, false],
                    str_starts_with($exam, 'TOEFL') && !str_contains($exam, 'PBT') => [0, 30, 0, 120, true],
                    default => [0, null, 0, null, false],
                };
                if ($range[4]) {
                    foreach (['listening_score', 'reading_score', 'writing_score', 'speaking_score'] as $key) {
                        $rules[$key.$suffix] = "required|numeric|between:{$range[0]},{$range[1]}";
                        if ($exam === 'IELTS') $rules[$key.$suffix] .= '|multiple_of:0.5';
                    }
                }
                $rules['total_score'.$suffix] = $range[3] === null ? 'required|numeric|min:0' : "required|numeric|between:{$range[2]},{$range[3]}";
                if ($exam === 'IELTS') $rules['total_score'.$suffix] .= '|multiple_of:0.5';
            }
        }
        $request->validate($rules);

        if ($type && $request->filled($date) && DB::table('test_scores')->where('student_id', $studentId)
            ->where('type', $type)->where('exam_date', $request->input($date))
            ->when($previous, fn ($query) => $query->where('id', '!=', $previous->id))->exists()) {
            throw ValidationException::withMessages([$date => 'This exam is already listed for that date.']);
        }
    }

    public function validateAdditional(Request $request, string $receivedField, string $exam, int $studentId, ?int $currentId): void
    {
        $rules = [$receivedField => 'required|boolean', 'date_of_exam' => 'required|date_format:Y-m-d'];
        if ($request->boolean($receivedField)) {
            foreach (['verbal_score', 'quantitative_score', 'total_score'] as $field) {
                $range = $exam === 'GRE'
                    ? ($field === 'total_score' ? '260,340' : '130,170')
                    : ($field === 'total_score' ? '205,805' : '60,90');
                $rules[$field] = "required|numeric|between:{$range}";
            }
        }
        $request->validate($rules);
        if (DB::table('additional_qualification')->where('student_id', $studentId)->where('type', $exam)
            ->where('date_of_exam', $request->input('date_of_exam'))
            ->when($currentId, fn ($query) => $query->where('id', '!=', $currentId))->exists()) {
            throw ValidationException::withMessages(['date_of_exam' => 'This exam is already listed for that date.']);
        }
    }
}
