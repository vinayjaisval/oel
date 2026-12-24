<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Student extends Model
{
    use HasFactory;

    protected $table = 'student';

    public function scopeVisibleTo($query, User $user)
    {
        $query->where('student.profile_complete', 1);
        if ($user->hasRole('Administrator')) return $query;

        if ($user->hasRole(['visa', 'Application Punching'])) {
            return $query->where('student.status_threesixty', 1)->whereExists(function ($cases) use ($user) {
                $cases->selectRaw('1')->from('tbl_three_sixtee as journey')
                    ->crossJoin('users as owner')->whereColumn('owner.id', 'student.added_by')
                    ->crossJoin('student_by_agent as lead')->whereColumn('lead.student_user_id', 'student.user_id')
                    ->crossJoin('payments')->whereColumn('payments.customer_email', 'student.email')
                    ->join('payments_link', 'payments_link.fallowp_unique_id', '=', 'payments.fallowp_unique_id')
                    ->whereColumn('journey.sba_id', 'student.id');
                if ($user->hasRole('visa')) {
                    $cases->where('journey.application_punching', 1)->whereNotNull('journey.cource_details');
                } else {
                    $cases->where('payments_link.master_service', 2);
                }
            });
        }

        return $query->where(function ($owners) use ($user) {
            $owners->where('student.added_by', $user->id);
            if ($user->hasRole('agent')) {
                $owners->orWhereIn('student.added_by', User::where('added_by', $user->id)
                    ->where('admin_type', '!=', 'student')->select('id'));
            }
        });}
    public function counsellor()
    {
        return $this->belongsTo(User::class, 'added_by');
    }

    // Both sides project the same normalized ledger key for the workspace.
    public function workspacePayments()
    {
        return $this->hasMany(PaymentsLink::class, 'ledger_email', 'ledger_email');
    }

    public function country()
    {
        return $this->hasOne(Country::class,'id','country_id');
    }

    public function province()
    {
        return $this->hasOne(Province::class,'id', 'province_id');
    }


    protected $guarded =[];
}
