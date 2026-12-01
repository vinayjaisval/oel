<?php

namespace App\Console\Commands;

use App\Support\StudentDocumentFile;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ListMissingStudentDocuments extends Command
{
    protected $signature = 'student-documents:list-missing';
    protected $description = 'List student document rows without a file in public/imagesapi';

    public function handle(): int
    {
        $count = 0;
        foreach (DB::table('student_documents')->select('id', 'image_url')->lazyById() as $document) {
            if (StudentDocumentFile::path($document->image_url) === null) {
                $this->line((string) $document->id);
                $count++;
            }
        }

        $this->info("Missing student documents: {$count}");

        return self::SUCCESS;
    }
}
