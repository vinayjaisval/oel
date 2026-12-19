<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * MySQL ALTER TABLE statements are not transactional, so this must be safe to
     * resume if an earlier run partially committed (see payments_link.fallowp_unique_id:
     * its varchar(2067) column is too wide for a plain index, needs a key-length prefix).
     */
    private function hasIndex(string $table, string $indexName): bool
    {
        return collect(DB::select("SHOW INDEX FROM `{$table}`"))
            ->pluck('Key_name')
            ->contains($indexName);
    }

    public function up(): void
    {
        $plain = [
            'student_by_agent' => ['lead_status', 'next_calling_date', 'assigned_to', 'source', 'created_at', 'email', 'phone_number', 'student_user_id'],
            'user_follow_up' => ['student_id', 'created_at'],
            'payments_link' => ['email', 'token'],
        ];

        foreach ($plain as $table => $columns) {
            foreach ($columns as $column) {
                $indexName = "{$table}_{$column}_index";
                if ($this->hasIndex($table, $indexName)) {
                    continue;
                }
                Schema::table($table, function (Blueprint $t) use ($column) {
                    $t->index($column);
                });
            }
        }

        // fallowp_unique_id is varchar(2067) — over MySQL's 3072-byte key limit under
        // utf8mb4 (2067 * 4 bytes). Real values are uniqid()+10 hex chars, max 23 chars
        // today, so a 191-char prefix index (the standard Laravel convention) is exact
        // for every equality lookup this column is ever used with.
        $fallowpIndex = 'payments_link_fallowp_unique_id_index';
        if (!$this->hasIndex('payments_link', $fallowpIndex)) {
            DB::statement("ALTER TABLE `payments_link` ADD INDEX `{$fallowpIndex}` (`fallowp_unique_id`(191))");
        }
    }

    public function down(): void
    {
        Schema::table('student_by_agent', function (Blueprint $table) {
            $table->dropIndex(['lead_status']);
            $table->dropIndex(['next_calling_date']);
            $table->dropIndex(['assigned_to']);
            $table->dropIndex(['source']);
            $table->dropIndex(['created_at']);
            $table->dropIndex(['email']);
            $table->dropIndex(['phone_number']);
            $table->dropIndex(['student_user_id']);
        });

        Schema::table('user_follow_up', function (Blueprint $table) {
            $table->dropIndex(['student_id']);
            $table->dropIndex(['created_at']);
        });

        Schema::table('payments_link', function (Blueprint $table) {
            $table->dropIndex(['email']);
            $table->dropIndex(['token']);
            $table->dropIndex('payments_link_fallowp_unique_id_index');
        });
    }
};
