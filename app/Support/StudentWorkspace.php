<?php

namespace App\Support;

use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class StudentWorkspace
{
    public const STAGES = [
        'all' => 'All', 'incomplete' => 'Profile incomplete', 'ready' => 'Ready for OEL 360',
        'progress' => 'In progress', 'visa' => 'Visa stage', 'done' => 'Completed',
    ];

    public const COLORS = [
        'incomplete' => 'p-warn', 'ready' => 'p-navy', 'progress' => 'p-grey', 'visa' => 'p-info',
        'done' => 'p-ok', 'paid' => 'p-ok', 'part' => 'p-warn', 'due' => 'p-bad', 'none' => 'p-grey',
    ];

    public const PAYMENTS = ['paid' => 'Paid', 'part' => 'Part paid', 'due' => 'Due', 'none' => 'No payments'];

    public static function label(string $stage, int $steps): string
    {
        $next = ['Universities', 'Courses', 'Application status', 'Offer details', 'Fees'];
        if ($stage === 'progress' || $stage === 'visa') {
            return 'Step '.($steps + 1).'/11 · '.($next[$steps] ?? 'Visa');
        }
        return self::STAGES[$stage];
    }

    private $base;
    private string $order;
    private string $view;

    public function __construct(private Request $filters, private $scope)
    {
        $filters->validate([
            'view' => 'nullable|in:'.implode(',', array_keys(self::STAGES)),
            'q' => 'nullable|string|max:255', 'pay' => 'nullable|in:paid,part,due,none',
            'cns' => 'nullable|integer', 'sort' => 'nullable|in:new,name,progress',
            'size' => 'nullable|in:25,50,100', 'page' => 'nullable|integer|min:1',
        ]);
        $this->view = $filters->input('view') ?: 'all';
        $this->order = match ($filters->input('sort')) {
            'name' => 'first_name, last_name, id',
            'progress' => 'steps DESC, updated_at DESC, id DESC',
            default => 'updated_at DESC, id DESC',
        };
        $this->base = $this->build();
    }

    private function build()
    {
        $latest = DB::table('tbl_three_sixtee')->selectRaw('sba_id, MAX(id) AS latest_id')->groupBy('sba_id');
        $ledger = DB::table('payments_link')->whereNotNull('master_service')
            ->selectRaw("LOWER(TRIM(email)) AS ledger_email,
                SUM(CASE WHEN payment_type_remarks = 'applied_program_pay_later' THEN amount ELSE 0 END) AS due_total,
                SUM(CASE WHEN payment_type_remarks = 'applied_program_pay_later' THEN 0 ELSE amount END) AS paid_total")
            ->groupByRaw('LOWER(TRIM(email))');

        // Progress follows the journey rail: stop at the first unfinished step.
        $steps = 'CASE WHEN COALESCE(s.profile_complete, 0) = 0 THEN 0 ';
        foreach (['college', 'courses', 'application', 'cource_details', 'fee_amount', 'visa_apply_date',
            'visa_application', 'flight_no', 'hand_holding', 'hostel'] as $i => $field) {
            $missing = $field === 'visa_application'
                ? "COALESCE(j.visa_application, '') <> 'Accepted'"
                : "NULLIF(TRIM(j.$field), '') IS NULL";
            $steps .= "WHEN $missing THEN $i ";
        }
        $query = DB::table('student as s')->whereIn('s.user_id', clone $this->scope)
            ->leftJoinSub($latest, 'last_step', 'last_step.sba_id', '=', 's.id')
            ->leftJoin('tbl_three_sixtee as j', 'j.id', '=', 'last_step.latest_id')
            ->leftJoinSub($ledger, 'ledger', 'ledger.ledger_email', '=', DB::raw("NULLIF(LOWER(TRIM(s.email)), '')"))
            ->select('s.id', 's.user_id', 's.first_name', 's.last_name', 's.email', 's.phone_number',
                's.profile_complete', 's.status_threesixty', 's.added_by', 's.updated_at', 'ledger.ledger_email')
            ->selectRaw($steps.'ELSE 10 END AS steps')
            ->selectRaw("CASE WHEN paid_total > 0 AND due_total > 0 THEN 'part' WHEN paid_total > 0 THEN 'paid'
                WHEN due_total > 0 THEN 'due' ELSE 'none' END AS pay_state");
        if ($this->filters->filled('q')) {
            $term = '%'.trim($this->filters->input('q')).'%';
            $query->where(fn ($q) => $q->whereRaw("CONCAT_WS(' ', s.first_name, s.last_name) LIKE ?", [$term])
                ->orWhere('s.email', 'like', $term)->orWhere('s.phone_number', 'like', $term));
        }
        foreach (['cns' => 'added_by', 'agent_id' => 'added_by_agent_id', 'subagent_id' => 'added_by', 'country_id' => 'country_id'] as $key => $column) {
            if ($this->filters->filled($key)) {
                $query->where('s.'.$column, $this->filters->integer($key));
            }
        }
        foreach (['first_name' => 'first_name', 'name' => 'first_name', 'email' => 'email', 'phone_number' => 'phone_number', 'zip' => 'zip'] as $key => $column) {
            if ($this->filters->filled($key)) {
                $query->where('s.'.$column, 'like', '%'.$this->filters->input($key).'%');
            }
        }
        foreach (['from_date' => '>=', 'to_date' => '<='] as $key => $operator) {
            if ($this->filters->filled($key)) {
                $query->whereDate('s.created_at', $operator, $this->filters->input($key));
            }
        }
        $stages = DB::query()->fromSub($query, 'progress')->select('progress.*')
            ->selectRaw("CASE WHEN COALESCE(profile_complete,0) = 0 THEN 'incomplete'
                WHEN steps = 0 THEN 'ready' WHEN steps = 10 THEN 'done'
                WHEN steps >= 5 THEN 'visa' ELSE 'progress' END AS stage");
        if ($this->filters->filled('pay')) {
            $pay = $this->filters->input('pay');
            $stages->whereIn('pay_state', $pay === 'due' ? ['due', 'part'] : [$pay]);
        }
        return DB::query()->fromSub($stages, 'student');
    }

    private function filtered()
    {
        $query = clone $this->base;
        return $this->view === 'all' ? $query : $query->where('stage', $this->view);
    }

    public function page(bool $includeOwners): array
    {
        $counts = (clone $this->base)->selectRaw('stage, COUNT(*) AS n')->groupBy('stage')->pluck('n', 'stage');
        $counts['all'] = $counts->sum();
        $total = $counts[$this->view] ?? 0;
        $size = $this->filters->integer('size') ?: 25;
        $page = min(max(1, $this->filters->integer('page')), max(1, (int) ceil($total / $size)));
        $rows = $this->filtered()->orderByRaw($this->order)->forPage($page, $size);
        $entries = DB::table('payments_link')->whereNotNull('master_service')
            ->where(fn ($q) => $q->whereNull('payment_type_remarks')->orWhere('payment_type_remarks', '!=', 'applied_program_pay_later'))
            ->selectRaw('LOWER(TRIM(email)) AS ledger_email, amount');
        $students = Student::fromSub($rows, 'student')->select('student.*')->with('counsellor:id,name')
            ->withSum(['workspacePayments as paid' => fn ($q) => $q->fromSub($entries, 'payments_link')], 'amount')
            ->orderByRaw($this->order)->get();
        $owners = $includeOwners ? User::whereIn('id', DB::table('student')->select('added_by')
            ->whereIn('user_id', clone $this->scope))->orderBy('name')->get(['id', 'name']) : null;
        return [
            'view' => $this->view, 'counts' => $counts, 'owners' => $owners,
            'student_profile' => new LengthAwarePaginator($students, $total, $size, $page),
        ];
    }

    public function navigation(int $id)
    {
        $ranked = $this->filtered()->select('user_id')->selectRaw("
            ROW_NUMBER() OVER (ORDER BY $this->order) AS position_number,
            COUNT(*) OVER () AS total,
            LAG(user_id) OVER (ORDER BY $this->order) AS previous_id,
            LEAD(user_id) OVER (ORDER BY $this->order) AS next_id");
        return DB::query()->fromSub($ranked, 'ranked')->where('user_id', $id)->first();
    }
}
