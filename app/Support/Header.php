<?php

namespace App\Support;

use App\Http\Controllers\NotificationCenterController;
use App\Models\Booking;
use App\Models\StudentByAgent;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class Header
{
    public static function data(User $user, array $sections): array
    {
        [$section, $title] = StaffSidebar::heading($sections);
        $student = $user->hasRole('student');
        $role = $user->roles->pluck('name')->join(', ');
        $initials = collect(preg_split('/\s+/', trim($user->name)))->take(2)
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->join('');
        $profile = route($student ? 'student-profile' : 'profile.edit');
        if ($user->hasRole('agent') && $id = DB::table('agents')->where('email', $user->email)->value('id')) {
            $profile = route('frenchise-edit', $id);
        }

        $actions = [];
        $meetings = collect();
        $todayLead = 0;
        if (!$student) {
            $meetings = Booking::scheduledToday($user)->orderBy('time')->get(['id', 'name', 'time', 'phone', 'meeting_link']);
            if ($user->hasRole(['Administrator', 'agent', 'sub_agent'])) {
                $todayLead = StudentByAgent::where('lead_status', 1)
                    ->when($user->hasRole('agent'), fn ($q) => $q->visibleTo($user),
                        fn ($q) => $q->whereDate('updated_at', '<=', today()))
                    ->when($user->hasRole('sub_agent'), fn ($q) => $q->where('assigned_to', $user->id))->count();
            }
            foreach ([
                ['add_leads.view', 'admin.create_new_lead', 'leads', 'Add lead'],
                ['student.create', 'leads-filter', 'student', 'Add student'],
                ['student.view', 'student-list', 'wallet', 'Create payment link'],
                ['bulk_upload.view', 'bulk-upload', 'upload', 'Bulk upload leads'],
                ['programs.create', 'add-program', 'layers', 'Add program'],
            ] as [$permission, $route, $icon, $label]) {
                if (!$user->can($permission)) continue;
                if ($route === 'leads-filter' && !$user->can('leads_lists.view')) continue;
                $actions[] = [$icon, $label, route($route)];
            }
        }
        $unread = app(NotificationCenterController::class)->unread($user);

        return compact('user', 'section', 'title', 'student', 'role', 'initials', 'profile',
            'actions', 'meetings', 'unread', 'todayLead');
    }
}
