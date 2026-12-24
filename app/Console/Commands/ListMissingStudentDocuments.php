<?php

namespace App\Console\Commands;

use App\Support\StudentDocumentFile;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class ListMissingStudentDocuments extends Command
{
    protected $signature = 'student-documents:list-missing {--live-urls : Print document IDs and public HTTP statuses}';
    protected $description = 'List student document rows without a file in public/imagesapi';

    public function handle(): int
    {
        if ($this->option('live-urls')) {
            return $this->checkPublicUrls();
        }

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

    private function checkPublicUrls(): int
    {
        $client = Http::connectTimeout(5)->timeout(10)->withoutRedirecting();

        foreach (DB::table('student_documents')->select('id', 'image_url')->lazyById() as $document) {
            $url = StudentDocumentFile::publicUrl($document->image_url);
            $status = 0;
            if ($url !== null) {
                try {
                    $status = $client->head($url)->status();
                } catch (ConnectionException $exception) {
                    // Zero means the request produced no HTTP status.
                }
            }
            $this->line("{$document->id} {$status}");
        }

        return self::SUCCESS;
    }
}
