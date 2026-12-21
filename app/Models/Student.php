<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Student extends Model
{
    use HasFactory;

    protected $table = 'student';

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
