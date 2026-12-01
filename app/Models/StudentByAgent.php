<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Mockery\Matcher\Subset;

class StudentByAgent extends Model
{
    protected $table = 'student_by_agent';
    // protected $fillable = [
    //     'student_user_id', 'added_by_agent_id', 'name', 'email', 'phone_number', 'student_comment', 'lead_status', 'next_calling_date', 'profile_created', 'preferred_country_id', 'interested_in', 'assigned_to', 'zip', 'source', 'father_name', 'caste', 'subject', 'stream', 'province_id', 'school', 'country_id', 'course', 'mail_count',
    //     'sms_count','intake','intake_year'
    // ];
    protected $guarded = [];

    protected static function booted(): void
    {
        static::saving(function (self $lead) {
            if (!$lead->exists || $lead->isDirty('assigned_to')) {
                $lead->forceFill(self::assignmentNotificationStamp());
            }
        });
    }

    public static function assignmentNotificationStamp(): array
    {
        return [
            'notification_assignment_version' => (string) Str::uuid(),
            'notification_assignment_at' => now(),
        ];
    }

    public function lead_status_data()
    {
        return $this->belongsTo(MasterLeadStatus::class, 'lead_status');
    }

    public function country()
    {
        return $this->belongsTo(Country::class, 'country_id');
    }

    public function added_by_user()
    {
        return $this->belongsTo(User::class, 'added_by_agent_id');
    }

    public function assigned_to_user()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function caste_data()
    {
        return $this->belongsTo(Caste::class, 'caste');
    }

    public function state()
    {
        return $this->belongsTo(Province::class, 'province_id');
    }

    public function student_user()
    {
        return $this->belongsTo(User::class, 'student_user_id');
    }

    public function source()
    {
        return $this->belongsTo(Source::class, 'student_user_id');
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class,'subject');
    }

    public function leadStatusQuality()
{
    return $this->hasOne(LeadStatusQuality::class, 'student_id', 'id');
}

    /**
     * Single source of truth for "which leads can $user see", replacing the three
     * near-duplicate role branches previously in LeadsManageCotroller::leadsDashboard(),
     * filterLeads(), and fetch_leads(). Matches filterLeads()'s definition, which is the
     * most complete of the three (see Step-1 report: the old leadsDashboard() total for
     * Digital Marketing omitted the facebook/UK-landing source leads that filterLeads()
     * and the list page always included).
     */
    public function scopeVisibleTo($query, User $user)
    {
        if ($user->hasRole('Administrator')) {
            return $query;
        }

        if ($user->hasRole('agent')) {
            $subAgentIds = \Illuminate\Support\Facades\DB::table('users')
                ->where('added_by', $user->id)
                ->pluck('id')
                ->push($user->id);

            return $query->whereIn('student_by_agent.assigned_to', $subAgentIds);
        }

        if ($user->hasRole('Digital Marketing')) {
            return $query->where(function ($q) use ($user) {
                $q->where('student_by_agent.user_id', $user->id)
                    ->orWhere('student_by_agent.assigned_to', $user->id)
                    ->orWhereIn('student_by_agent.source', ['facebook-leads', 'UK Landing Page - Google Ads']);
            });
        }

        // sub_agent, visa, Application Punching
        return $query->where(function ($q) use ($user) {
            $q->where('student_by_agent.assigned_to', $user->id)->orWhere('student_by_agent.user_id', $user->id);
        });
    }
}

