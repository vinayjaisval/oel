<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class StudentDocumentUploads
{
    public const CATEGORIES = [
        'passport' => ['Passport (front & back)', 1, ['0', 'passport_document']],
        'english_scorecard' => ['English test scorecard / MOI', 1, ['moi']],
        'statement_of_purpose' => ['Statement of purpose', 1, []],
        'cv' => ['CV / Resume', 1, []],
        'letter_of_recommendation' => ['Letters of recommendation', 3, []],
        'work_experience_letter' => ['Work experience letter', 3, []],
        'additional_documents' => ['Other documents', 10, []],
    ];

    public const CERTIFICATES = [
        '10' => ['Class 10', '3', ['3', '7', '11', '73', 'Grade 10th or equivalent', 'Class 10/ Equivalant']],
        '12' => ['Class 12', '14', ['2', '6', '10', '14', 'Grade 12th or equivalent', 'Class 12/ Equivalent']],
        'ug' => ["Bachelor's", '1', ['1', '5', '9', 'Undergraduate']],
        'pg' => ["Master's", '4', ['4', '8', 'Post Graduate']],
        'diploma' => ['Diploma', null, ['Diploma']],
        'phd' => ['PhD', null, ['PhD / Doctorate']],
    ];

    public const LEGACY_TYPES = [
        'provisional_final_degree', 'consolidated_marksheets', 'application_form',
        'online_submission_confirmation', 'portfolio', 'power_of_attorney',
    ];

    private const EXTENSIONS = [
        'application/pdf' => ['pdf'],
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/png' => ['png'],
    ];

    public function upload(int $studentId, Request $request): void
    {
        $data = $request->validate([
            'visa_document_type' => ['required', 'string', 'max:255'],
            'document' => ['required', 'array', 'min:1', 'max:10'],
            'document.*' => ['required', 'file', 'max:5120'],
            'doc_label' => ['nullable', 'string', 'max:255'],
        ]);

        $type = $data['visa_document_type'];
        [$type, $title, $limit, $aliases] = $this->category($type);
        $isOther = $type === 'additional_documents';
        $label = $isOther ? trim($data['doc_label'] ?? '') : null;
        if ($isOther && $label === '') {
            throw ValidationException::withMessages(['doc_label' => 'Enter a document name first.']);
        }
        $files = $request->file('document');
        if (count($files) > ($isOther ? 1 : $limit)) {
            throw ValidationException::withMessages(['document' => 'Choose fewer files for this document type.']);
        }

        $hashes = [];
        foreach ($files as $index => $file) {
            $path = $file->getRealPath();
            $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
            $extension = strtolower($file->getClientOriginalExtension());
            if (!$file->getSize() || !in_array($extension, self::EXTENSIONS[$mime] ?? [], true)) {
                throw ValidationException::withMessages(["document.{$index}" => 'Choose a non-empty PDF, JPG or PNG file.']);
            }
            $hash = hash_file('sha256', $path);
            if (isset($hashes[$hash])) {
                throw ValidationException::withMessages(["document.{$index}" => 'This file was selected twice.']);
            }
            $hashes[$hash] = [$file, $extension];
        }

        $created = [];
        try {
            $replaced = DB::transaction(function () use ($studentId, $type, $title, $limit, $aliases, $label, $hashes, &$created) {
                abort_unless(DB::table('student')->where('id', $studentId)->lockForUpdate()->first(['id']), 404);
                $documents = DB::table('student_documents')->where('student_id', $studentId);
                $rows = $documents->get();
                $matching = $rows->filter(fn ($row) => in_array((string) $row->document_type, $aliases, true));
                foreach ($rows as $row) {
                    $hash = $row->file_hash;
                    if (!$hash && ($path = StudentDocumentFile::path($row->image_url))) {
                        $hash = hash_file('sha256', $path);
                    }
                    if ($hash && isset($hashes[$hash])) {
                        $under = $row->doc_label ?: $this->describe((string) $row->document_type);
                        throw ValidationException::withMessages(['document' => "This file is already uploaded under {$under}."]);
                    }
                }
                if ($label !== null && $matching->contains(fn ($row) => $row->doc_label && mb_strtolower($row->doc_label) === mb_strtolower($label))) {
                    throw ValidationException::withMessages(['doc_label' => 'A document with this name is already uploaded.']);
                }
                if ($limit > 1 && $matching->count() + count($hashes) > $limit) {
                    throw ValidationException::withMessages(['document' => "{$title} allows up to {$limit} files."]);
                }

                foreach ($hashes as $hash => [$file, $extension]) {
                    $name = Str::uuid().'.'.$extension;
                    $file->move(public_path('imagesapi'), $name);
                    $created[] = public_path('imagesapi/'.$name);
                    $documents->insert([
                        'student_id' => $studentId,
                        'document_type' => $type,
                        'image_url' => 'imagesapi/'.$name,
                        'file_type' => $name,
                        'file_client_name' => $name,
                        'image_name' => $file->getClientOriginalName(),
                        'file_hash' => $hash,
                        'doc_label' => $label,
                    ]);
                }
                if ($limit === 1 && $matching->isNotEmpty()) {
                    $documents->whereIn('id', $matching->pluck('id'))->delete();
                    return $matching->pluck('image_url')->all();
                }
                return [];
            });
        } catch (Throwable $exception) {
            foreach ($created as $path) {
                if (is_file($path)) unlink($path);
            }
            throw $exception;
        }

        foreach ($replaced as $storedPath) {
            $path = StudentDocumentFile::path($storedPath);
            if ($path && !DB::table('student_documents')->where('image_url', $storedPath)->exists()) {
                unlink($path);
            }
        }
    }

    public function describe(string $type): string
    {
        try {
            return $this->category($type)[1];
        } catch (ValidationException $exception) {
            return $type ?: 'Documents';
        }
    }

    private function category(string $type): array
    {
        foreach (self::CATEGORIES as $key => [$name, $limit, $aliases]) {
            $values = [$key, ...$aliases];
            if (in_array($type, $values, true)) {
                return [$key, $name, $limit, $values];
            }
        }

        foreach (self::CERTIFICATES as [$name, $canonical, $aliases]) {
            if ($canonical === null) {
                $canonical = DB::table('documents')->where('name', $aliases[0])
                    ->where('program_level_id', $name === 'Diploma' ? 1 : 3)->orderBy('id')->value('id');
                if ($canonical !== null) $aliases[] = (string) $canonical;
            }
            if (in_array($type, $aliases, true) && $canonical !== null) {
                return [(string) $canonical, "{$name} certificate", 1, $aliases];
            }
        }

        $lookup = ctype_digit($type) ? DB::table('documents')->where('id', $type)->value('name') : null;
        if ($lookup !== null) {
            return [$type, $lookup, 10, [$type, $lookup]];
        }

        if (in_array($type, self::LEGACY_TYPES, true)) {
            return [$type, ucfirst(str_replace('_', ' ', $type)), 10, [$type]];
        }

        throw ValidationException::withMessages(['visa_document_type' => 'Choose an available document type.']);
    }
}
