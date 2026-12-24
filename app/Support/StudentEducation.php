<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class StudentEducation
{
    public const PATHS = [
        13 => [4, 'Class 12', ['10', '12']],
        2 => [1, 'Diploma', ['10', 'diploma']],
        3 => [1, 'Diploma', ['10', 'diploma']],
        4 => [1, "Bachelor's", ['10', '12', 'ug']],
        6 => [1, "Bachelor's", ['10', '12', 'ug']],
        5 => [1, "Bachelor's", ['10', '12', 'ug']],
        17 => [1, "Bachelor's", ['10', '12', 'ug']],
        10 => [2, "Master's", ['10', '12', 'ug', 'pg']],
        9 => [2, "Master's", ['10', '12', 'ug', 'pg']],
        7 => [1, "Master's", ['10', '12', 'pg']],
        18 => [2, "Master's", ['10', '12', 'ug', 'pg']],
        11 => [3, 'PhD', ['10', '12', 'ug', 'pg', 'phd']],
    ];

    public function cards(): array
    {
        $lookup = DB::table('documents')->whereIn('name', ['Diploma', 'PhD / Doctorate'])
            ->orderBy('id')->get(['id', 'name', 'program_level_id']);
        $cards = StudentDocumentUploads::CERTIFICATES;
        foreach (['diploma' => 1, 'phd' => 3] as $key => $parent) {
            [$name, , $aliases] = $cards[$key];
            $id = $lookup->first(fn ($row) => $row->name === $aliases[0] && (int) $row->program_level_id === $parent)?->id;
            $cards[$key] = [$name, $id, $id === null ? $aliases : [...$aliases, (string) $id]];
        }
        return $cards;
    }

    public function path(int $sublevel, bool $diplomaInstead, bool $alsoClass12): array
    {
        $keys = self::PATHS[$sublevel][2] ?? [];
        if ($alsoClass12 && in_array($sublevel, [2, 3], true)) {
            return ['10', '12', 'diploma'];
        }
        if ($diplomaInstead && !in_array($sublevel, [2, 3, 13], true)) {
            return array_map(fn ($key) => $key === '12' ? 'diploma' : $key, $keys);
        }
        return $keys;
    }

    public function save(int $studentId, Request $request): void
    {
        $selection = $request->validate([
            'education_level_id' => ['required', 'integer'],
            'program_sub_level' => ['required', 'array', 'size:1'],
            'program_sub_level.0' => ['required', 'integer'],
            'schools' => ['required', 'array'],
        ]);
        $sublevel = (int) $selection['program_sub_level'][0];
        $parent = self::PATHS[$sublevel][0] ?? null;
        if ($parent !== (int) $selection['education_level_id']
            || !DB::table('program_sub_levels')->where(['id' => $sublevel, 'program_id' => $parent])->exists()) {
            throw ValidationException::withMessages(['program_sub_level' => 'Choose your highest education.']);
        }

        $path = $this->path($sublevel, $request->boolean('diploma_instead'), $request->boolean('also_class12'));
        $cards = $this->cards();
        $attributes = [];
        $rules = [];
        foreach ($path as $key) {
            foreach ([
                'name' => 'required|string|max:255',
                'board_university' => 'required|string|max:255',
                'degree_awarded' => in_array($key, ['10', '12'], true) ? 'nullable|string|max:255' : 'required|string|max:255',
                'attended_from' => 'required|date_format:Y-m-d|before_or_equal:today',
                'attended_to' => "required|date_format:Y-m-d|after:schools.{$key}.attended_from|before_or_equal:today",
                'grading_scheme_id' => 'required|integer|exists:grading_scheme,id',
                'max_score' => 'required|numeric|gt:0',
                'grading_average' => "required|numeric|min:0|lte:schools.{$key}.max_score",
                'country_id' => 'nullable|integer|exists:country,id',
                'city' => 'nullable|string|max:255',
                'province_id' => 'nullable|integer|exists:province,id',
                'address' => 'nullable|string|max:1000',
                'postal_zip' => 'nullable|string|max:40',
            ] as $field => $rule) {
                $name = "schools.{$key}.{$field}";
                $rules[$name] = $rule;
                $attributes[$name] = $cards[$key][0].' '.str_replace('_', ' ', $field);
            }
        }
        $data = Validator::make($request->all(), $rules, [], $attributes)->validate()['schools'];

        DB::transaction(function () use ($studentId, $path, $cards, $data, $parent, $sublevel) {
            abort_unless(DB::table('student')->where('id', $studentId)->lockForUpdate()->first(['id']), 404);
            $certificates = DB::table('student_documents')->where('student_id', $studentId)
                ->pluck('document_type')->map(fn ($value) => (string) $value);
            $schools = DB::table('school_attended')->where('student_id', $studentId);
            $existing = $schools->orderBy('id')->get();
            $previousEnd = null;
            $errors = [];
            foreach ($path as $key) {
                [$name, $canonical, $aliases] = $cards[$key];
                $record = $data[$key];
                if ($canonical === null || !$certificates->intersect($aliases)->count()) {
                    $errors["schools.{$key}.certificate"] = "{$name}: upload the certificate before saving.";
                }
                if ($previousEnd !== null && $record['attended_from'] < $previousEnd) {
                    $errors["schools.{$key}.attended_from"] = "{$name}: start after the previous level ended.";
                }
                $previousEnd = $record['attended_to'];
                $matches = $existing->filter(fn ($row) => in_array((string) $row->documents, $aliases, true));
                $target = $matches->first();
                if ($matches->skip(1)->contains(fn ($row) => mb_strtolower(trim($row->name)) === mb_strtolower(trim($record['name'])))) {
                    $errors["schools.{$key}.name"] = "{$name}: a school with this name already exists.";
                }
                if ($errors) continue;
                $record['documents'] = $canonical;
                $record['education_level_id'] = $parent;
                if (array_key_exists('province_id', $record)) {
                    $record['province'] = $record['province_id'];
                    unset($record['province_id']);
                }
                if ($target) {
                    (clone $schools)->where('id', $target->id)->update($record);
                } else {
                    $schools->insert($record + ['student_id' => $studentId]);
                }
            }
            if ($errors) throw ValidationException::withMessages($errors);

            DB::table('education_history')->updateOrInsert(
                ['student_id' => $studentId],
                ['education_level_id' => $parent, 'program_sub_level' => (string) $sublevel],
            );
        });
    }
}
