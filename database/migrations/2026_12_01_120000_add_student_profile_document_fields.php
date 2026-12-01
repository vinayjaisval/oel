<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('school_attended', function (Blueprint $table) {
            $table->string('board_university')->nullable();
        });

        Schema::table('student_documents', function (Blueprint $table) {
            $table->char('file_hash', 64)->nullable();
            $table->string('doc_label')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('student_documents', function (Blueprint $table) {
            $table->dropColumn(['file_hash', 'doc_label']);
        });

        Schema::table('school_attended', function (Blueprint $table) {
            $table->dropColumn('board_university');
        });
    }
};
