<?php

namespace App\Http\Controllers;

use App\Models\StudentByAgent;
use App\Models\University;
use App\Models\User;
use App\Models\Student;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class NotificationCenterController extends Controller
{
    public function index()
    {
        $items = $this->feedQuery(auth()->user())->orderByDesc('activity.occurred_at')
            ->orderBy('activity.kind')->orderByDesc('activity.source_id')
            ->simplePaginate(20, ['activity.*', 'receipt.read_at'])
            ->through(fn ($item) => $this->present($item));

        return view('admin.notifications.index', compact('items'));
    }

    public function unread(User $user): int
    {
        return $this->feedQuery($user)->whereNull('receipt.read_at')->count();
    }

    public function feed(Request $request)
    {
        $query = $this->feedQuery($request->user());
        $count = (clone $query)->whereNull('receipt.read_at')->count();
        $kinds = match ($request->query('tab')) {
            'lead' => ['assignment', 'unassigned', 'team', 'followup', 'new-lead'],
            'pay' => ['payment', 'failed', 'bounced', 'student-payment', 'student-failed', 'student-bounced'],
            'doc' => ['document'],
            default => [],
        };
        if ($kinds) $query->whereIn('activity.kind', $kinds);

        $items = $query->when($request->boolean('unread'), fn ($query) => $query->whereNull('receipt.read_at'))
            ->orderByDesc('activity.occurred_at')->orderByDesc('activity.source_id')->orderBy('activity.kind')
            ->select('activity.*', 'receipt.read_at')->simplePaginate($request->boolean('full') ? 20 : 8);

        return response()->json([
            'unread' => $count,
            'more' => $items->hasMorePages(),
            'items' => $items->getCollection()->map(fn ($item) => $this->present($item)),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function readAll(Request $request)
    {
        $user = $request->user();
        $query = $this->feedQuery($user);
        $now = now();
        (clone $query)->select('activity.kind', 'activity.source_id', 'activity.version', 'receipt.read_at')
            ->orderBy('activity.kind')->orderBy('activity.source_id')->orderBy('activity.version')
            ->chunk(250, function ($items) use ($user, $now) {
                $receipts = $items->whereNull('read_at')->map(fn ($item) => [
                    'user_id' => $user->id, 'kind' => $item->kind, 'source_id' => $item->source_id,
                    'version' => $item->version, 'read_at' => $now,
                ])->all();
                DB::table('crm_notification_reads')->insertOrIgnore($receipts);
            });

        return response()->json(['unread' => $query->whereNull('receipt.read_at')->count()]);
    }

    public function open(Request $request, string $kind, int $source, string $version)
    {
        $item = $this->feedQuery($request->user())
            ->where('activity.kind', $kind)->where('activity.source_id', $source)
            ->where('activity.version', $version)->first(['activity.*']);
        abort_unless($item, 404);

        DB::table('crm_notification_reads')->insertOrIgnore([
            'user_id' => $request->user()->id, 'kind' => $kind, 'source_id' => $source,
            'version' => $version, 'read_at' => now(),
        ]);

        $destination = match ($kind) {
            'university' => route('universities.index', ['tab' => 'unapproved']),
            'program-update' => route('updation-program'),
            'university-update' => route('update-university'),
            'new-lead' => route('leads-filter', ['lead_status' => 1]),
            'student-payment', 'student-failed', 'student-bounced' => $request->user()->hasRole('student')
                ? route('student-profile') : route('student-list', ['email' => $item->context]),
            'document' => $request->user()->hasRole('student') ? route('student-edit') : route('student-list'),
            'failed', 'bounced', 'payment' => route('manage-lead', ['id' => $item->record_id, 'tab' => 'payments']),
            'student-app', 'student-status' => route('applied-program'),
            'case-app' => route('student-list', ['view' => 'all', 'student' => $item->record_id, 'tab' => 'applications']),
            'case-queue', 'case-status' => route('student-list', ['view' => 'all', 'student' => $item->record_id]),
            default => route('manage-lead', ['id' => $item->record_id]),
        };

        return $request->expectsJson() ? response()->json(['destination' => $destination]) : redirect()->to($destination);
    }

    private function feedQuery(User $user): Builder
    {
        $activity = $this->selectActivity(DB::table('student_by_agent')->whereRaw('1 = 0'),
            "''", 'id', "''", 'id', 'name', 'created_at');
        $since = now()->subDays(30)->startOfDay()->toDateTimeString();

        if ($user->can('leads_lists.view')) {
            $leads = StudentByAgent::visibleTo($user)->toBase();
            $team = $user->hasRole('agent');
            $admin = $user->hasRole('Administrator');
            $assignments = (clone $leads)->whereNotNull('notification_assignment_version')
                ->where('notification_assignment_at', '>=', $since)
                ->where(function ($query) use ($user, $team, $admin) {
                    $query->where('assigned_to', $user->id);
                    if ($team) {
                        $query->orWhereIn('assigned_to', DB::table('users')->where('added_by', $user->id)->select('id'));
                    }
                    if ($admin) {
                        $query->orWhereNull('assigned_to');
                    }
                });
            $activity->unionAll($this->selectActivity($assignments,
                "CASE WHEN assigned_to IS NULL THEN 'unassigned' WHEN assigned_to = ? THEN 'assignment' ELSE 'team' END",
                'id', 'notification_assignment_version', 'id', 'name', 'notification_assignment_at', [$user->id]));

            // Existing leads may predate the assignment version column.
            $legacy = (clone $leads)->whereNull('notification_assignment_version')
                ->where('lead_status', 1)->whereDate('updated_at', '<=', today());
            $activity->unionAll($this->selectActivity($legacy, "'new-lead'", 'id',
                "COALESCE(assigned_to, 0)", 'id', 'name', 'updated_at'));

            $failed = (clone $leads)->join('payments_link as link', 'link.user_id', '=', 'student_by_agent.id')
                ->whereColumn('link.email', 'student_by_agent.email')
                ->whereIn('link.link_status', ['failed', 'bounced'])
                ->whereRaw('COALESCE(link.updated_at, link.created_at) >= ?', [$since]);
            $activity->unionAll($this->selectActivity($failed, 'link.link_status', 'link.id',
                'COALESCE(link.updated_at, link.created_at)', 'student_by_agent.id', 'student_by_agent.name',
                'COALESCE(link.updated_at, link.created_at)'));

            $followUps = (clone $leads)
                ->join('user_follow_up as followup', 'followup.student_id', '=', 'student_by_agent.id')
                ->where('followup.user_id', $user->id)
                ->whereColumn('followup.next_calling_date', 'student_by_agent.next_calling_date')
                ->whereBetween('followup.next_calling_date', [$since, now()->endOfDay()->toDateTimeString()])
                ->whereNotExists(function ($query) {
                    $query->selectRaw('1')->from('user_follow_up as newer')
                        ->whereColumn('newer.student_id', 'followup.student_id')->whereColumn('newer.id', '>', 'followup.id');
                });
            $activity->unionAll($this->selectActivity($followUps, "'followup'", 'followup.id',
                'followup.next_calling_date', 'student_by_agent.id', 'student_by_agent.name', 'followup.next_calling_date'));

            $payments = (clone $leads)
                ->join('payments_link as link', 'link.user_id', '=', 'student_by_agent.id')
                ->join('payments as payment', 'payment.fallowp_unique_id', '=', 'link.fallowp_unique_id')
                ->whereColumn('link.email', 'student_by_agent.email')
                ->where('payment.payment_status', 'success')
                ->where('payment.created_at', '>=', $since)
                ->groupBy('link.id', 'student_by_agent.id', 'student_by_agent.name');
            $activity->unionAll($this->selectActivity($payments, "'payment'", 'link.id', "'1'",
                'student_by_agent.id', 'student_by_agent.name', 'MIN(payment.created_at)'));
        }

        foreach ([
            ['program', 'program-update', 'manage_program.manage_program_view'],
            ['universities', 'university-update', 'updation_manage_university.updation_manage_university_view'],
        ] as [$table, $kind, $permission]) {
            if (!$user->can($permission) || $user->hasRole(['agent', 'student'])) continue;
            $stale = DB::table($table)->whereDate('updated_at', '<', now()->subMonths(3));
            if (!$user->hasRole(['Administrator', 'Data oprator', 'data operator', 'Sub Data-Operator'])) {
                $stale->where('user_id', $user->id);
            }
            // Keep maintenance counts as two alerts instead of thousands of individual receipts.
            $summary = $stale->selectRaw('COUNT(*) AS total, MAX(updated_at) AS latest')->havingRaw('COUNT(*) > 0');
            $activity->unionAll($this->selectActivity(DB::query()->fromSub($summary, 'maintenance'),
                '?', '0', "CONCAT(total, '-', latest)", '0', 'total', 'latest', [$kind]));
        }

        if ($user->can('un_approve_university.un_approve_university_view')) {
            $universities = University::query()->toBase()->where('is_draft', 0)->where('created_at', '>=', $since)
                ->where(fn ($query) => $query->whereNull('is_approved')->orWhere('is_approved', 0))
                ->when(!$user->hasRole(['Administrator', 'Data oprator', 'Sub Data-Operator']),
                    fn ($query) => $query->where('user_id', $user->id));
            $activity->unionAll($this->selectActivity($universities, "'university'", 'id', "'1'", 'id', 'university_name', 'created_at'));
        }

        if ($user->hasRole('student')) {
            $studentIds = DB::table('student')->where('user_id', $user->id)->select('user_id');
            $activity->unionAll($this->applications($studentIds, 'student-app', $since));
            if ($user->can('application_status.view')) {
                $activity->unionAll($this->applicationUpdates($studentIds, 'student-status', $since));
            }
        } elseif ($user->can('student.view')) {
            $studentIds = Student::visibleTo($user)->select('student.user_id')->toBase();
            if ($user->hasRole(['Application Punching', 'visa']) && !$user->hasRole('Administrator')) {
                $activity->unionAll($this->applications($studentIds, 'case-queue', $since));
            } elseif ($user->can('application.view')) {
                $activity->unionAll($this->applications($studentIds, 'case-app', $since));
            }
            if ($user->can('application_status.view')) {
                $activity->unionAll($this->applicationUpdates($studentIds, 'case-status', $since));
            }
        }

        if (isset($studentIds)) {
            // Student payment links use a user ID. Lead payment links use a lead ID.
            $links = DB::table('payments_link as link')->join('student as owner', 'owner.user_id', '=', 'link.user_id')
                ->whereColumn('owner.email', 'link.email')->whereIn('owner.user_id', $studentIds);
            if (isset($leads)) {
                $links->addWhereExistsQuery((clone $leads)->whereColumn('student_by_agent.id', 'link.user_id')
                    ->whereColumn('student_by_agent.email', 'link.email')->selectRaw('1'), 'and', true);
            }
            $failed = (clone $links)->whereIn('link.link_status', ['failed', 'bounced'])
                ->whereRaw('COALESCE(link.updated_at, link.created_at) >= ?', [$since]);
            $activity->unionAll($this->selectActivity($failed,
                "CASE WHEN link.link_status = 'failed' THEN 'student-failed' ELSE 'student-bounced' END",
                'link.id', 'COALESCE(link.updated_at, link.created_at)', 'owner.user_id', 'owner.email',
                'COALESCE(link.updated_at, link.created_at)'));
            $paid = $links->join('payments as payment', 'payment.fallowp_unique_id', '=', 'link.fallowp_unique_id')
                ->where('payment.payment_status', 'success')->where('payment.created_at', '>=', $since)
                ->groupBy('link.id', 'owner.user_id', 'owner.email');
            $activity->unionAll($this->selectActivity($paid, "'student-payment'", 'link.id', "'1'",
                'owner.user_id', 'owner.email', 'MIN(payment.created_at)'));

            $documents = DB::table('student_documents as doc')->join('users', 'users.id', '=', 'doc.student_id')
                ->whereIn('doc.student_id', $studentIds)->whereRaw('COALESCE(doc.updated_at, doc.created_at) >= ?', [$since]);
            $activity->unionAll($this->selectActivity($documents, "'document'", 'doc.id',
                'COALESCE(doc.updated_at, doc.created_at)', 'doc.student_id', 'users.name', 'COALESCE(doc.updated_at, doc.created_at)'));
        }

        return DB::query()->fromSub($activity, 'activity')
            ->leftJoin('crm_notification_reads as receipt', function ($join) use ($user) {
                $join->on('receipt.kind', '=', 'activity.kind')
                    ->on('receipt.source_id', '=', 'activity.source_id')
                    ->on('receipt.version', '=', 'activity.version')
                    ->where('receipt.user_id', '=', $user->id);
            });
    }

    private function applications(Builder $studentIds, string $kind, string $since): Builder
    {
        $applications = DB::table('payments_link')
            ->join('users', 'users.id', '=', 'payments_link.user_id')
            ->whereIn('payments_link.user_id', $studentIds)
            ->whereIn('payments_link.payment_type_remarks', ['applied_program', 'applied_program_pay_later'])
            ->where('payments_link.created_at', '>=', $since)
            // The applications list needs the matching lead and payment details. The feed only needs eligibility.
            ->whereExists(function ($query) {
                $query->selectRaw('1')->from('student_by_agent')
                    ->whereColumn('student_by_agent.email', 'payments_link.email');
            })
            ->groupBy('payments_link.user_id', 'payments_link.program_id')
            ->selectRaw('MAX(payments_link.id) as id, payments_link.user_id, MAX(users.name) as name, MAX(payments_link.created_at) as created_at');

        return $this->selectActivity(DB::query()->fromSub($applications, 'application'),
            '?', 'application.id', "'1'", 'application.user_id', 'application.name', 'application.created_at', [$kind]);
    }

    private function applicationUpdates(Builder $studentIds, string $kind, string $since): Builder
    {
        $updates = DB::table('tbl_three_sixtee as journey')
            ->join('student', 'student.id', '=', 'journey.sba_id')
            ->join('users', 'users.id', '=', 'student.user_id')
            ->whereIn('student.user_id', $studentIds)
            ->whereNotNull('journey.notification_application_version')
            ->where('journey.notification_application_at', '>=', $since)
            ->whereNotExists(function ($query) {
                $query->selectRaw('1')->from('tbl_three_sixtee as newer')
                    ->whereColumn('newer.sba_id', 'journey.sba_id')->whereColumn('newer.id', '>', 'journey.id');
            });
        return $this->selectActivity($updates, '?', 'journey.id', 'journey.notification_application_version',
            'student.user_id', 'users.name', 'journey.notification_application_at', [$kind]);
    }

    private function selectActivity(
        Builder $query,
        string $kind,
        string $source,
        string $version,
        string $record,
        string $context,
        string $occurred,
        array $bindings = []
    ): Builder {
        if (in_array($query->getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            // Legacy tables use different character sets and collations. Match the read receipt keys.
            $normalize = fn (string $expression) => "CONVERT(($expression) USING utf8mb4) COLLATE utf8mb4_unicode_ci";
            [$kind, $version, $context] = array_map($normalize, [$kind, $version, $context]);
        }

        return $query->selectRaw("$kind as kind, $source as source_id, $version as version,
            $record as record_id, $context as context, $occurred as occurred_at", $bindings);
    }

    private function present(object $item): array
    {
        $time = Carbon::parse($item->occurred_at);
        [$title, $action, $icon] = match ($item->kind) {
            'program-update' => ['Programs needing updates', 'Open programs', 'layers'],
            'university-update' => ['Universities needing updates', 'Open universities', 'uni'],
            'document' => ['Document uploaded', 'Open documents', 'file'],
            'student-failed', 'failed' => ['Payment link failed', 'Open lead', 'wallet'],
            'student-bounced', 'bounced' => ['Payment link bounced', 'Open lead', 'wallet'],
            'new-lead' => ['New lead', 'Open leads', 'leads'],
            'unassigned' => ['New lead to assign', 'Open lead', 'user-plus'],
            'assignment' => ['Lead assigned to you', 'Open lead', 'user'],
            'team' => ['Lead assigned to your team', 'Open lead', 'users'],
            'followup' => [$time->isToday() ? 'Follow-up due today' : 'Follow-up overdue', 'Open lead', 'calendar-days'],
            'student-payment', 'payment' => ['Payment recorded', 'View payment', 'credit-card'],
            'university' => ['University needs review', 'Open review queue', 'building-columns'],
            'student-app' => ['Application submitted', 'View applications', 'file-lines'],
            'case-app' => ['New application submitted', 'Open case', 'file-lines'],
            'case-queue' => ['Application in your case queue', 'Open case', 'file-lines'],
            'student-status' => ['Application status updated', 'View applications', 'file-lines'],
            'case-status' => ['Application status updated', 'Open case', 'file-lines'],
        };

        return [
            'kind' => $item->kind, 'title' => $title, 'context' => $item->context, 'action' => $action, 'icon' => $icon,
            'timestamp' => $time->toIso8601String(),
            'time_label' => $time->isToday() ? $time->format('g:i A') : $time->format('M j, Y, g:i A'),
            'group' => $time->isToday() ? 'Today' : 'Earlier', 'unread' => $item->read_at === null,
            'url' => route('notification-center.open', [
                'kind' => $item->kind, 'source' => $item->source_id, 'version' => $item->version,
            ]),
        ];
    }
}
