<?php

namespace App\Console\Commands;

use App\Support\StudentDocumentFile;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class BackfillStudentDocumentHashes extends Command
{
    protected $signature = 'student-documents:backfill-hashes {--apply : Write SHA-256 hashes for existing files}';
    protected $description = 'Count or hash existing student documents with no file_hash';

    public function handle(): int
    {
        $eligible = $unavailable = $updated = 0;
        $documents = DB::table('student_documents')->whereNull('file_hash');
        foreach ($documents->select('id', 'image_url')->lazyById() as $document) {
            $path = StudentDocumentFile::path($document->image_url);
            $hash = $path === null ? false : hash_file('sha256', $path);
            if ($hash === false) {
                $unavailable++;
                continue;
            }
            $eligible++;
            if ($this->option('apply')) {
                $updated += (clone $documents)->where('id', $document->id)
                    ->where('image_url', $document->image_url)
                    ->update(['file_hash' => $hash]);
            }
        }

        $this->line("Eligible: {$eligible}; unavailable locally: {$unavailable}; updated: {$updated}");

        return self::SUCCESS;
    }
}
