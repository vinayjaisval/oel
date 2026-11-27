<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // payments_link's existing columns already declare ~65,248 of MySQL's 65,535-byte
        // row-size ceiling in worst-case varchar width (several pre-existing columns are
        // varchar(2555) for values that are only ever a few characters), leaving ~287
        // bytes of headroom — hence the short explicit lengths below rather than the
        // default varchar(255).
        Schema::table('payments_link', function (Blueprint $table) {
            $table->string('link_status', 12)->nullable()->after('status'); // sent | failed | bounced | paid | expired
            $table->text('link_error')->nullable()->after('link_status'); // TEXT doesn't count toward the row-size cap
            $table->timestamp('link_sent_at')->nullable()->after('link_error');
            $table->string('link_channel', 12)->nullable()->after('link_sent_at'); // email (only channel today)
        });

        // Backfill only: mark existing rows as 'paid' where a matching successful
        // payment already exists. No other existing row is touched.
        DB::table('payments_link')
            ->joinSub(
                DB::table('payments')->where('payment_status', 'success')->select('fallowp_unique_id')->distinct(),
                'paid_links',
                'paid_links.fallowp_unique_id',
                '=',
                'payments_link.fallowp_unique_id'
            )
            ->update(['payments_link.link_status' => 'paid']);
    }

    public function down(): void
    {
        Schema::table('payments_link', function (Blueprint $table) {
            $table->dropColumn(['link_status', 'link_error', 'link_sent_at', 'link_channel']);
        });
    }
};
