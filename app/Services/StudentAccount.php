<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\StudentByAgent;
use Illuminate\Support\Collection;

class StudentAccount
{
    public const DUE_SQL = "COALESCE(pl.panding,0) > 0 OR COALESCE(payments.payment_status,'') NOT IN ('success','captured','free')";

    public static function payments(StudentByAgent $student): Collection
    {
        // Legacy payments use either the lead ID or the linked user ID. Email alone is shared by some leads.
        $ids = array_filter([$student->id, $student->student_user_id]);
        $rows = Payment::query()
            ->where('payments.customer_email', $student->email)
            ->whereIn('payments.user_id', $ids)
            ->leftJoin('payments_link as pl', function ($join) {
                $join->on('pl.fallowp_unique_id','=','payments.fallowp_unique_id')
                    ->on('pl.email','=','payments.customer_email');
            })
            ->leftJoin('master_service as ms','ms.id','=','pl.master_service')
            ->select('payments.id','payments.payment_status','payments.payment_id','payments.payment_method',
                'payments.amount','payments.created_at','pl.id as link_id','pl.master_service','pl.sub_service',
                'pl.discount','pl.panding','pl.razorpay_payment_id','pl.payment_mode','pl.amount as link_amount')
            ->selectRaw("COALESCE(ms.name, NULLIF(payments.product_name,''), 'Student service') AS service")
            ->selectRaw('('.self::DUE_SQL.') AS is_due')
            ->selectRaw("ROW_NUMBER() OVER (PARTITION BY pl.id ORDER BY CASE WHEN payments.payment_status='success' THEN 0 ELSE 1 END, payments.id DESC) AS attempt")
            ->selectRaw("MAX(CASE WHEN payments.payment_status='success' THEN 1 ELSE 0 END) OVER (PARTITION BY pl.id) AS successful");

        // Count each successful link once for collections. The dashboard sums pending over its joined rows.
        return Payment::query()->fromSub($rows, 'ledger')->select('ledger.*')
            ->selectRaw('SUM(CASE WHEN successful=1 AND attempt=1 AND master_service BETWEEN 1 AND 8 THEN COALESCE(link_amount,0) ELSE 0 END) OVER () AS total_paid')
            ->selectRaw('SUM(CASE WHEN successful=1 THEN COALESCE(panding,0) ELSE 0 END) OVER () AS total_due')
            ->orderByDesc('created_at')->orderByDesc('id')->get();
    }
}
