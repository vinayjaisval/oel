<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('student_by_agent', function (Blueprint $table) {
            $table->uuid('notification_assignment_version')->nullable();
            $table->timestamp('notification_assignment_at')->nullable()->index();
        });

        Schema::table('tbl_three_sixtee', function (Blueprint $table) {
            $table->uuid('notification_application_version')->nullable();
            $table->timestamp('notification_application_at')->nullable()->index();
        });

        Schema::create('crm_notification_reads', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id');
            $table->string('kind', 24);
            $table->unsignedBigInteger('source_id');
            $table->string('version', 40);
            $table->timestamp('read_at');
            $table->primary(['user_id', 'kind', 'source_id', 'version'], 'crm_notification_reads_pk');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_notification_reads');
        Schema::table('tbl_three_sixtee', function (Blueprint $table) {
            $table->dropIndex(['notification_application_at']);
            $table->dropColumn(['notification_application_version', 'notification_application_at']);
        });
        Schema::table('student_by_agent', function (Blueprint $table) {
            $table->dropIndex(['notification_assignment_at']);
            $table->dropColumn(['notification_assignment_version', 'notification_assignment_at']);
        });
    }
};
