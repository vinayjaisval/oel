<?php

namespace App\Http\Controllers;

use App\Exports\LeadExport;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Imports\LeadsExcelSheetImport;
use Illuminate\Support\Facades\Mail;
use Log;
use App\Models\User;
use App\Models\MasterService;
use App\Models\Student;
use App\Models\StudentByAgent;
use App\Models\MasterLeadStatus;
use App\Models\ProgramPaymentCommission;
use Spatie\Permission\Models\Role;
use App\Models\Caste;
use App\Models\VisaSubDocument;
use App\Models\LeadStatusQuality;

use App\Models\Subject;
use App\Models\Country;
use App\Models\Currency;
use App\Models\Province;
use Illuminate\Contracts\View\View;
use App\Models\Payment;
use App\Models\Source;
use App\Models\EducationLevel;
use App\Models\PaymentsLink;
use App\Models\Intrested;
use App\Models\Fieldsofstudytype;
use App\Models\University;
use App\Models\Program;
use App\Mail\StudentRegistraionMail;
use App\Mail\ApplyOel360Offer;

use App\Models\ApplicationsApplied;
use Validator;
use App\Models\StudentScholorship;
use App\Models\Exam;
use App\Mail\FranchiseCreatedStudentProfileMail;
use App\Mail\StudentProfileCreatedMail;
use App\Mail\ApplyOel360Email;
use App\Mail\NewLeadAssignedMail;
use App\Mail\StudentPaymentMail;
use App\Mail\StudentPraposelMail;

use App\Jobs\SendOTPJob;
use App\Mail\assignLeadsMail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use App\Mail\PaymentLinkEmail;
use App\Models\LeadQuality;
use App\Models\ProgramLevel;
use App\Models\VisaDocument;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator as FacadesValidator;
use PhpParser\Node\Expr\FuncCall;
use Razorpay\Api\Api;


class LeadsManageCotroller extends Controller
{
    public function __construct()
    {
        $this->middleware('role_or_permission:dashboard.view', ['only' => ['index']]);
        $this->middleware('role_or_permission:leads_lists.view', ['only' => ['lead_list']]);
        $this->middleware('role_or_permission:leads_dashboard.view', ['only' => ['leadsDashboard']]);
        $this->middleware('role_or_permission:add_leads.view', ['only' => ['create_new_lead']]);
        $this->middleware('role_or_permission:assigned_lead.view', ['only' => ['assigned_leads']]);
        $this->middleware('role_or_permission:pending_lead.view', ['only' => ['pending_leads']]);
        $this->middleware('role_or_permission:oel_360.view', ['only' => ['oel_360']]);
        $this->middleware('role_or_permission:oel_apply.view', ['only' => ['aply_360']]);
        view()->share('page_title', 'Dashboard');
    }
    public function lead_dashboard_data(Request $request)
    {
        $next_leads = null;
        $id = Auth::user()->id;
        $users = DB::table('users')->WHERE('id', $id)->first();
        $currentDateTime = Carbon::now()->toDateString();
        $user = Auth::user();
        if ($user->hasRole('Administrator')) {
            $next_leads = StudentByAgent::where('next_calling_date', '>=', date('Y-m-d\TH:i:s', strtotime('created_at')))->where('next_calling_date', '>', $currentDateTime)
                ->paginate(12);
        } else if ($user->hasRole('agent') || $user->hasRole('sub_agent') || $user->hasRole('visa')) {
            $next_leads = StudentByAgent::where('next_calling_date', '>=', date('Y-m-d\TH:i:s', strtotime('created_at')))
                ->where('user_id', Auth::user()->id)->where('next_calling_date', '>', $currentDateTime)
                ->paginate(12);
        }
        return $next_leads;
    }

    public function leadsDashboard(Request $request)
    {
        return view('admin.leads.dashboard', [
            'stats' => $this->leadDashboardStats($request),
            'leadStatuses' => MasterLeadStatus::orderBy('id')->get(),
        ]);
    }

    /**
     * Single definition for every dashboard tile, built on StudentByAgent::scopeVisibleTo()
     * so each tile's count always equals the row count the list page would show for the
     * same filter (same scope used by filterLeads() and fetch_leads()).
     *
     * Previously this was ~15 separate COUNT queries (one per tile, several looking up a
     * MasterLeadStatus id by name first). Now: one GROUP BY for the 7 status tiles, one
     * combined conditional-aggregate query for upcoming/missed/pending/assigned/
     * non_allocated/profile_created, one for the quality bands, one for payment-links-
     * failed, one for the upcoming-calls list — 5 queries total, cached 5 minutes per
     * user (visibility scope is per-user, so the cache key is too).
     */
    private function leadDashboardStats(Request $request): array
    {
        $user = Auth::user();

        return Cache::remember("leads_dashboard_stats:{$user->id}", 300, function () use ($user) {
            $now = now()->toDateTimeString();

            $byStatus = StudentByAgent::visibleTo($user)
                ->selectRaw('lead_status, COUNT(*) as cnt')
                ->groupBy('lead_status')
                ->pluck('cnt', 'lead_status');

            $aggregates = StudentByAgent::visibleTo($user)->selectRaw(
                'SUM(CASE WHEN next_calling_date > ? AND lead_status NOT IN (5,7) THEN 1 ELSE 0 END) as upcoming,
                 SUM(CASE WHEN next_calling_date < ? AND lead_status NOT IN (5,7) THEN 1 ELSE 0 END) as missed,
                 SUM(CASE WHEN assigned_to IS NULL THEN 1 ELSE 0 END) as pending,
                 SUM(CASE WHEN assigned_to IS NOT NULL THEN 1 ELSE 0 END) as assigned,
                 SUM(CASE WHEN added_by_agent_id IS NULL THEN 1 ELSE 0 END) as non_allocated,
                 SUM(CASE WHEN student_user_id IS NOT NULL THEN 1 ELSE 0 END) as profile_created',
                [$now, $now]
            )->first();

            $quality = StudentByAgent::visibleTo($user)
                ->leftJoin('lead_status_quality', 'lead_status_quality.student_id', '=', 'student_by_agent.id')
                ->selectRaw(
                    'SUM(CASE WHEN lead_status_quality.total_status <= 5 THEN 1 ELSE 0 END) as low,
                     SUM(CASE WHEN lead_status_quality.total_status > 5 AND lead_status_quality.total_status <= 7.5 THEN 1 ELSE 0 END) as medium,
                     SUM(CASE WHEN lead_status_quality.total_status > 7.5 THEN 1 ELSE 0 END) as high'
                )->first();

            $linksFailed = PaymentsLink::where('link_status', 'failed')
                ->whereIn('user_id', StudentByAgent::visibleTo($user)->select('id'))
                ->count();

            $upcomingCalls = StudentByAgent::visibleTo($user)
                ->where('next_calling_date', '>', $now)
                ->whereNotIn('lead_status', [5, 7])
                ->orderBy('next_calling_date')
                ->limit(8)
                ->get();

            return [
                'total' => (int) $byStatus->sum(),
                'by_status' => $byStatus, // [status_id => count]
                'upcoming' => (int) $aggregates->upcoming,
                'missed' => (int) $aggregates->missed,
                'pending' => (int) $aggregates->pending,
                'assigned' => (int) $aggregates->assigned,
                'non_allocated' => (int) $aggregates->non_allocated,
                'profile_created' => (int) $aggregates->profile_created,
                'links_failed' => $linksFailed,
                'quality_low' => (int) $quality->low,
                'quality_medium' => (int) $quality->medium,
                'quality_high' => (int) $quality->high,
                'upcoming_calls' => $upcomingCalls,
                'cached_at' => now()->toDateTimeString(),
            ];
        });
    }


    public function create_new_lead()
    {

        $user = auth()->user();
        $castes = Caste::where("status", 1)->get();
        $subjects = Program::where('is_approved', 1)
            ->select('id', 'name')
            ->orderBy('name', 'asc') // or 'desc'
            ->take(20)
            ->get();
        $countries = Country::where('is_active', 1)->get();
        $lead_status = MasterLeadStatus::where("status", 1)->orderBy('name', 'ASC')->get();
        $source = Source::where("status", 1)->orderBy('name', 'ASC')->get();
        // $progLabel = EducationLevel::All();
        $progLabel = ProgramLevel::All();
        $preproLabel = Fieldsofstudytype::All();
        $interested = Intrested::WHERE('is_deleted', '0')->get();
        return view('admin.leads.add_lead', compact('preproLabel', 'castes', 'interested', 'subjects', 'countries', 'lead_status', 'source', 'progLabel'));
    }

    public function edit_lead_data(Request $request, $id)
    {
        return $this->leadDetail($request, $id, 'edit');
    }


    public function fetchStates(Request $request)
    {
        $country_id = $request->input('country_id');
        $states = Province::where('country_id', $country_id)->pluck('name', 'id');
        return response()->json($states);
    }

    public function add_lead_data(Request $request)
    {
        $users = Auth::user();
        if ($request->tab1) {
            if ($request->id) {
                $validator = Validator::make($request->all(), [
                    'first_name' => 'required|regex:/^[a-zA-Z\s]+$/',
                    'phone_number' => 'required',
                    'source' => 'required',
                    'email' => 'required|email',
                ]);
            } else {
                $validator = Validator::make($request->all(), [
                    'first_name' => 'required|regex:/^[a-zA-Z\s]+$/',
                    'email' => [
                        'required',
                        'email',
                        'unique:users,email',
                        'unique:student_by_agent,email',
                    ],
                    'phone_number' => 'required',
                    'source' => 'required',
                ]);
            }
            if ($validator->fails()) {
                return response()->json(['status' => false, 'errors' => $validator->errors()], 422);
            }
            $user_id = Auth::user()->id;
            if (!($users->hasRole('Administrator'))) {
                $assined_user = Auth::user()->id;
            }

            $StudentAgent = StudentByAgent::updateOrCreate(
                ['id' => $request->id],
                [
                    "user_id" => $user_id,
                    "source" => $request->source ?? null,
                    "lead_status" => $request->lead_status ?? null,
                    "name" => $request->first_name,
                    "middle_name" => $request->middle_name ?? null,
                    "last_name" => $request->last_name ?? null,
                    "father_name" => $request->father_name ?? null,
                    "email" => $request->email,
                    "phone_number" => $request->phone_number,
                    "phone_number_one" => $request->phone_number1 ?? null,
                    "dob" => $request->dob ?? null,
                    "assigned_to" => $user_id ?? null
                ]
            );
            $data = [
                'id' => $StudentAgent->id,
                'student_agent' => $StudentAgent,
                'tab1' => 'tab1',
                'status' => true,
                'message' => 'Leads Added Successfully',
            ];
            return response()->json($data);
        } elseif ($request->tab2 && $request->id) {
            $studentAgent = StudentByAgent::where('id', $request->id)->first();
            $studentAgent->update([
                "cand_working" => $request->cand_working ?? null,
                "caste" => $request->caste,
                "country_id" => $request->country_id,
                "province_id" => $request->province_id,
                "zip" => $request->zip,
            ]);
            $data = [
                'student_agent' => $studentAgent,
                'tab2' => 'tab2',
                'status' => true,
                'message' => 'Leads Updated Successfully',
            ];
            return response()->json($data);
        } elseif ($request->tab3) {
            $studentAgent = StudentByAgent::where('id', $request->id)->first();
            $studentAgent->update([
                "program_label" => $request->program_label ?? null,
                "interested" => $request->interested ?? null,
                "subject" => $request->subject ?? null,
                "preferred_program_label" => $request->preferred_program_label ?? "",
                "school" => $request->school ?? "",
                "course" => $request->course ?? "",
                "preferred_country_id" => $request->preferred_country_id ?? "",
                "stream" => $request->stream,
                "status_study" => $request->status_study,
                "board" => $request->board_university,
            ]);
            $data = [
                'student_agent' => $studentAgent,
                'tab3' => 'tab3',
                'status' => true,
                'message' => 'Leads Updated Successfully',
            ];
            return response()->json($data);
        } elseif ($request->tab4) {
            $studentAgent = StudentByAgent::where('id', $request->id)->first();
            $studentAgent->update([

                "next_calling_date" => $request->next_calling_date ?? null,
                "interested_in" => $request->interested_in ?? null,
                "intake" => $request->intakeMonth ?? null,
                "intake_year" => $request->year ?? null,
                "profile_created" => $request->profile_create ?? null,
                "student_comment" => $request->comment ?? null,
            ]);
            $data = [
                'student_agent' => $studentAgent,
                'tab4' => 'tab4',
                'status' => true,
                'message' => 'Leads Updated Successfully',
            ];
            if ($request->profile_create == 'yes') {
                $input['is_active'] = 1;
                $input['name'] = $studentAgent->name;
                $input['password'] = Hash::make($studentAgent->name);
                $input['admin_type'] = 'student';
                $input['email'] = $studentAgent->email;
                $input['phone_number'] = $request->phone_number;
                $input['added_by'] = Auth::user()->id;
                $userInserted = DB::table('users')->insert($input);
                if ($userInserted) {
                    $user = User::where('email', $studentAgent->email)->first();
                    if (!isset($studentAgent->dob) || empty($studentAgent->dob)) {
                        $dob = null;
                    } else {
                        $dob = $studentAgent->dob;
                    }
                    if (!isset($studentAgent->preferred_country_id) || empty($studentAgent->preferred_country_id)) {
                        $preferred_country_id = null;
                    } else {
                        $preferred_country_id = $studentAgent->preferred_country_id;
                    }
                    $student_data = [
                        'user_id' => $user->id,
                        'first_name' => $studentAgent->name ?? null,
                        'middle_name' => $studentAgent->middle_name ?? null,
                        'last_name' => $studentAgent->last_name ?? null,
                        'country_id' => $studentAgent->country_id ?? null,
                        'gender' => $studentAgent->gender ?? null,
                        'dob' => $dob,
                        'province_id' => $studentAgent->province_id ?? null,
                        'zip' => $studentAgent->zip ?? null,
                        'email' => $studentAgent->email ?? null,
                        'phone_number' => $studentAgent->phone_number ?? null,
                        'country_preference_completed' => $preferred_country_id,
                        'pref_subjects' => $studentAgent->subject ?? null,
                        'added_by' => Auth::user()->id,
                    ];
                    DB::table('student')->insert($student_data);
                    $studentAgent->update([
                        "student_user_id" => $user->id ?? null,
                    ]);
                    $role = Role::where('name', 'student')->first();
                    if ($role) {
                        $user->assignRole([$role->id]);
                    }
                }
            }
            return response()->json($data);
        }
    }

    public function filterLeads($request)
    {
        // dd($request->all());
        // Ensure the user is authenticated and is a User object
        $user = Auth::user();

        if (!$user) {
            // Handle the case where the user is not authenticated
            return response()->json(['error' => 'User not authenticated'], 403);
        }

        $user_id = $user->id;

        // Start with the base query for StudentByAgent, scoped to what this role can see
        // (StudentByAgent::scopeVisibleTo() — single definition shared with the dashboard and fetch_leads()).
        $lead_list = StudentByAgent::visibleTo($user)->orderBy('id', 'desc');

        // "Pending" chip — same definition pending_leads() always used (assigned_to IS
        // NULL). Full chip set (Upcoming/Missed/Profile created/etc.) lands with the
        // list redesign; this one is wired early so the pending-lead redirect doesn't
        // regress the filter it used to apply.
        if ($request->chip === 'pending') {
            $lead_list->whereNull('assigned_to');
        }

        // Apply filters from the request
        if ($request->name) {
            $lead_list->where('name', 'LIKE', '%' . $request->name . '%');
        }
        if ($request->email) {
            $lead_list->where('email', 'LIKE', '%' . $request->email . '%');
        }
        if ($request->phone_number) {
            $lead_list->where('phone_number', 'LIKE', '%' . $request->phone_number . '%');
        }
        if ($request->zip) {
            $lead_list->where('preferred_country_id', 'LIKE', '%' . $request->zip . '%');
        }
        if ($request->country_id) {
            $lead_list->where('country_id', $request->country_id);
        }
        if ($request->province_id) {
            $lead_list->where('province_id', $request->province_id);
        }
        if ($request->lead_status) {
            $lead_list->where('lead_status', $request->lead_status);
        }
        if ($request->assigned_status) {
            if ($request->assigned_status == 'allocated') {
                $lead_list->whereNotNull('assigned_to');
            } elseif ($request->assigned_status == 'notallocated') {
                $lead_list->whereNull('added_by_agent_id');
            }
        }
        if ($request->intakeMonth) {
            $lead_list->where('intake', $request->intakeMonth);
        }
        if ($request->intake_year) {
            $lead_list->where('intake_year', $request->intake_year);
        }
        if ($request->sub_agent) {
            $lead_list->where('assigned_to', $request->sub_agent);
        }
        if ($request->agent) {
            $lead_list->where('added_by_agent_id', $request->agent);
        }
        if ($request->source) {
            $lead_list->where('source', $request->source);
        }
        if ($request->from_date && $request->to_date) {
            $lead_list->whereBetween('created_at', [
                Carbon::parse($request->from_date)->startOfDay(),
                Carbon::parse($request->to_date)->endOfDay()
            ]);
        }

        $currentDateTime = now()->toDateTimeString(); // Get current date and time in 'YYYY-MM-DD HH:MM:SS' format

        // Handling missed leads (role scoping already applied above via visibleTo())
        if ($request->missed_leads) {
            $lead_list->where('next_calling_date', '<', $currentDateTime)
                ->where('lead_status', '<>', '5')
                ->where('lead_status', '<>', '7')
                ->orderBy('next_calling_date', 'asc');
        }

        // Handling upcoming leads (role scoping already applied above via visibleTo())
        if ($request->uppcoming_leads) {
            $lead_list->where('next_calling_date', '>', $currentDateTime)
                ->where('lead_status', '<>', '5')
                ->where('lead_status', '<>', '7')
                ->orderBy('next_calling_date', 'asc');
        }

        // Quality bands: ≤5 Low, 5.1–7.5 Medium, >7.5 High — same thresholds used
        // everywhere else (dashboard tiles, lead_quality_store's own scoring).
        if ($request->lead_quality === 'Low') {
            $lead_list->whereHas('leadStatusQuality', fn ($q) => $q->where('total_status', '<=', 5));
        } elseif ($request->lead_quality === 'Medium') {
            $lead_list->whereHas('leadStatusQuality', fn ($q) => $q->where('total_status', '>', 5)->where('total_status', '<=', 7.5));
        } elseif ($request->lead_quality === 'High') {
            $lead_list->whereHas('leadStatusQuality', fn ($q) => $q->where('total_status', '>', 7.5));
        }

        // Profile created = student_user_id IS NOT NULL (ignore the profile_created string column).
        if ($request->profile === 'created') {
            $lead_list->whereNotNull('student_user_id');
        } elseif ($request->profile === 'not_created') {
            $lead_list->whereNull('student_user_id');
        }

        // Payment links that failed to send, for leads visible to this user.
        if ($request->link_status === 'failed') {
            $lead_list->whereIn('id', PaymentsLink::where('link_status', 'failed')->select('user_id'));
        }

        return $lead_list;
    }

    public function lead_list(Request $request, $action = null)
    {
        ini_set('memory_limit', '1024M');
        set_time_limit(0);

        $lead_list = $this->filterLeads($request);

        if ($request->has('export')) {
            return Excel::download(
                new LeadExport($lead_list),
                'leads.xlsx'
            );
        }

        $lead_list = $lead_list
            ->with(['lead_status_data', 'assigned_to_user', 'added_by_user'])
            ->paginate(20)
            ->withQueryString();

        // Per-row "Link failed" badge — cheap because it's scoped to just the 20 ids on
        // this page, not the whole table.
        $failedLinkLeadIds = PaymentsLink::where('link_status', 'failed')
            ->whereIn('user_id', $lead_list->pluck('id'))
            ->pluck('user_id')
            ->unique();
        $lead_list->getCollection()->transform(function ($lead) use ($failedLinkLeadIds) {
            $lead->link_failed = $failedLinkLeadIds->contains($lead->id);
            return $lead;
        });

        $viewData = array_merge(
            ['lead_list' => $lead_list, 'chipCounts' => $this->leadListChipCounts(Auth::user())],
            $this->leadListFilterOptions()
        );

        // AJAX fragment for the list itself — same existing leads-lists/{action?} route,
        // not a new top-level page (GET /admin/leads-lists/data).
        if ($action === 'data') {
            return view('admin.leads.partials.lead-list-table', $viewData);
        }

        return view('admin.leads.lead-list', $viewData);
    }

    private function leadListFilterOptions(): array
    {
        $isAdmin = Auth::user()->hasRole('Administrator');

        return [
            'assignmentOptions' => $this->eligibleLeadAssignees(Auth::user())->orderBy('name')->get(['id', 'name']),
            'countries' => Country::where('is_active', 1)->get(),
            'lead_status' => MasterLeadStatus::get(),
            'source' => Source::select('name', 'id')->get(),
            'sub_agents' => $isAdmin
                ? User::where('admin_type', 'sub_agent')->select('id', 'email', 'name')->where('is_active', 1)->get()
                : User::where('admin_type', 'sub_agent')->select('id', 'email', 'name')->where('added_by', Auth::id())->where('is_active', 1)->get(),
            'agents' => $isAdmin
                ? User::where('admin_type', 'agent')->select('id', 'email', 'name')->where('is_active', 1)->get()
                : User::where('admin_type', 'agent')->select('id', 'email', 'name')->where('added_by', Auth::id())->where('is_active', 1)->get(),
        ];
    }

    /**
     * Chip counts for the list header: All, Pending, Upcoming, Missed, Profile created,
     * No profile, Link failed, then each status — same scope/definitions as the
     * dashboard tiles, so a chip's count always equals clicking into it.
     */
    private function leadListChipCounts($user): array
    {
        $base = StudentByAgent::visibleTo($user);
        $now = now()->toDateTimeString();

        $agg = (clone $base)->selectRaw(
            'SUM(CASE WHEN assigned_to IS NULL THEN 1 ELSE 0 END) as pending,
             SUM(CASE WHEN next_calling_date > ? AND lead_status NOT IN (5,7) THEN 1 ELSE 0 END) as upcoming,
             SUM(CASE WHEN next_calling_date < ? AND lead_status NOT IN (5,7) THEN 1 ELSE 0 END) as missed,
             SUM(CASE WHEN student_user_id IS NOT NULL THEN 1 ELSE 0 END) as profile_created,
             SUM(CASE WHEN student_user_id IS NULL THEN 1 ELSE 0 END) as no_profile',
            [$now, $now]
        )->first();

        $byStatus = (clone $base)->selectRaw('lead_status, COUNT(*) as cnt')->groupBy('lead_status')->pluck('cnt', 'lead_status');

        $linkFailed = PaymentsLink::where('link_status', 'failed')
            ->whereIn('user_id', (clone $base)->select('id'))
            ->count();

        return [
            'all' => (int) $byStatus->sum(),
            'pending' => (int) $agg->pending,
            'upcoming' => (int) $agg->upcoming,
            'missed' => (int) $agg->missed,
            'profile_created' => (int) $agg->profile_created,
            'no_profile' => (int) $agg->no_profile,
            'link_failed' => $linkFailed,
            'by_status' => $byStatus,
        ];
    }


    public function lead_list_old(Request $request, $export = null)
    {
        $lead_list = $this->filterLeads($request);



        if ($request->has('export')) {

            return Excel::download(new LeadExport($lead_list->get()), 'leads.xlsx');
        }
        $lead_list = $lead_list->paginate(20);

        $countries = Country::where('is_active', 1)->get();
        $lead_status = MasterLeadStatus::get();
        if ($request->has('action') && $request->input('action') === 'export') {
            return Excel::download(new LeadExport($lead_list), 'leads.xlsx');
        }
        if (Auth::user()->hasRole('Administrator')) {
            $sub_agents = User::where('admin_type', 'sub_agent')->select('id', 'email', 'name')->where('is_active', 1)->get();
            $agents = User::where('admin_type', 'agent')->select('id', 'email', 'name')->where('is_active', 1)->get();
        } else {
            $sub_agents = User::where('admin_type', 'sub_agent')->select('id', 'email', 'name')->where('added_by', Auth::user()->id)->where('is_active', 1)->get();
            $agents = User::where('admin_type', 'agent')->select('id', 'email', 'name')->where('added_by', Auth::user()->id)->where('is_active', 1)->get();
        }
        $source = Source::select('name', 'id')->get();


        return view('admin.leads.lead-list', compact('lead_list', 'agents', 'countries', 'lead_status', 'sub_agents', 'source'));
    }

    public function assigned_leads(Request $request)
    {
        $lead_list = $this->filterLeads($request);
        $lead_list = $lead_list->paginate(12);
        $countries = Country::where('is_active', 1)->get();
        $lead_status = MasterLeadStatus::get();
        return view('admin.leads.assigend-leads', compact('lead_list', 'countries', 'lead_status'));
    }

    public function pending_leads(Request $request)
    {
        $lead_list = $this->filterLeads($request);
        $lead_list = $lead_list->whereNull('assigned_to')->paginate(12);
        $countries = Country::where('is_active', 1)->get();
        $lead_status = MasterLeadStatus::get();
        return view('admin.leads.pending-leads', compact('lead_list', 'countries', 'lead_status'));
    }





    public function manage_lead(Request $request, $id)
    {
        $tab = match ($request->query('tab')) {
            'payments' => 'payments',
            'quality' => 'quality',
            default => 'followup',
        };
        return $this->leadDetail($request, $id, $tab);
    }

    /**
     * Single page for a lead, tabbed Follow-up / Payments / Details / Edit, reachable
     * at the pre-existing manage-lead/show-lead/edit-lead URLs (plus ?tab=payments on
     * manage-lead). Tabs swap client-side via AJAX + history.pushState back to these
     * same URLs, so a refresh on any of them opens the right tab. When the request is
     * the AJAX tab-swap fetch (X-Requested-With: XMLHttpRequest), only the lead card
     * (header + facts + tabs + active tab body) is returned, not the full layout.
     */
    private function leadDetail(Request $request, $id, string $activeTab)
    {
        abort_unless($request->user()->can('leads_lists.view'), 403);
        $data = $this->leadDetailData($id, $activeTab);

        if ($request->ajax() || $request->wantsJson()) {
            return view('admin.leads.partials.lead-card', $data);
        }

        return view('admin.leads.lead-detail', $data);
    }

    private function leadDetailData($id, string $activeTab): array
    {
        $lead = StudentByAgent::visibleTo(auth()->user())->with([
            'country', 'state', 'caste_data', 'lead_status_data', 'assigned_to_user', 'added_by_user', 'source', 'subject',
        ])->findOrFail($id);

        $leadQuality = LeadStatusQuality::where('student_id', $id)->first();

        $followUps = DB::table('user_follow_up')
            ->where('student_id', $id)
            ->orderByDesc('created_at')
            ->get();

        $paymentsLedger = PaymentsLink::where('user_id', $id)->orderByDesc('created_at')->get();
        $followUpsByPayment = $followUps->keyBy('fallowp_unique_id');

        $masterServices = MasterService::get(['id', 'name', 'amount', 'status']);
        $serviceNamesById = $masterServices->pluck('name', 'id');

        $received = 0;
        $due = 0;
        $failedCount = 0;
        foreach ($paymentsLedger as $p) {
            $net = (float) $p->amount;
            $serviceId = $p->payment_type ?: $p->master_service;
            $p->service_name = $serviceNamesById[$serviceId] ?? null;
            $p->gross_amount = $followUpsByPayment->get($p->fallowp_unique_id)?->amount;
            $p->pay_url = $p->payment_mode === 'Online' ? url('/pay-now/c?token=' . $p->token) : null;

            if ($p->link_status === 'paid' || $p->payment_mode !== 'Online') {
                $received += $net;
            } elseif (in_array($p->link_status, ['failed', 'bounced'], true)) {
                $failedCount++;
            } else {
                $due += $net;
            }
        }

        $followUps = $followUps->map(function ($f) use ($serviceNamesById) {
            $link = PaymentsLink::where('fallowp_unique_id', $f->fallowp_unique_id)->first();
            $f->payment_line = null;
            if ($link) {
                // 'payment_type' is the master-service id for Online payments; legacy
                // Cash/Cheque/Bank saves put the same id in 'master_service' instead.
                $serviceId = $link->payment_type ?: $link->master_service;
                $serviceName = $serviceNamesById[$serviceId] ?? null;
                $f->payment_line = trim(($serviceName ?? 'Payment') . ' ₹' . number_format($link->amount, 0)
                    . ' · ' . $link->payment_mode . ' (' . ucfirst($link->link_status ?? 'pending') . ')');
                if ($f->amount !== null && $link->discount > 0) {
                    $f->payment_line .= ' · Gross ₹' . number_format($f->amount)
                        . ' · Discount ₹' . number_format($link->discount);
                }
            }
            return $f;
        });

        $franchiseName = $lead->added_by ? User::where('id', $lead->added_by)->value('name') : null;

        return [
            'lead' => $lead,
            'leadQuality' => $leadQuality,
            'followUps' => $followUps,
            'paymentsLedger' => $paymentsLedger,
            'paymentTotals' => ['received' => $received, 'due' => $due, 'failed' => $failedCount],
            'masterServices' => $masterServices->where('status', 1)->where('amount', '>', 0),
            'leadStatuses' => MasterLeadStatus::orderBy('id')->get(),
            'franchiseName' => $franchiseName,
            'activeTab' => $activeTab,
            // Edit tab + follow-up service pickers need these lookups.
            'castes' => Caste::where('status', 1)->get(),
            'subjects' => Program::where('is_approved', 1)->select('id', 'name')->orderBy('name')->take(20)->get(),
            'countries' => Country::where('is_active', 1)->get(),
            'provinces' => $lead->country_id ? Province::where('country_id', $lead->country_id)->get() : collect(),
            'sources' => Source::where('status', 1)->orderBy('name')->get(),
            'progLabel' => EducationLevel::all(),
            'preproLabel' => Fieldsofstudytype::all(),
            'interestedOptions' => Intrested::where('is_deleted', '0')->get(),
        ];
    }
    public function lead_quality(Request $request, $id)
    {
        $studentAgentData = StudentByAgent::with('country')->findOrFail($id);


        $student_id = $id;
        $masterLeadStatus = MasterLeadStatus::get();
        $master_service = MasterService::select('name', 'id')->get();
        $lead_quality = LeadQuality::select('name', 'id', 'status', 'status_one', 'status_to', 'status_three', 'status_four')->get();


        $follow_up_list = DB::table('user_follow_up')
            ->join('student_by_agent', 'user_follow_up.student_id', '=', 'student_by_agent.id')
            ->where('student_id', $id)
            ->select('user_follow_up.*', 'student_by_agent.name', 'student_by_agent.email')
            ->latest()
            ->get();
        return view('admin.leads.leads_quality', compact('studentAgentData', 'lead_quality', 'master_service', 'student_id', 'masterLeadStatus', 'follow_up_list'));
    }

    public function delete_user_follow_up(Request $request)
    {
        if ($request->id) {
            $deleted = DB::table('user_follow_up')->where('id', $request->id)->delete();
            if ($deleted) {
                return redirect()->back()->with('success', 'Follow up deleted successfully.');
            }
        }
        return redirect()->back()->with('error', 'Something went wrong.');
    }

    public function generateToken()
    {
        $token = Str::random(60);
        $paymentsLink = PaymentsLink::where('token', $token)->first();
        if ($paymentsLink) {
            $token = $this->generateToken();
        }
        return $token;
    }

    /**
     * Resend a payment link or reminder for pending payment.
     * For Online: sends payment link via email
     * For Cash/Cheque/Bank/COD: sends pending payment reminder
     * Expects `payment_id` (PaymentsLink.id) and optional `payment_mode` in the request.
     */
    public function resendPaymentLink(Request $request)
    {
        $request->validate(["payment_id" => "required|integer"]);

        $payment = PaymentsLink::find($request->payment_id);
        if (! $payment) {
            return response()->json(["message" => "Payment not found"], 404);
        }

        if ($payment->link_status === 'paid') {
            return response()->json(["message" => "This payment is already marked paid"], 400);
        }

        // 'panding' is the split/partial amount still owed on a payment plan. Most
        // links aren't a payment plan at all (panding is 0), so for a plain resend —
        // e.g. retrying a failed/unsent link — fall back to the link's full amount.
        $pending = $payment->panding ?: $payment->amount;
        if ($pending <= 0) {
            return response()->json(["message" => "No pending amount to send reminder for"], 400);
        }

        $paymentMode = $payment->payment_mode ?? 'Online';
        if ($request->filled('payment_mode')) {
            $requestedMode = trim($request->input('payment_mode'));
            if ($requestedMode !== '') {
                $paymentMode = $requestedMode;
            }
        }
        $paymentMode = ucfirst(strtolower($paymentMode));

        // DB changes commit first; the mail — which can legitimately fail — is sent
        // after commit, in its own try/catch, so a mail failure only flips link_status
        // to 'failed' instead of rolling back the token we already regenerated or
        // returning a 500 that hides the fact the token change was already saved.
        try {
            DB::beginTransaction();
            if ($paymentMode === 'Online') {
                $token = $this->generateToken();
                $payment->token = $token;
                $payment->expired_in = date('Y-m-d H:i:s', strtotime('+10 days'));
                $payment->is_panding = 1;
                $payment->save();
            }
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Resend payment link save failed: ' . $e->getMessage());
            return response()->json(["message" => "Failed to resend: " . $e->getMessage()], 500);
        }

        $linkFailed = false;

        try {
            if ($paymentMode === 'Online') {
                $paymentData = [
                    'name' => $payment->name ?? '',
                    'payment_link' => url('/pay-now/c?token=' . $payment->token),
                    'amount' => ($pending * 3 / 100) + $pending,
                ];
                Mail::mailer('bravo')
                    ->to($payment->email)
                    ->send(new \App\Mail\PaymentLinkEmail($paymentData));

                $payment->forceFill([
                    'link_status'  => 'sent',
                    'link_sent_at' => now(),
                    'link_channel' => 'email',
                    'link_error'   => null,
                ])->save();

                $message = 'Payment link resent successfully';
            } else {
                // Offline payment (Cash/Cheque/Bank/COD): send reminder with pending details
                $studentData = (object)[
                    'name' => $payment->name ?? '',
                    'email' => $payment->email ?? '',
                ];

                // Send generic reminder - you can customize this mail
                Mail::to($studentData->email)->send(new \App\Mail\StudentPraposelMail($studentData));

                $message = 'Pending payment reminder sent successfully';
            }
        } catch (\Throwable $e) {
            \Log::error('Resend payment reminder failed: ' . $e->getMessage());
            if ($paymentMode === 'Online') {
                $payment->forceFill([
                    'link_status' => 'failed',
                    'link_error'  => $e->getMessage(),
                ])->save();
                $linkFailed = true;
            } else {
                return response()->json(["message" => "Failed to send reminder: " . $e->getMessage()], 500);
            }
        }

        return response()->json([
            'message' => $linkFailed ? 'Link failed to send — the token was still regenerated.' : $message,
            'link_failed' => $linkFailed,
        ]);
    }

    /**
     * Mark a payment link as paid directly from the Payments tab — for payments
     * collected outside the online flow (e.g. cash handed over after a link bounced).
     */
    public function markPaymentLinkPaid(Request $request)
    {
        $request->validate(['payment_id' => 'required|integer']);

        $payment = PaymentsLink::find($request->payment_id);
        if (! $payment) {
            return response()->json(['message' => 'Payment not found'], 404);
        }
        if ($payment->link_status === 'paid') {
            return response()->json(['message' => 'Already marked paid']);
        }

        $payment->forceFill([
            'link_status' => 'paid',
            'payment_date' => now(),
        ])->save();

        Payment::create([
            'payment_id' => $payment->id,
            'fallowp_unique_id' => $payment->fallowp_unique_id,
            'user_id' => $payment->user_id,
            'customer_email' => $payment->email,
            'amount' => $payment->amount,
            'payment_status' => 'success',
            'payment_method' => $payment->payment_mode,
        ]);

        return response()->json(['message' => 'Marked as paid']);
    }

    /**
     * Update a follow-up record.
     * Expects followup_id, student_id, lead_status, next_calling_date, paymentMode, amount, discount, is_panding, panding, due_date, comment
     */
    public function updateFollowUp(Request $request)
    {
       
        $request->validate([
            'followup_id' => 'required|string',
            'student_id' => 'required|integer',
            'lead_status' => 'required|integer',
            'next_calling_date' => 'required|date',
            // 'paymentMode' => 'required|in:Cash,Cheque,Online,Bank,COD',
            'amount' => 'required|numeric|min:0',
            'is_panding' => 'required|in:0,1',
        ]);
        
        if ($request->input('is_panding') == '1') {
            $request->validate([
                'panding' => 'required|numeric|min:0',
                'due_date' => 'required|date',
            ]);
        }
        
        try {
            $followupId = $request->followup_id;
            $discount = $request->discount ?? 0;
            $pending = $request->panding ?? 0;
            
            // Update user_follow_up record
            \DB::table('user_follow_up')
                ->where('fallowp_unique_id', $followupId)
                ->update([
                    'status' => $request->lead_status,
                    'next_calling_date' => $request->next_calling_date,
                    'paymentMode' => $request->paymentMode,
                    'amount' => $request->amount,
                    'discount' => $discount,
                    'is_panding' => $request->is_panding,
                    'panding' => $pending,
                    'due_date' => $request->due_date,
                    'comment' => $request->comment,
                    'updated_at' => now(),
                ]);
            
            // Update PaymentsLink record
            $paymentLink = PaymentsLink::where('fallowp_unique_id', $followupId)->first();
            if ($paymentLink) {
                $paymentLink->update([
                    'payment_mode' => $request->paymentMode,
                    'amount' => $request->amount - $discount - $pending,
                    'discount' => $discount,
                    'is_panding' => $request->is_panding,
                    'panding' => $pending,
                    'due_date' => $request->due_date,
                ]);
            }
            
            return response()->json([
                'status' => true,
                'message' => 'Follow-up updated successfully'
            ]);
        } catch (\Exception $e) {
            \Log::error('Update follow-up failed: ' . $e->getMessage());
            return response()->json([
                'message' => 'Failed to update follow-up: ' . $e->getMessage()
            ], 500);
        }
    }

    public function uniqidgenrate()
    {
        $uniqueId = uniqid() . bin2hex(random_bytes(5));
        $paymentsLink = Payment::where('fallowp_unique_id', $uniqueId)->first();
        if ($paymentsLink) {
            $uniqueId = $this->uniqidgenrate();
        }
        return $uniqueId;
    }
    public function add_user_follow_up_old(Request $request)
    {

        // dd($request->all());

        $uniqueId       = $this->uniqidgenrate();
        if ($request->paymentMode == 'Online') {
            $paymentType  = $request->paymentType;
            $paymentMode  = $request->payment_mode;
            $token           = $this->generateToken();
            $user           = User::select('id', 'email', 'phone_number')->where('id', $request->student_id)->first();
            $studentdata = StudentByAgent::where('id', $request->student_id)->select('email', 'name')->first();

            if ($request->discount || $request->panding) {
                $discount = $request->discount ?? 0;

                $panding = $request->panding ?? 0;
                $amount = $request->amount - $discount - $panding;
            } else {
                $discount = 0;
                $amount = $request->amount;
            }

            $paymentLinkData = [
                'token'                    => $token,
                'user_id'                => $request->student_id ?? $request->user_id,
                'email'                    => $studentdata->email,
                'payment_type'            => $paymentType,
                'sub_service'           => implode(',', $request->sub_service) ?? null,
                'is_discount'            => $request->is_discount ?? 0,
                'discount'                => $request->discount ?? 0,
                'payment_type_remarks'     => "",
                'payment_mode'          => $paymentMode,
                'payment_mode_remarks'     => "",
                'amount'                 => $amount,
                'expired_in'            => date('Y-m-d H:i:s', strtotime('+ 10 days')),
                'fallowp_unique_id' => $uniqueId,
                'due_date' => $request->due_date ?? 0,
                'is_panding' => $request->is_panding ?? 0,
                'panding' => $request->panding ?? 0,
                'master_service' => $paymentMode,
            ];
            $paymentData = [
                'name' => $studentdata->name,
                'payment_link' => url('/pay-now/c?token=' . $token),
                'amount' => $amount * 3 / 100 + $amount,
            ];

            PaymentsLink::create($paymentLinkData);

            $attachmentPath = public_path('frontend/studentPraposel.pdf');

            $attachmentName = 'studentPraposel.pdf';


            // Mail::to($studentdata->email)->send(new PaymentLinkEmail($paymentData, $attachmentPath, $attachmentName));

            Mail::mailer('bravo')->to($studentdata->email)->send(new PaymentLinkEmail($paymentData, $attachmentPath, $attachmentName));
        }

        $lead = StudentByAgent::where('id', $request->student_id)->first();

        $diff = $lead->created_at->diff(now());

        // Format time
        $parts = [];

        if ($diff->d > 0) {
            $parts[] = $diff->d . ' days';
        }

        if ($diff->h > 0) {
            $parts[] = $diff->h . ' hours';
        }

        if ($diff->i > 0) {
            $parts[] = $diff->i . ' minutes';
        }

        $followupText = implode(' ', $parts);  // example: "2 days 3 hours 10 minutes"

        // if nothing changed (same minute)
        if ($followupText == '') {
            $followupText = '0 minutes';
        }

        // store simple minutes also (optional)
        $followupMinutes = now()->diffInMinutes($lead->created_at);

        StudentByAgent::where('id', $request->student_id)->update([
            'next_calling_date'        => $request->next_calling_date,
            'lead_status'              => $request->lead_status,
            'intake'                   => $request->intake,
            'intake_year'              => $request->intake_year,
            'student_comment'          => $request->comment,
            'follow_up_delay_minutes'  => $followupMinutes,   // numeric value
            'follow_up_delay_text'     => $followupText,      // formatted string
            'updated_at'               => now(),
        ]);
        if ($request->paymentMode == 'Cash' || $request->paymentMode == 'Cheque' || $request->paymentMode == 'Bank') {
            if ($request->discount || $request->panding) {
                $discount = $request->discount ?? 0;

                $panding = $request->panding ?? 0;
                $amount = $request->amount - $discount - $panding;
            } else {
                $discount = 0;
                $amount = $request->amount;
            }
            $email = StudentByAgent::where('id', $request->student_id)->pluck('email')->first();
            $name = StudentByAgent::where('id', $request->student_id)->pluck('name')->first();

            //  dd(  $email);

            $payments = PaymentsLink::create([
                'token'                    => $this->generateToken() ?? null,
                'user_id'                => $request->student_id ?? null,
                'email'                    => $email ?? null,
                'payment_type'            => $request->payment_type ?? null,
                'sub_service'           => isset($request->sub_service) ? implode(',', $request->sub_service) : null,
                'is_discount'            => $request->is_discount ?? 0,
                'discount'                => $request->discount ?? 0,
                'payment_type_remarks'     => "",
                'payment_mode'          => $request->paymentMode ?? null,
                'master_service'        => $request->paymentType,
                'payment_mode_remarks'     => "",
                'amount'                 => $amount,
                'fallowp_unique_id' => $this->uniqidgenrate(),
                'due_date' => $request->due_date ?? 0,
                'is_panding' => $request->is_panding ?? 0,
                'panding' => $request->panding ?? 0,

            ]);
            $studentdata = [
                'name' => $name,

            ];


            $attachmentPath = public_path('frontend/studentPraposel.pdf');

            $attachmentName = 'studentPraposel.pdf';

            // Mail::to($email)->send(new StudentPraposelMail($studentData, $attachmentPath, $attachmentName));
            Mail::mailer('bravo')->to($studentdata->email)->send(new StudentPraposelMail($studentdata, $attachmentPath, $attachmentName));

            Payment::create([
                'payment_id' => $payments->id ?? null,
                'payment_method' => $request->payment_mode ?? null,
                'currency' => null,
                'fallowp_unique_id' => $payments->fallowp_unique_id,
                'customer_name' => $request->name ?? null,
                'user_id' => $request->student_id ?? null,
                'customer_email' => $email ?? null,
                'amount' => $amount ?? null,
                'payment_status' => 'success',
                'json_response' => 'null',

            ]);
        }
        $data = [
            'student_id' => $request->student_id,
            'status' => $request->lead_status ?? null,
            'paymentType' => $request->paymentType ?? null,
            'paymentTypeRemarks' => $request->paymentTypeRemarks ?? null,
            'paymentMode' => $request->paymentMode ?? null,
            'paymentModeRemarks' => $request->paymentModeRemarks ?? null,
            'intake' => $request->intake ?? null,
            'intake_year' => $request->intake_year ?? null,
            'user_id' => Auth::user()->id,
            'comment' => $request->comment ?? null,
            'next_calling_date' => $request->next_calling_date,
            'amount' => $request->amount ?? null,
            'fallowp_unique_id' => isset($payments) ? $payments->fallowp_unique_id : $uniqueId,
            'bankName' => $request->bankName ?? null,
            'accountNo' => $request->accountNo ?? null,
            'ifscCode' => $request->ifscCode ?? null,
            'sub_service'  => isset($request->sub_service) ? implode(',', $request->sub_service) : null,
            'is_discount' => $request->is_discount ?? 0,
            'discount'  => $request->discount ?? 0,
            'created_at' => now(),
            'due_date' => $request->due_date ?? 0,
            'is_panding' => $request->is_panding ?? 0,
            'panding' => $request->panding ?? 0,

        ];
        DB::table('user_follow_up')->insert($data);
        return response()->json(['message' => 'Data Submitted Successfully ']);
    }

    public function add_user_follow_up(Request $request)
    {
        $status = $request->input('lead_status');
        $closed = in_array($status, [7, '7'], true);
        $mode = $request->input('paymentMode');
        $comment = $request->input('comment');
        if (is_string($comment)) {
            $request->merge(['comment' => preg_replace('/^\s+|\s+$/u', '', $comment) ?? trim($comment)]);
        }

        $rules = [
            'student_id' => ['required', 'integer', 'exists:student_by_agent,id'],
            'lead_status' => ['required', 'integer', 'exists:' . (new MasterLeadStatus)->getTable() . ',id'],
            'next_calling_date' => [$closed || in_array($status, [5, '5'], true) ? 'nullable' : 'required', 'date'],
            'comment' => [$closed ? 'required' : 'nullable', 'string'],
        ];
        if ($closed) {
            $rules += [
                'paymentType' => ['required', 'integer'],
                'amount' => ['required', 'numeric', 'gt:0', 'max:2147483647', 'regex:/^\d+(?:\.0{1,2})?$/D'],
                'discount' => ['nullable', 'numeric', 'min:0', 'max:2147483647', 'regex:/^\d+(?:\.0{1,2})?$/D'],
                'panding' => ['nullable', 'numeric', 'min:0', 'max:2147483647', 'regex:/^\d+(?:\.0{1,2})?$/D'],
                'due_date' => ['required_if:is_panding,1', 'nullable', 'date'],
                'paymentMode' => ['required', 'in:Online,Cash,Cheque,Bank,COD'],
                'paymentModeRemarks' => [in_array($mode, ['Cash', 'Cheque', 'COD'], true) ? 'required' : 'nullable', 'string'],
                'bankName' => [$mode === 'Bank' ? 'required' : 'nullable', 'string'],
                'accountNo' => [$mode === 'Bank' ? 'required' : 'nullable', 'string'],
                'ifscCode' => [$mode === 'Bank' ? 'required' : 'nullable', 'string'],
            ];
        }

        $validator = Validator::make($request->all(), $rules, [
            'amount.regex' => 'Enter a whole-rupee amount.',
            'discount.regex' => 'Enter a whole-rupee discount.',
            'panding.regex' => 'Enter a whole-rupee pending amount.',
        ], [
            'paymentType' => 'service',
            'paymentMode' => 'payment mode',
            'paymentModeRemarks' => 'payment details',
            'bankName' => 'bank name',
            'accountNo' => 'account number',
            'ifscCode' => 'IFSC code',
            'panding' => 'pending amount',
        ]);
        if ($closed) {
            $validator->after(function ($validator) use ($request) {
                $errors = $validator->errors();
                if (!$errors->has('paymentType')) {
                    $service = MasterService::where('status', 1)->where('amount', '>', 0)->find($request->paymentType);
                    if (!$service) {
                        $errors->add('paymentType', 'Select an active payment service.');
                    } elseif (!$errors->has('amount') && (int) $request->amount !== (int) $service->amount) {
                        $errors->add('amount', 'The amount must match the selected service price.');
                    }
                }
                if (!$errors->hasAny(['amount', 'discount', 'panding'])) {
                    $discount = (int) $request->discount;
                    $pending = (int) $request->panding;
                    if ($discount >= (int) $request->amount) {
                        $errors->add('discount', 'The discount must leave a positive payment amount.');
                    } elseif ((int) $request->amount - $discount - $pending <= 0) {
                        $errors->add('panding', 'The pending amount must leave a positive payment amount.');
                    }
                    if ($pending > 0 && blank($request->due_date) && !$errors->has('due_date')) {
                        $errors->add('due_date', 'Enter a due date for the pending amount.');
                    }
                }
            });
        }
        if ($validator->fails()) {
            return response()->json(['message' => 'Check the highlighted fields.', 'errors' => $validator->errors()], 422);
        }

        $validated = $validator->validated();
        $lead = StudentByAgent::findOrFail($validated['student_id']);
        $uniqueId = $this->uniqidgenrate();
        $paymentMode = $closed ? $mode : null;
        $serviceId = $closed ? (int) $request->paymentType : null;
        $subServices = $closed
            ? \App\Models\SubService::where('master_service_id', $serviceId)->pluck('id')->implode(',')
            : null;
        // The follow-up gross, discount and pending columns store whole rupees.
        $gross = $closed ? (int) $validated['amount'] : null;
        $discount = (int) ($validated['discount'] ?? 0);
        $pending = (int) ($validated['panding'] ?? 0);
        $amount = $closed ? $gross - $discount - $pending : null;
        $diff = $lead->created_at->diff(now());

        $parts = [];
        if ($diff->d > 0) $parts[] = $diff->d . ' days';
        if ($diff->h > 0) $parts[] = $diff->h . ' hours';
        if ($diff->i > 0) $parts[] = $diff->i . ' minutes';

        $followupText = $parts ? implode(' ', $parts) : '0 minutes';
        $followupMinutes = now()->diffInMinutes($lead->created_at);

        // Everything that must be atomic: the follow-up itself must never be lost just
        // because a mail send fails afterwards, so all DB writes commit first and the
        // mail (which can legitimately fail — SMTP down, bad address, etc.) is sent
        // after commit, in its own try/catch, below.
        $onlineMail = null;   // ['to' => ..., 'data' => [...]] — Online payment-link email to send after commit
        $offlineMail = null;  // ['to' => ..., 'data' => (object)[...]] — Cash/Cheque/Bank receipt email to send after commit
        $paymentsLink = null; // the PaymentsLink row created in this request, if any

        try {
            DB::beginTransaction();

            // ============== ONLINE PAYMENT ===================
            if ($paymentMode === 'Online') {
                $token       = $this->generateToken();

                $paymentsLink = PaymentsLink::create([
                    'token'                => $token,
                    'app_id'              => $request->student_id,
                    'user_id'              => $request->student_id,
                    'email'                => $lead->email,
                    'payment_type'         => $serviceId,
                    'sub_service'          => $subServices ?: null,
                    'is_discount'          => (int) ($discount > 0),
                    'discount'             => $discount,
                    'payment_type_remarks' => "",
                    'payment_mode'         => $paymentMode,
                    'payment_mode_remarks' => $request->paymentModeRemarks ?? '',
                    'amount'               => $amount,
                    'expired_in'           => date('Y-m-d H:i:s', strtotime('+ 10 days')),
                    'fallowp_unique_id'    => $uniqueId,
                    'due_date'             => $request->due_date ?? 0,
                    'is_panding'           => 0,
                    'panding'              => $pending,
                    'master_service'       => $serviceId,
                ]);

                $onlineMail = [
                    'to' => $lead->email,
                    'data' => [
                        'name'         => $lead->name,
                        'payment_link' => url('/pay-now/c?token=' . $token),
                        'amount'       => ($amount * 3 / 100) + $amount,
                    ],
                ];
            }

            // Update lead follow-up data
            StudentByAgent::where('id', $request->student_id)->update([
                'next_calling_date'       => $request->next_calling_date,
                'lead_status'             => $request->lead_status,
                'intake'                  => $request->intake,
                'intake_year'             => $request->intake_year,
                'student_comment'         => $request->comment,
                'follow_up_delay_minutes' => $followupMinutes,
                'follow_up_delay_text'    => $followupText,
                'updated_at'              => now(),
            ]);

            // ============== CASH / CHEQUE / BANK PAYMENT (collected already, not a link to deliver) ===================
            if ($paymentMode !== null && $paymentMode !== 'Online') {
                $paymentsLink = PaymentsLink::create([
                    'token'                => $this->generateToken(),
                    'user_id'              => $request->student_id,
                    'app_id'              => $request->student_id,
                    'email'                => $lead->email,
                    'payment_type'         => $serviceId,
                    'sub_service'          => $subServices ?: null,
                    'is_discount'          => (int) ($discount > 0),
                    'discount'             => $discount,
                    'payment_type_remarks' => "",
                    'payment_mode'         => $paymentMode,
                    'master_service'       => $serviceId,
                    'payment_mode_remarks' => $request->paymentModeRemarks ?? '',
                    'amount'               => $amount,
                    'fallowp_unique_id'    => $this->uniqidgenrate(),
                    'due_date'             => $request->due_date,
                    'is_panding'           => 0,
                    'panding'              => $pending,
                    'link_status'          => 'paid',
                    'link_sent_at'          => now(),
                ]);

                Payment::create([
                    'payment_id'        => $paymentsLink->id,
                    'payment_method'    => $paymentMode,
                    'currency'          => null,
                    'fallowp_unique_id' => $paymentsLink->fallowp_unique_id,
                    'customer_name'     => $lead->name,
                    'user_id'           => $request->student_id,
                    'customer_email'    => $lead->email,
                    'amount'            => $amount,
                    'payment_status'    => 'success',
                    'json_response'     => null,
                ]);

                $offlineMail = ['to' => $lead->email, 'data' => (object) ['name' => $lead->name, 'email' => $lead->email]];
            }

            //============== FOLLOW-UP SAVE ===================
            $data = [
                'student_id'          => $request->student_id,
                'status'              => $request->lead_status,
                'paymentType'         => $serviceId,
                'paymentTypeRemarks'  => $request->paymentTypeRemarks,
                'paymentMode'         => $paymentMode,
                'paymentModeRemarks'  => $closed ? $request->paymentModeRemarks : null,
                'intake'              => $request->intake,
                'intake_year'         => $request->intake_year,
                'user_id'             => Auth::user()->id,
                'comment'             => $request->comment,
                'next_calling_date'   => $request->next_calling_date,
                'amount'              => $gross,
                'fallowp_unique_id'   => $paymentsLink?->fallowp_unique_id ?? $uniqueId,
                'bankName'            => $request->bankName,
                'accountNo'           => $request->accountNo,
                'ifscCode'            => $request->ifscCode,
                'sub_service'         => $subServices ?: null,
                'is_discount'         => (int) ($discount > 0),
                'discount'            => $discount,
                'created_at'          => now(),
                'due_date'            => $request->due_date ?? 0,
                'is_panding'          => 0,
                'panding'             => $pending,
            ];
            DB::table('user_follow_up')->insert($data);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Follow up save error: ' . $e->getMessage(), ['request' => $request->all()]);
            return response()->json(['message' => 'Server error saving follow up'], 500);
        }

        // Everything above is committed. A mail failure from here on must never look
        // like the follow-up/payment failed to save — it only flips the link's status.
        $linkFailed = false;

        if ($onlineMail) {
            try {
                Mail::mailer('bravo')->to($onlineMail['to'])->send(new PaymentLinkEmail($onlineMail['data']));
                $paymentsLink->forceFill([
                    'link_status'  => 'sent',
                    'link_sent_at' => now(),
                    'link_channel' => 'email',
                    'link_error'   => null,
                ])->save();
            } catch (\Throwable $e) {
                \Log::error('Payment link email failed: ' . $e->getMessage(), ['payments_link_id' => $paymentsLink->id]);
                $paymentsLink->forceFill([
                    'link_status' => 'failed',
                    'link_error'  => $e->getMessage(),
                ])->save();
                $linkFailed = true;
            }
        }

        if ($offlineMail) {
            try {
                Mail::to($offlineMail['to'])->send(new StudentPraposelMail($offlineMail['data']));
            } catch (\Throwable $e) {
                // Payment is already recorded as paid above; a receipt-email failure
                // doesn't change that, so link_status stays 'paid' — just log it.
                \Log::error('Payment receipt email failed: ' . $e->getMessage(), ['payments_link_id' => $paymentsLink?->id]);
            }
        }

        return response()->json([
            'message' => $linkFailed
                ? 'Follow-up saved. The payment link failed to send — resend it from the Payments tab.'
                : 'Data Submitted Successfully',
            'link_failed' => $linkFailed,
            'payment_link' => ($paymentsLink && $paymentMode === 'Online') ? url('/pay-now/c?token=' . $paymentsLink->token) : null,
        ]);
    }



    public function payment_view_old(Request $request)
    {

        $token = $request->token;
        $paymentLink = PaymentsLink::where('token', $token)->first();
        if (!$paymentLink) {
            Session::put('error', 'Token Expired');
            return redirect()->back();
        }
        if (!$paymentLink->user_id) {
            Session::put('error', 'User ID Not Found');
            return redirect()->back();
        }
        $student_name = StudentbyAgent::where('email', $paymentLink->email)->select('name')->first();
        $oamount = round($paymentLink->amount * 2.5 / 100 + $paymentLink->amount);
        $data = [
            'fallowp_unique_id' => $paymentLink->fallowp_unique_id,
            'user_id' => $paymentLink->user_id,
            'email' => $paymentLink->email,
            'amount' => $oamount,
            'name' => $student_name->name
        ];



        return view('admin.leads.payment-view', compact('data'));
    }

    public function payment_view(Request $request)
    {


    $token = $request->token;

    $paymentLink = PaymentsLink::where('token', $token)->first();

    if (!$paymentLink) {
    Session::flash('error', 'Token Expired');
    return redirect()->back();
    }

    if (!$paymentLink->user_id) {
    Session::flash('error', 'User ID Not Found');
    return redirect()->back();
    }

    $student = StudentbyAgent::where('email', $paymentLink->email)
    ->select('name')
    ->first();


   if ((int)$paymentLink->is_panding === 1 && $paymentLink->panding > 0) {
    $baseAmount = $paymentLink->panding;
} else {
    $baseAmount = $paymentLink->amount;
}

    $amount = round(
        $baseAmount + ($baseAmount * 3 / 100)
    );

    // $amount = round(
    // $paymentLink->amount +
    // ($paymentLink->amount * 2.5 / 100)
    // );

    $api = new Api(
    env('RAZORPAY_API_KEY'),
    env('RAZORPAY_API_SECRET')
    );

    $order = $api->order->create([
    'receipt' => $paymentLink->fallowp_unique_id,
    'amount' => $amount * 100,
    'currency' => 'INR',
    'notes' => [
        'user_id' => $paymentLink->user_id,
        'fallowp_unique_id' => $paymentLink->fallowp_unique_id,
    ]
    ]);

    $data = [
    'order_id' => $order['id'],
    'fallowp_unique_id' => $paymentLink->fallowp_unique_id,
    'user_id' => $paymentLink->user_id,
    'email' => $paymentLink->email,
    'amount' => $amount,
    'name' => $student->name ?? ''
    ];

    return view('admin.leads.payment-view', compact('data'));
    }


     public function store(Request $request)
    {
        DB::beginTransaction();

        try {

            $paymentResponse = $request->response;

            $api = new Api(
                env('RAZORPAY_API_KEY'),
                env('RAZORPAY_API_SECRET')
            );

            $attributes = [

                'razorpay_order_id' =>
                    $paymentResponse['razorpay_order_id'],

                'razorpay_payment_id' =>
                    $paymentResponse['razorpay_payment_id'],

                'razorpay_signature' =>
                    $paymentResponse['razorpay_signature']
            ];

            $api->utility->verifyPaymentSignature($attributes);

            $payment = $api->payment->fetch(
                $paymentResponse['razorpay_payment_id']
            );

            $alreadyExists = Payment::where(
                'payment_id',
                $payment->id
            )->first();

            if ($alreadyExists) {

                DB::commit();

                return response()->json([
                    'success' => true
                ]);
            }

            Payment::create([

                'payment_id'        => $payment->id,

                'payment_method'    => $payment->method,

                'currency'          => $payment->currency,

                'fallowp_unique_id' =>
                    $paymentResponse['fallowp_unique_id'],

                'customer_name' =>
                    $paymentResponse['name'],

                'user_id' =>
                    $paymentResponse['user_id'],

                'customer_email' =>
                    $payment->email,

                'amount' =>
                    $payment->amount / 100,

                'payment_status' =>
                    $payment->status,

                'json_response' =>
                    json_encode($payment->toArray())
            ]);

            DB::commit();

            return response()->json([
                'success' => true
            ]);

        } catch (\Exception $e) {

            DB::rollBack();

            Log::error('PAYMENT ERROR', [
                'message' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }



    public function success()
    {
        return view('admin.leads.payment-success');

    }


    public function failure(Request $request)
    {
        DB::beginTransaction();
        try {
            $responseData = $request->input('response', []);
            $errorData = $responseData['error'] ?? [];
            Payment::create([
                'payment_id' => $errorData->id,
                'payment_method' => $errorData->method,
                'currency' => $errorData->currency,
                'fallowp_unique_id' => $errorData->token,
                'customer_email' => $errorData->email,
                'amount' => $errorData->amount,
                'status' => 'failed',
                'json_response' => json_encode((array) $errorData)
            ]);
            DB::commit();
            return response()->json(['success' => true, 'message' => 'Payment failure recorded']);
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error('PAYMENT_FAILURE_ERROR: ' . $th->getMessage());
            return response()->json(['success' => false, 'error' => 'Internal Server Error'], 500);
        }
    }


    public function paymentfailure()
    {
        return view('admin.leads.payment-failure');
    }

    public function oel_360_old(Request $request)
    {
        $studentData = Student::query();
        $user = Auth::user();

        if (Auth::user()->hasRole('Administrator')) {
            $sub_agents = User::where('admin_type', 'sub_agent')->select('id', 'email', 'name')->get();
            $agents = User::where('admin_type', 'agent')->select('id', 'email', 'name')->get();
        } else {
            $sub_agents = User::where('admin_type', 'sub_agent')->select('id', 'email', 'name')->where('added_by', Auth::user()->id)->get();
            $agents = User::where('admin_type', 'agent')->select('id', 'email', 'name')->where('added_by', Auth::user()->id)->get();
            $visa = User::where('admin_type', 'visa')->select('id', 'email', 'name')->where('added_by', Auth::user()->id)->get();
        }

        if ($user->hasRole('agent')) {
            $studentData->where(function ($query) use ($user) {
                $query->Where('student.added_by_agent_id', $user->id)
                    ->orWhere('student.added_by', $user->id);
            });
        }

        if ($user->hasRole('sub_agent')) {
            $studentData->where(function ($query) use ($user) {
                $query->Where('student.added_by', $user->id);
            });
        }


        if ($request->first_name) {
            $studentData->where('student.first_name', 'LIKE', "%$request->first_name%");
        }
        if ($request->email) {
            $studentData->where('student.email', 'LIKE', "%$request->email%");
        }
        if ($request->subagent_id) {
            $studentData->where('student.added_by', '=', $request->subagent_id);  // Exact match for subagent_id
        }
        if ($request->agent_id) {
            $studentData->where('student.added_by', '=', $request->agent_id);  // Exact match for agent_id
        }


        if ($user->hasRole('visa')) {
            // $studentData = Student::query();
            $studentData = $studentData
                ->join('users', 'users.id', '=', 'student.added_by')
                ->join('student_by_agent', 'student_by_agent.student_user_id', '=', 'student.user_id')
                ->join('payments', 'payments.customer_email', '=', 'student.email')
                ->join('tbl_three_sixtee', 'tbl_three_sixtee.sba_id', '=', 'student.id')
                ->join('payments_link', 'payments_link.fallowp_unique_id', '=', 'payments.fallowp_unique_id')
                ->where('student.status_threesixty', 1)
                ->where('student.profile_complete', 1)
                ->where('tbl_three_sixtee.visa_application', 'Accepted')
                ->select(
                    'student.email',
                    'student.user_id',
                    'student.first_name',
                    'student.last_name',
                    'student.status_threesixty',
                    'student.profile_complete',
                    DB::raw('MAX(users.name) as added_by_name'),
                    DB::raw('MAX(users.email) as added_by_email'),
                    DB::raw('MAX(payments.id) as payment_id'),
                    DB::raw('MAX(payments.amount) as payment_amount'),
                    DB::raw('MAX(payments.payment_status) as payment_status'),
                    DB::raw('MAX(tbl_three_sixtee.visa_application) as visa_application')
                )
                ->groupBy(
                    'student.email',
                    'student.user_id',
                    'student.first_name',
                    'student.last_name',
                    'student.status_threesixty',
                    'student.profile_complete'
                )
                ->paginate(15);
        } elseif ($user->hasRole('Application Punching')) {
            // $studentData = Student::query();
            $studentData = $studentData
                ->join('users', 'users.id', '=', 'student.added_by')
                ->join('student_by_agent', 'student_by_agent.student_user_id', '=', 'student.user_id')
                ->join('payments', 'payments.customer_email', '=', 'student.email')
                ->join('payments_link', 'payments_link.fallowp_unique_id', '=', 'payments.fallowp_unique_id')
                ->join('tbl_three_sixtee', 'tbl_three_sixtee.sba_id', '=', 'student.id')

                ->where('student.status_threesixty', 1)
                ->where('student.profile_complete', 1)

                ->where('tbl_three_sixtee.application_punching', 1)
                ->select(
                    'student.email',
                    'student.user_id',
                    'student.first_name',
                    'student.last_name',
                    'student.status_threesixty',
                    'student.profile_complete',
                    DB::raw('MAX(users.name) as added_by_name'),
                    DB::raw('MAX(users.email) as added_by_email'),
                    DB::raw('MAX(payments.id) as payment_id'),
                    DB::raw('MAX(payments.amount) as payment_amount'),
                    DB::raw('MAX(payments.payment_status) as payment_status'),
                    DB::raw('MAX(tbl_three_sixtee.application_punching) as application_punching')


                )
                ->groupBy(
                    'student.email',
                    'student.user_id',
                    'student.first_name',
                    'student.last_name',
                    'student.status_threesixty',
                    'student.profile_complete'
                )
                ->paginate(15);

            // dd($studentData);
        } else {
            // $studentData = Student::query();
            $studentData = $studentData
                ->join('users', 'users.id', '=', 'student.added_by')
                ->join('student_by_agent', 'student_by_agent.student_user_id', '=', 'student.user_id')
                ->join('payments', 'payments.customer_email', '=', 'student.email')
                ->join('payments_link', 'payments_link.fallowp_unique_id', '=', 'payments.fallowp_unique_id')
                ->where('student.status_threesixty', 1)
                ->where('student.profile_complete', 1)
                ->select(
                    'student.email',
                    'student.user_id',
                    'student.first_name',
                    'student.last_name',
                    'student.status_threesixty',
                    'student.profile_complete',
                    DB::raw('MAX(users.name) as added_by_name'),
                    DB::raw('MAX(users.email) as added_by_email'),
                    DB::raw('MAX(payments.id) as payment_id'),
                    DB::raw('MAX(payments.amount) as payment_amount'),
                    DB::raw('MAX(payments.payment_status) as payment_status')
                )
                ->groupBy(
                    'student.email',
                    'student.user_id',
                    'student.first_name',
                    'student.last_name',
                    'student.status_threesixty',
                    'student.profile_complete'
                )
                ->paginate(15);
        }

        $master_service = MasterService::select('name', 'id')->get();
        return view('admin.leads.oel-360', compact('studentData', 'sub_agents', 'master_service', 'agents'));
    }


    public function oel_360(Request $request)
{
    $studentData = Student::query();

    $user = Auth::user();

    /*
    |--------------------------------------------------------------------------
    | SUB AGENTS & AGENTS
    |--------------------------------------------------------------------------
    */

    if ($user->hasRole('Administrator')) {

        $sub_agents = User::where('admin_type', 'sub_agent')
            ->select('id', 'email', 'name')
            ->get();

        $agents = User::where('admin_type', 'agent')
            ->select('id', 'email', 'name')
            ->get();

    } else {

        $sub_agents = User::where('admin_type', 'sub_agent')
            ->where('added_by', $user->id)
            ->select('id', 'email', 'name')
            ->get();

        $agents = User::where('admin_type', 'agent')
            ->where('added_by', $user->id)
            ->select('id', 'email', 'name')
            ->get();
    }


    /*
    |--------------------------------------------------------------------------
    | ROLE FILTER
    |--------------------------------------------------------------------------
    */

    if ($user->hasRole('agent')) {

        $studentData->where(function ($query) use ($user) {

            $query->where('student.added_by_agent_id', $user->id)
                  ->orWhere('student.added_by', $user->id);
        });
    }

    if ($user->hasRole('sub_agent')) {

        $studentData->where('student.added_by', $user->id);
    }


    /*
    |--------------------------------------------------------------------------
    | SEARCH FILTER
    |--------------------------------------------------------------------------
    */

    if ($request->first_name) {

        $studentData->where(
            'student.first_name',
            'LIKE',
            '%' . $request->first_name . '%'
        );
    }

    if ($request->email) {

        $studentData->where(
            'student.email',
            'LIKE',
            '%' . $request->email . '%'
        );
    }

    if ($request->subagent_id) {

        $studentData->where(
            'student.added_by',
            $request->subagent_id
        );
    }

    if ($request->agent_id) {

        $studentData->where(
            'student.added_by_agent_id',
            $request->agent_id
        );
    }


    /*
    |--------------------------------------------------------------------------
    | MAIN QUERY
    |--------------------------------------------------------------------------
    */

    $studentData = $studentData

        ->join('users', 'users.id', '=', 'student.added_by')

        /*
        |--------------------------------------------------------------------------
        | FIX DUPLICATE student_by_agent RECORDS
        |--------------------------------------------------------------------------
        */

        ->join(DB::raw('
            (
                SELECT MAX(id) as id, student_user_id
                FROM student_by_agent
                GROUP BY student_user_id
            ) as sba_latest
        '), function ($join) {

            $join->on(
                'sba_latest.student_user_id',
                '=',
                'student.user_id'
            );
        })

        ->join(
            'student_by_agent',
            'student_by_agent.id',
            '=',
            'sba_latest.id'
        )

        ->leftJoin(
            'payments',
            'payments.customer_email',
            '=',
            'student.email'
        )

        ->leftJoin(
            'payments_link',
            'payments_link.fallowp_unique_id',
            '=',
            'payments.fallowp_unique_id'
        )

        ->where('student.status_threesixty', 1)

        ->where('student.profile_complete', 1);


    /*
    |--------------------------------------------------------------------------
    | VISA FILTER
    |--------------------------------------------------------------------------
    */

    if ($user->hasRole('visa')) {

        $studentData->join(
            'tbl_three_sixtee',
            'tbl_three_sixtee.sba_id',
            '=',
            'student.id'
        )
        ->where(
            'tbl_three_sixtee.visa_application',
            'Accepted'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | APPLICATION PUNCHING FILTER
    |--------------------------------------------------------------------------
    */

    if ($user->hasRole('Application Punching')) {

        $studentData->join(
            'tbl_three_sixtee',
            'tbl_three_sixtee.sba_id',
            '=',
            'student.id'
        )
        ->where(
            'tbl_three_sixtee.application_punching',
            1
        );
    }


    /*
    |--------------------------------------------------------------------------
    | FINAL SELECT
    |--------------------------------------------------------------------------
    */

    $studentData = $studentData

        ->select(

            'student.id',

            DB::raw('MAX(student.email) as email'),

            DB::raw('MAX(student.user_id) as user_id'),

            DB::raw('MAX(student.first_name) as first_name'),

            DB::raw('MAX(student.last_name) as last_name'),

            DB::raw('MAX(student.status_threesixty) as status_threesixty'),

            DB::raw('MAX(student.profile_complete) as profile_complete'),

            DB::raw('MAX(users.name) as added_by_name'),

            DB::raw('MAX(users.email) as added_by_email'),

            DB::raw('MAX(payments.id) as payment_id'),

            DB::raw('MAX(payments.amount) as payment_amount'),

            DB::raw('MAX(payments.payment_status) as payment_status')
        )

        ->groupBy('student.id')

        ->orderByDesc('student.id')

        ->paginate(15);


    /*
    |--------------------------------------------------------------------------
    | MASTER SERVICE
    |--------------------------------------------------------------------------
    */

    $master_service = MasterService::select('name', 'id')->get();


    /*
    |--------------------------------------------------------------------------
    | RETURN VIEW
    |--------------------------------------------------------------------------
    */

    return view(
        'admin.leads.oel-360',
        compact(
            'studentData',
            'sub_agents',
            'master_service',
            'agents'
        )
    );
}

    







    public function lead_details(Request $request)
    {

        // $leadDetails = StudentByAgent::with('caste_data', 'subject', 'country', 'state')->where('student_user_id', $request->lead_id)->first();

        $leadDetails = Student::where('user_id', $request->lead_id)->first();


        return response()->json($leadDetails);
    }

    public function aply_360($id = null)
    {

        $user = Auth::user();
        if ($user->hasRole('student')) {
            $studentDetails = Student::where('user_id', $user->id)->first();
        } else {

            $studentDetails = Student::where('user_id', $id)->first();
        }
        if (!$studentDetails) {

            return view('errors.404');
        }

        $leadDetails = StudentByAgent::with('caste_data', 'subject', 'country', 'state')->orwhere('student_user_id', $id)->first();


        if (!$leadDetails || !$studentDetails) {
            return view('errors.404');
        }
        $university = University::where('is_approved', 1)->get();

        $course = DB::table('program')->where('is_approved', 1)->first();

        $threesixtee = DB::table('tbl_three_sixtee')->Where('user_id', $id)->first();


        $student_course_exit = PaymentsLink::where('payments_link.user_id', $studentDetails->user_id)->join('payments', 'payments.fallowp_unique_id', '=', 'payments_link.fallowp_unique_id')->where('payments.payment_status', 'success')->pluck('program_id')->toArray();
        $student_course_exit = $student_course_exit ?? [];
        $student_university = Program::whereIn('id', $student_course_exit)->where('is_approved', 1)->pluck('school_id')->toArray();

        $uniqueId = PaymentsLink::where('user_id', $studentDetails->user_id)
            ->whereNotNull('fallowp_unique_id')
            ->pluck('fallowp_unique_id')
            ->toArray();
        if ($uniqueId) {
            $about_payment = Payment::with('PaymentLink:id,user_id,fallowp_unique_id,program_id,master_service')
                ->whereIn('fallowp_unique_id', $uniqueId)
                ->where('payment_status', 'success')
                ->get();
            $programIds = [];
            foreach ($about_payment as $payment) {
                $programIds[] = $payment->PaymentLink->program_id;
            }
            $selected_university = Program::whereIn('id', $programIds)->where('is_approved', 1)->pluck('school_id')->toArray();
        } else {
            $programIds = [];
            $selected_university = [];
        }
        $visa_document = VisaDocument::get();
        $visa_sub_document_three = VisaSubDocument::where('id', $threesixtee->visa_sub_document_type ?? null)->first();
        if ($threesixtee) {
            $agent = DB::table('agents')->get();
            $university_id = explode(',', $threesixtee->college);
            $three_course_id = explode(',', $threesixtee->courses);
            $student_course_id = explode(',', $studentDetails->pref_subjects);
            $course_id = array_unique(array_merge($programIds ?? null));
            $university_in_three_sixtee = University::wherein('id', array_merge($selected_university ?? null))->where('is_approved', 1)->get();


            $course_in_three_sixtee = DB::table('program')->wherein('id', $course_id)->get();


            $table_three_sixtee_image = DB::table('tbl_three_sixtee_image')->where('image_type', 'offer')->where('sba_id', $id)->get();
        } else {
            $agent = DB::table('agents')->get();
            $university_id = null;
            $course_id = null;
            $university_in_three_sixtee = University::wherein('id', $selected_university ?? [])->where('is_approved', 1)->get() ?? null;
            $course_in_three_sixtee = DB::table('program')->wherein('id', $student_course_exit ?? [])->get() ?? null;
            $table_three_sixtee_image = null;
        }

        $paymentStatuses = MasterService::pluck('id', 'name');

        $paymentStatusDone = [];

        foreach ($paymentStatuses as $masterService => $paymentStatus) {
            // Get the student's email based on the user_id
            $student_email = Student::where('user_id', $studentDetails->user_id)->pluck('email')->first();

            // Check if there are payments linked to this student and the current master service
            $checkPayments = PaymentsLink::where('email', $student_email)
                ->where('master_service', $paymentStatus)
                ->get(); // Get all payments for this master service

            if ($checkPayments->isNotEmpty()) {
                $paymentStatusDone[$masterService] = 'Fail'; // Default status is 'Fail'

                // Iterate through all the payments for the current master service
                foreach ($checkPayments as $checkPayment) {
                    // Retrieve the latest payment record associated with the 'fallowp_unique_id' from the checkPayment
                    $paymentDone = Payment::where('customer_email', $student_email)
                        ->where('fallowp_unique_id', $checkPayment->fallowp_unique_id) // Use the 'fallowp_unique_id' from checkPayment
                        ->select('payment_status')
                        ->latest()  // Get the most recent payment
                        ->first();  // Get the first (most recent) result

                    // If any payment status is 'success', set the overall status to 'Done'
                    if ($paymentDone && $paymentDone->payment_status == 'success') {
                        $paymentStatusDone[$masterService] = 'Done';
                        break; // Exit the loop once we find a successful payment
                    }
                }
            } else {
                // If no matching payment is found, set the status to 'Fail'
                $paymentStatusDone[$masterService] = 'Fail';
            }
        }


        return view('admin.leads.apply_oel_360', compact('visa_document', 'visa_sub_document_three', 'leadDetails', 'studentDetails', 'agent', 'table_three_sixtee_image', 'university', 'paymentStatusDone', 'course', 'threesixtee', 'university_in_three_sixtee', 'course_in_three_sixtee'));
    }


    private function applicationStatuses(array $data): array
    {
        $statuses = [];
        foreach ((array) ($data['program_ids'] ?? []) as $program) {
            if (!is_int($program) && !is_string($program)) {
                continue;
            }
            $status = $data[$program . '_application_status'] ?? null;
            if (in_array($status, ['accepted', 'rejected', 'in_progress'], true)) {
                $statuses[$program] = $status;
            }
        }
        ksort($statuses);

        return $statuses;
    }

    public function store_lead_360(Request $request)
    {

        $id = Student::where('user_id', $request->sba_id)->value('id');
        $user_id = $request->sba_id;
        $response = null;
        if ($request->tab1) {
            $validator = Validator::make($request->all(), [
                'collegeValues' => 'required',
                'sba_id' => 'required',
            ]);
            if ($validator->fails()) {
                return response()->json(['status' => false, 'errors' => $validator->errors()], 422);
            }

            $college = implode(',', $request->collegeValues);
            $univerty = DB::table('tbl_three_sixtee')->where('sba_id', $id)->first();
            if ($univerty == NULL) {
                DB::table('tbl_three_sixtee')->insert([
                    'sba_id' => $id,
                    'user_id' => $user_id,
                    'college' => $college,
                    'added_by' => Auth::user()->id,
                ]);
            } else {
                DB::table('tbl_three_sixtee')
                    ->Where('sba_id', $id)
                    ->update([
                        'sba_id' => $id,
                        'user_id' => $user_id,
                        'college' => $college,
                        'added_by' => Auth::user()->id,
                    ]);
            }
            $university = University::whereIn('id', $request->collegeValues)->where('is_approved', 1)->select('id', 'university_name')->get();
            $data = [
                'success' => true,
                'status' => true,
                'university' => $university,
            ];
            return response()->json($data);
        } elseif ($request->tab2) {
            $validator = Validator::make($request->all(), [
                'courseValues' => 'required',
                'sba_id' => 'required',
            ]);
            if ($validator->fails()) {
                return response()->json(['status' => false, 'errors' => $validator->errors()], 422);
            }
            $course = implode(',', $request->courseValues);
            $table_three_sixtee = DB::table('tbl_three_sixtee')->where('sba_id', $id)->first();
            if ($table_three_sixtee == NULL) {
                DB::table('tbl_three_sixtee')->insert([
                    'sba_id' => $id,
                    'user_id' => $user_id,
                    'courses' => $course,
                    'selected_program' => $course
                ]);
            } else {
                DB::table('tbl_three_sixtee')
                    ->Where('sba_id', $id)
                    ->update([
                        'sba_id' => $id,
                        'user_id' => $user_id,
                        'courses' => $course,
                    ]);
                DB::table('tbl_three_sixtee')
                    ->Where('sba_id', $id)
                    ->update([
                        'sba_id' => $id,
                        'user_id' => $user_id,
                        'selected_program' => $course
                    ]);
            }
            $program = Program::whereIn('id', explode(',', $table_three_sixtee->courses))->where('is_approved', 1)->select('id', 'name')->get();
            $response = true;
            $data = [
                'success' => true,
                'status' => $response,
                'program' => $program,
                'table_three_sixtee' => $table_three_sixtee
            ];
            return response()->json($data);
        }
        // elseif ($request->tab3) {
        //     $status = DB::table('tbl_three_sixtee')
        //         ->where('sba_id', $id)
        //         ->first();
        //     if ($status == NULL) {
        //         DB::table('tbl_three_sixtee')->insert([
        //             'sba_id' => $id,
        //             'user_id' => $user_id,
        //             'application' => json_encode($request->all()),
        //             'remarks' => json_encode($request->all()),
        //             'selected_program' => implode(',', $request->program_ids)
        //         ]);
        //     } else {
        //         DB::table('tbl_three_sixtee')
        //             ->Where('sba_id', $id)
        //             ->update([
        //                 'sba_id' => $id,
        //                 'user_id' => $user_id,
        //                 'application' => json_encode($request->all()),
        //                 'remarks' =>  json_encode($request->all()),
        //                 'selected_program' => implode(',', $request->program_ids)
        //             ]);
        //     }


        //     $student = StudentByAgent::where('student_user_id', $request->sba_id)->select('email', 'name')->first();
        //     $threesixetee = DB::table('tbl_three_sixtee')->where('sba_id', $id)->first();

        //     $collegeValues = explode(',', $threesixetee->college);

        //     $courseValues = explode(',', $threesixetee->courses);

        //     $universities = University::whereIn('id', $collegeValues)->pluck('university_name')->implode(', ');

        //     $course_in_three_sixtee = DB::table('course_tags')->wherein('id', $courseValues)->pluck('tag_name')->implode(', ');

        //     $application = json_decode($threesixetee->application);

        //     foreach ($application->program_ids as $key => $value) {
        //         // Get program details for each program id
        //         $program = Program::where('id', $value)->first();

        //         // Get application status and remarks for the specific program
        //         $app_status = $application->{$program->id . '_application_status'};
        //         $app_remarks = $application->{'remarks_' . $program->id};

        //         // Build the course name, status, and remarks data
        //         $programsData[] = [
        //             'name' => $program->name,
        //             'status' => $app_status,
        //             'remarks' => $app_remarks
        //         ];
        //     }

        //     // Prepare the data to send in the email
        //     $data = [
        //         'university' => $universities,
        //         'student' => $student->name,
        //         'courses' => $programsData, // Array of courses with status and remarks
        //     ];
        //      dd($data);
        //     // Check if there's data to send
        //     if ($data) {

        //         Mail::to($student->email)->send(new ApplyOel360Email($data));
        //     }

        //     // Handle the response based on application status
        //     if ($request->application_status == 'rejected') {
        //         $response = 'Rejected';
        //     } else {
        //         $response = true;
        //     }

        //     $acceptedProgramIds = [];
        //     $programIds = $request->input('program_ids', []);
        //     foreach ($programIds as $programId) {
        //         $applicationStatus = $request->input("{$programId}_application_status");

        //         if ($applicationStatus === "accepted") {
        //             $acceptedProgramIds[] = $programId;
        //         }
        //     }
        //     $program = Program::whereIn('id', $acceptedProgramIds)->where('is_approved', 1)->select('id', 'name')->get();
        //     $data = [
        //         'success' => true,
        //         'status' => $response,
        //         'program' => $program
        //     ];
        //     return response()->json($data);
        // } 


        elseif ($request->tab3) {
            $actor = $request->user();
            abort_unless($actor->can('application_status.create'), 403);
            $inWorkspace = $actor->can('student.view')
                && app(StudentController::class)->workspaceAllQuery(new Request(), true)[0]
                    ->where('student.user_id', $user_id)->exists();
            $inReady = !$inWorkspace && $actor->can('oel_360.view')
                && \App\Support\Oel360ReadyQuery::forUser($actor)->where('student.user_id', $user_id)->exists();
            abort_unless($id && ($inWorkspace || $inReady), 404);
            $request->validate(['program_ids' => 'required|array', 'program_ids.*' => 'integer']);

            $status = DB::table('tbl_three_sixtee')
                ->where('sba_id', $id)
                ->first();

            $previous = json_decode($status->application ?? '{}', true) ?: [];
            $statuses = static fn ($data) => array_filter($data,
                static fn ($key) => str_ends_with($key, '_application_status'), ARRAY_FILTER_USE_KEY);
            $notice = $statuses($previous) == $statuses($request->all()) ? [] : [
                'notification_application_version' => (string) \Illuminate\Support\Str::uuid(),
                'notification_application_at' => now(),
            ];
            if ($status == NULL) {
                DB::table('tbl_three_sixtee')->insert($notice + [
                    'sba_id' => $id,
                    'user_id' => $user_id,
                    'application' => json_encode($request->all()),
                    'remarks' => json_encode($request->all()),
                    'selected_program' => implode(',', $request->program_ids),
                    'mail_sent' => 0 // 👈 NEW
                ]);
            } else {
                DB::table('tbl_three_sixtee')
                    ->Where('sba_id', $id)
                    ->update($notice + [
                        'sba_id' => $id,
                        'user_id' => $user_id,
                        'application' => json_encode($request->all()),
                        'remarks' =>  json_encode($request->all()),
                        'selected_program' => implode(',', $request->program_ids)
                    ]);
            }

            $student = StudentByAgent::where('student_user_id', $request->sba_id)
                ->select('email', 'name')->first();

            $threesixetee = DB::table('tbl_three_sixtee')
                ->where('sba_id', $id)->first();

            $collegeValues = explode(',', $threesixetee->college);
            $courseValues = explode(',', $threesixetee->courses);

            $universities = University::whereIn('id', $collegeValues)
                ->pluck('university_name')->implode(', ');

            $course_in_three_sixtee = DB::table('course_tags')
                ->whereIn('id', $courseValues)
                ->pluck('tag_name')->implode(', ');

            $application = json_decode($threesixetee->application);

            $programsData = [];
            $sendMail = false;

            foreach ($application->program_ids as $key => $value) {

                $program = Program::where('id', $value)->first();

                // SAFE KEYS
                $statusKey = $program->id . '_application_status';
                $remarksKey = 'remarks_' . $program->id;

                $app_status = isset($application->$statusKey) ? $application->$statusKey : null;
                $app_remarks = isset($application->$remarksKey) ? $application->$remarksKey : null;

                // mail flag
                if ($app_status === 'accepted') {
                    $sendMail = true;
                }

                $programsData[] = [
                    'name' => $program->name ?? '',
                    'status' => $app_status ?? '',
                    'remarks' => $app_remarks ?? ''
                ];
            }

            // Prepare email data
            $data = [
                'university' => $universities,
                'student' => $student->name,
                'courses' => $programsData,
            ];

            // ❌ REMOVE THIS (warna mail kabhi nahi jayega)


            // ✅ CHECK mail already sent or not
            $alreadySent = DB::table('tbl_three_sixtee')
                ->where('sba_id', $id)
                ->value('mail_sent');

            if ($sendMail && !$alreadySent) {

                Mail::to($student->email)->send(new ApplyOel360Email($data));

                // mark as sent
                DB::table('tbl_three_sixtee')
                    ->where('sba_id', $id)
                    ->update(['mail_sent' => 1]);
            }

            // RESPONSE LOGIC (same as yours)
            if ($request->application_status == 'rejected') {
                $response = 'Rejected';
            } else {
                $response = true;
            }

            $acceptedProgramIds = [];
            $programIds = $request->input('program_ids', []);

            foreach ($programIds as $programId) {
                $applicationStatus = $request->input("{$programId}_application_status");

                if ($applicationStatus === "accepted") {
                    $acceptedProgramIds[] = $programId;
                }
            }

            $program = Program::whereIn('id', $acceptedProgramIds)
                ->where('is_approved', 1)
                ->select('id', 'name')->get();

            $data = [
                'success' => true,
                'status' => $response,
                'program' => $program
            ];

            return response()->json($data);
        } elseif ($request->tab == 'tab4') {


            $status = DB::table('tbl_three_sixtee')->where('sba_id', $id)->first();
            if ($status == NULL) {
                DB::table('tbl_three_sixtee')->insert([
                    'sba_id' =>  $id,
                    'user_id' => $user_id,
                    'joining_date' => $request->joining_date ?? null,
                    'offer_amount' => $request->offer_amount ?? null,
                    'cource_details' => $request->course_details ?? null,
                    'course_details_status' => $request->course_details_status ?? null,
                    'university_details_status' => $request->university_details_status ?? null,

                ]);
            } else {
                DB::table('tbl_three_sixtee')
                    ->Where('sba_id', $id,)
                    ->update([
                        'sba_id' => $id ?? null,
                        'user_id' =>  $user_id ?? null,
                        'joining_date' => $request->joining_date ?? null,
                        'offer_amount' => $request->offer_amount  ?? null,
                        'cource_details' => $request->course_details  ?? null,

                    ]);
            }

            $status = DB::table('tbl_three_sixtee_course_status')->where('sba_id', $id)->where('course_id', $request->course_details_status)->first();

            if ($status == NULL && $request->course_details_status && $request->university_details_status && $request->offer_amount) {
                DB::table('tbl_three_sixtee_course_status')->insert([
                    'sba_id' =>  $id,
                    'user_id' => $user_id,

                    'course_remarks' => $request->offer_amount ?? null,
                    'course_id' => $request->course_details_status ?? null,
                    'university_id' => $request->university_details_status ?? null,

                ]);
            } else {

                $test = DB::table('tbl_three_sixtee_course_status')
                    ->where('sba_id', $id)
                    ->where('user_id', $user_id)
                    ->where('course_id', $request->course_details_status)
                    ->first();

                if (!is_null($id) && !is_null($user_id) && !is_null($request->course_details_status) && !is_null($request->university_details_status) && !is_null($request->offer_amount)) {
                    if ($test) {
                        DB::table('tbl_three_sixtee_course_status')
                            ->where('sba_id', $id)
                            ->where('user_id', $user_id)
                            ->where('course_id', $request->course_details_status)
                            ->update([
                                'sba_id' => $id,
                                'user_id' => $user_id,
                                'course_remarks' => $request->offer_amount,
                                'course_id' => $request->course_details_status,
                                'university_id' => $request->university_details_status,
                            ]);
                    }
                }
            }



            if ($request->hasFile('images')) {
                $files = $request->file('images');
                foreach ($files as $uploadedFile) {
                    // Get the original file name and extension
                    $fileName = time() . '_' . $uploadedFile->getClientOriginalName();
                    $fileExtension = $uploadedFile->getClientOriginalExtension();

                    // Define the path where the file will be stored
                    $filePath = 'imagesapi/' . $fileName;

                    // Validate the file type (images and PDFs only)
                    if (in_array($fileExtension, ['jpg', 'jpeg', 'png', 'gif', 'pdf'])) {
                        // Move the uploaded file to the desired directory
                        $uploadedFile->move(public_path('imagesapi/'), $fileName);

                        // Check if the record with the same program_id and offer already exists
                        $existingRecord = DB::table('tbl_three_sixtee_image')
                            ->where('sba_id', $id)
                            ->where('user_id', $user_id)
                            ->where('selected_course', $request->course_details ?? null)
                            ->where('image_type', 'offer') // Check for 'offer' image type
                            ->first();

                        // If a record exists, update it
                        if ($existingRecord) {
                            DB::table('tbl_three_sixtee_image')
                                ->where('id', $existingRecord->id)  // Use the unique record id
                                ->update([
                                    'image' => $filePath,
                                    'selected_course' => $request->course_details ?? null,  // Optional course details
                                ]);
                        } else {
                            // If no record exists, insert a new one
                            DB::table('tbl_three_sixtee_image')->insert([
                                'sba_id' => $id,
                                'user_id' => $user_id,
                                'image' => $filePath,
                                'image_type' => 'offer',
                                'selected_course' => $request->course_details ?? null,  // Optional course details
                            ]);
                        }
                    } else {
                        // Optionally, you can return an error message if the file type is invalid
                        return response()->json(['error' => 'Invalid file type. Only images and PDFs are allowed.'], 400);
                    }
                }
            }
            $student = StudentByAgent::where('student_user_id', $request->sba_id)->select('email', 'name')->first();

            $table_three_sixtee_image = DB::table('tbl_three_sixtee_image')
                ->join('program', 'tbl_three_sixtee_image.selected_course', '=', 'program.id')
                ->select('tbl_three_sixtee_image.*', 'program.name as program_name', 'program.id as program_id', 'tbl_three_sixtee_image.image')
                ->where('sba_id', $id)->get();

            $data = [
                'success' => true,
                'status' => true,
                'student_name' => $student->name,
                'table_three_sixtee_image' => $table_three_sixtee_image
            ];



            if ($data) {

                // Send email with the program name and other data               
                Mail::to($student->email)->send(new ApplyOel360Offer($data));
            }


            return response()->json($data);
        } elseif ($request->tab5 == 'tab5') {
            $three_sixtee = DB::table('tbl_three_sixtee')->where('sba_id', $id)->first();
            if ($three_sixtee == NULL) {
                DB::table('tbl_three_sixtee')->insert([
                    'sba_id' => $id,
                    'user_id' => $user_id,
                    'visa_document' => $request->visa_document ?? null,
                    'visa_apply_date' => $request->visa_apply_date ?? null,
                    'visa_agent' => $request->visa_agent ?? null,
                    'visa_manual' => $request->visa_manual ?? null,
                    'portal_url' => $request->portal_url ?? null,
                    'portal_email' => $request->portal_email ?? null,
                    'portal_userid' => $request->portal_userid ?? null,
                    'portal_password' => $request->portal_password ?? null,
                    'portal_question' => $request->portal_question ?? null,
                    'portal_answer' => $request->portal_answer ?? null,
                    'visa_document_type' => $request->visa_document_type ?? null,
                    'visa_sub_document_type' => $request->visa_sub_document_type ?? null,
                    'visa_application' => $request->visa_application ?? null
                ]);
            } else {
                DB::table('tbl_three_sixtee')
                    ->Where('sba_id', $id)
                    ->update([
                        'sba_id' => $id,
                        'user_id' => $user_id,
                        'visa_document' => $request->visa_document ?? null,
                        'visa_apply_date' => $request->visa_apply_date ?? null,
                        'visa_agent' => $request->visa_agent ?? null,
                        'visa_manual' => $request->visa_manual ?? null,
                        'portal_url' => $request->portal_url ?? null,
                        'portal_email' => $request->portal_email ?? null,
                        'portal_userid' => $request->portal_userid ?? null,
                        'portal_password' => $request->portal_password ?? null,
                        'portal_question' => $request->portal_question ?? null,
                        'portal_answer' => $request->portal_answer ?? null,
                        'visa_document_type' => $request->visa_document_type ?? null,
                        'visa_sub_document_type' => $request->visa_sub_document_type ?? null,
                        'visa_application' => $request->visa_application ?? null
                    ]);
            }


            if ($request->hasFile('lead_document')) {

                // Get the uploaded file
                $uploadedFile = $request->file('lead_document');

                // Generate a unique name for the file
                $fileName = time() . '_' . $uploadedFile->getClientOriginalName();

                // Determine the file's extension
                $fileExtension = $uploadedFile->getClientOriginalExtension();

                // Define the directory for saving the file
                $filePath = 'imagesapi/' . $fileName;

                // Validate that the file is either an image or a PDF
                if (in_array($fileExtension, ['jpg', 'jpeg', 'png', 'gif', 'pdf'])) {
                    // Move the uploaded file to the correct folder
                    $uploadedFile->move(public_path('imagesapi/'), $fileName);

                    // Insert the record into the database
                    DB::table('tbl_three_sixtee_image')->insert([
                        'sba_id' => $id,
                        'user_id' => $user_id,
                        'image' => $filePath, // Save the file path to the database
                        'visa_document_type' => $request->visa_document_type,
                        'visa_sub_document_type' => $request->visa_sub_document_type,
                        // 'image_type' => $fileExtension == 'pdf' ? 'visa_application_pdf' : 'visa_application_image', // Differentiating between image and PDF
                        'image_type' => 'visa_application_document',

                    ]);
                }

                // else {
                //     // Optionally, return an error response if the file type is not allowed
                //     return response()->json(['error' => 'Invalid file type. Only images and PDFs are allowed.'], 400);
                // }
            }

            $visa_document = DB::table('tbl_three_sixtee_image')
                ->select('tbl_three_sixtee_image.id', 'tbl_three_sixtee_image.user_id', 'tbl_three_sixtee_image.image_type', 'tbl_three_sixtee_image.image', 'visa_documents.name AS visa_document_name', 'visa_sub_documents.name AS visa_sub_document_name')
                ->join('visa_documents', 'tbl_three_sixtee_image.visa_document_type', '=', 'visa_documents.id')
                ->join('visa_sub_documents', 'tbl_three_sixtee_image.visa_sub_document_type', '=', 'visa_sub_documents.id')
                ->where('tbl_three_sixtee_image.user_id', $user_id)
                ->where('tbl_three_sixtee_image.image_type', 'visa_application_document')->get();
            // dd($visa_document);

            $data = [
                'success' => true,
                'status' => true,
                'visa_document' => $visa_document
            ];
            return response()->json($data);
        } elseif ($request->tab == 'tab6') {
            $data = DB::table('tbl_three_sixtee')
                ->where('sba_id', $id)
                ->first();
            if ($data == NULL) {
                DB::table('tbl_three_sixtee')->insert([
                    'sba_id' => $id,
                    'user_id' => $user_id,
                    'visa_no' => $request->visa_no ?? null,
                    'visa_exp_date' => $request->visa_exp_date ?? null,
                    'visa_remarks' => $request->visa_remarks ?? null,
                    'visa_application' => $request->visa_application ?? null
                ]);
            } else {
                DB::table('tbl_three_sixtee')
                    ->Where('sba_id', $id)
                    ->update([
                        'sba_id' => $id,
                        'user_id' => $user_id,
                        'visa_no' => $request->visa_no ?? null,
                        'visa_exp_date' => $request->visa_exp_date ?? null,
                        'visa_remarks' => $request->visa_remarks ?? null,
                        'visa_application' => $request->visa_application ?? null
                    ]);
            }
            $student = StudentByAgent::where('student_user_id', $request->sba_id)->select('email', 'name')->first();
            $threesixetee = DB::table('tbl_three_sixtee')->where('sba_id', $id)->first();
            $data = [
                'visa_no' => $threesixetee->visa_no,
                'visa_exp_date' => $threesixetee->visa_exp_date,
                'remarks' => $threesixetee->remarks,
                'student' => $student->name,
                'joining_date' => $threesixetee->joining_date,
                'fee_currency' => $threesixetee->fee_currency,
                'fee_amount' => $threesixetee->fee_amount,
                'cource_details' => $threesixetee->cource_details,
                'student' => $student->name,
                'visa_document' => $threesixetee->visa_document ?? null,
                'visa_apply_date' => $threesixetee->visa_apply_date ?? null,
                'visa_agent' => $agent ?? null,
                'visa_manual' => $threesixetee->visa_manual ?? null,
                'portal_url' => $threesixetee->portal_url ?? null,
                'portal_email' => $threesixetee->portal_email ?? null,
                'portal_userid' => $threesixetee->portal_userid ?? null,
                'portal_password' => $threesixetee->portal_password ?? null,
                'portal_question' => $threesixetee->portal_question ?? null,
                'portal_answer' => $threesixetee->portal_answer ?? null,
                'visa_document_type' => $threesixetee->visa_document_type ?? null,
                'visa_sub_document_type' => $threesixetee->visa_sub_document_type ?? null,
                'visa_application' => $threesixetee->visa_application ?? null,
                'visa_no' => $threesixetee->visa_no,
                'visa_exp_date' => $threesixetee->visa_exp_date,
                'visa_remarks' => $threesixetee->visa_remarks,
                'student' => $student->name
            ];
            if ($data) {
                Mail::to($student->email)->send(new ApplyOel360Email($data));
            }
            $response = true;
        } elseif ($request->tab == 'tab7') {
            $status = DB::table('tbl_three_sixtee')
                ->where('sba_id', $id)
                ->first();
            if ($status == NULL) {
                DB::table('tbl_three_sixtee')->insert([
                    'sba_id' => $id,
                    'user_id' => $user_id,
                    'fee_payment_mode' => $request->fee_payment_mode ?? null,
                    'fee_currency' => $request->fee_currency ?? null,
                    'fee_amount' => $request->fee_amount ?? null,
                    'fee_payment_by' => $request->fee_payment_by ?? null,
                    'fee_agent' => $request->fee_agent ?? null,
                    'fee_remarks' => $request->fee_remarks ?? null,
                    'fees_details' => $request->fees_details ?? null,
                    'application_punching' => $request->application_punching ?? null,
                ]);
            } else {
                DB::table('tbl_three_sixtee')
                    ->Where('sba_id', $id)
                    ->update([
                        'sba_id' => $id,
                        'user_id' => $user_id,
                        'fee_payment_mode' => $request->fee_payment_mode ?? null,
                        'fee_currency' => $request->fee_currency ?? null,
                        'fee_amount' => $request->fee_amount ?? null,
                        'fee_payment_by' => $request->fee_payment_by ?? null,
                        'fee_agent' => $request->fee_agent ?? null,
                        'fee_remarks' => $request->fee_remarks ?? null,
                        'fees_details' => $request->fees_details ?? null,
                        'application_punching' => $request->application_punching ?? null,
                    ]);
            }
            $response = true;
            $application_punching = true;
            $data = [
                'success' => true,
                'status' => $response,
                'application_punching' => $application_punching
            ];
            return response()->json($data);
        } elseif ($request->tab == 'tab8') {
            $status = DB::table('tbl_three_sixtee')
                ->where('sba_id', $id)
                ->first();
            if ($status == NULL) {
                DB::table('tbl_three_sixtee')->insert([
                    'sba_id' => $id,
                    'user_id' => $user_id,
                    'flight_name' => $request->flight_name ?? null,
                    'flight_no' => $request->flight_no ?? null,
                    'flight_dep_date' => $request->flight_dep_date ?? null,
                ]);
            } else {
                DB::table('tbl_three_sixtee')
                    ->Where('sba_id', $id)
                    ->update([
                        'sba_id' => $id,
                        'user_id' => $user_id,
                        'flight_name' => $request->flight_name ?? null,
                        'flight_no' => $request->flight_no ?? null,
                        'flight_dep_date' => $request->flight_dep_date ?? null,
                    ]);
            }
            $response = true;;
        } elseif ($request->tab == 'tab9') {
            $status = DB::table('tbl_three_sixtee')
                ->where('sba_id', $id)
                ->first();
            if ($status == NULL) {
                DB::table('tbl_three_sixtee')->insert([
                    'sba_id' => $id,
                    'user_id' => $user_id,
                    'agent_name' => $request->agent_name ?? null,
                    'hand_holding' => $request->hand_holding ?? null,
                ]);
            } else {
                DB::table('tbl_three_sixtee')
                    ->Where('sba_id', $id)
                    ->update([
                        'sba_id' => $id,
                        'user_id' => $user_id,
                        'agent_name' => $request->agent_name ?? null,
                        'hand_holding' => $request->hand_holding ?? null,
                    ]);
            }

            $response = true;;
        } elseif ($request->tab == 'tab10') {
            $status = DB::table('tbl_three_sixtee')
                ->where('sba_id', $id)
                ->first();
            if ($status == NULL) {
                DB::table('tbl_three_sixtee')->insert([
                    'sba_id' => $id,
                    'user_id' => $user_id,
                    'hostel' => $request->hostel ?? null,
                    'personal' => $request->personal ?? null,
                ]);
            } else {
                DB::table('tbl_three_sixtee')
                    ->Where('sba_id', $id)
                    ->update([
                        'sba_id' => $id,
                        'user_id' => $user_id,
                        'hostel' => $request->hostel ?? null,
                        'personal' => $request->personal ?? null,
                    ]);
            }
            $student = StudentByAgent::where('student_user_id', $request->sba_id)->select('email', 'name')->first();
            $threesixetee = DB::table('tbl_three_sixtee')->where('sba_id', $id)->first();
            $data = [
                'hostel' => $request->hostel,
                'personal' => $request->personal,
                'agent_name' => $threesixetee->agent_name,
                'hand_holding' => $threesixetee->hand_holding,
                'student' => $student->name,
                'fee_payment_mode' => $threesixetee->fee_payment_mode,
                'fee_amount' => $threesixetee->fee_amount,
                'fee_payment_by' => $threesixetee->fee_payment_by,
                'fee_agent' => $threesixetee->fee_agent,
                'fee_remarks' => $threesixetee->fee_remarks,
                'student' => $student->name,
                'flight_name' => $threesixetee->flight_name,
                'flight_no' => $threesixetee->flight_no,
                'flight_dep_date' => $threesixetee->flight_dep_date,
            ];
            if ($data) {
                Mail::to($student->email)->send(new ApplyOel360Email($data));
            }
            $response = true;
            $data = [
                'success' => true,
                'tab10' => 'tab10',
                'status' => $response,
            ];
            return response()->json($data);
        }
        $data = [
            'success' => true,
            'status' => $response,
        ];
        return response()->json($data);
    }




    public function get_lead_360_images(Request $request)
    {
        // dd($request->sba_id);
        $table_three_sixtee_image = DB::table('tbl_three_sixtee_image')
            ->join('program', 'tbl_three_sixtee_image.selected_course', '=', 'program.id')
            ->select('tbl_three_sixtee_image.*', 'program.name as program_name', 'program.id as program_id', 'tbl_three_sixtee_image.image')
            ->where('tbl_three_sixtee_image.user_id', $request->sba_id)->get();
        $data = [
            'success' => true,
            'status' => true,
            'table_three_sixtee_image' => $table_three_sixtee_image
        ];
        return response()->json($data);
    }

    public function delete_lead_360_image(Request $request)
    {
        $id = $request->id;
        DB::table('tbl_three_sixtee_image')->where('id', $id)->delete();
        $data = [
            'success' => true,
            'status' => true,
        ];
        return response()->json($data);
    }


    public function bulk_upload()
    {
        return view('admin.leads.leads_Excel_sheet_import');
    }

    public function excel_sheet_leads(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv',
        ]);
        $file = $request->file('file');
        try {
            Excel::import(new LeadsExcelSheetImport, $file);
        } catch (\PhpOffice\PhpSpreadsheet\Reader\Exception $exception) {
            report($exception);

            return back()->withErrors(['file' => 'Could not read this spreadsheet. Check the file and try again.']);
        }
        return redirect()->back()->with('success', 'Excel file imported successfully!');
    }


    /**
     * Dashboard tile drill-down. Uses StudentByAgent::scopeVisibleTo() — the same scope
     * leadDashboardStats() and filterLeads() use — so each tile's number always equals
     * the row count returned here (previously this method had its own, buggier role
     * branching: unrouped orWhere()s that leaked rows across statuses, and a trailing
     * ->orWhere('user_id', $user_id) applied unconditionally to every key, including
     * Administrator's).
     */
    public function fetch_leads(Request $request)
    {
        $user = Auth::user();

        $statusByKey = [
            'total-cold-leads' => 4,
            'total-hot-leads' => 3,
            'total-future-leads' => 6,
            'total-new-leads' => 1,
            'total-not-useful-leads' => 5,
            'total-warms-leads' => 2,
            'total-closed-leads' => 7,
        ];
        $nameByKey = [
            'total-leads' => 'Total Leads',
            'total-cold-leads' => 'Total Cold Leads',
            'total-hot-leads' => 'Total Hot Leads',
            'total-future-leads' => 'Total Future Leads',
            'total-new-leads' => 'Total New Leads',
            'total-not-useful-leads' => 'Total Not Useful Leads',
            'total-warms-leads' => 'Total Warms Lead',
            'total-closed-leads' => 'Total Closed Lead',
            'total-allocated-leads' => 'Total Allocated Leads',
            'total-non-allocated-leads' => 'Total Non-Allocated Leads',
        ];

        $key = $request->key;
        $leads = StudentByAgent::visibleTo($user);

        if (isset($statusByKey[$key])) {
            $leads->where('lead_status', $statusByKey[$key]);
        } elseif ($key === 'total-allocated-leads') {
            $leads->whereNotNull('assigned_to');
        } elseif ($key === 'total-non-allocated-leads') {
            $leads->whereNull('added_by_agent_id');
        }
        // 'total-leads' (and any unrecognized key): no extra filter beyond visibility.

        $leads_data = [
            'leads' => $leads->paginate(12),
            'leads_name' => $nameByKey[$key] ?? 'Leads',
        ];
        return view('admin.leads.leads-data', compact('leads_data'));
    }


    private function eligibleLeadAssignees(User $user)
    {
        $assignees = User::query()->where('is_active', 1);

        if ($user->hasRole('Administrator')) {
            return $assignees->where('admin_type', 'agent')->where('is_approve', 1);
        }

        if ($user->hasRole('agent')) {
            return $assignees->where('admin_type', 'sub_agent')
                ->where('added_by', $user->id)
                ->where('status', 1);
        }

        return $assignees->whereRaw('1 = 0');
    }

    public function relocated_frenchise(Request $request)
    {
        return response()->json($this->eligibleLeadAssignees($request->user())
            ->orderBy('name')->get(['id', 'name', 'email']));
    }

    public function allocate_franchise(Request $request)
    {
        $users = Auth::user();
        if (!empty($request->leadIds)) {
            // $std_by_id = DB::table('student_by_agent')->whereIn('id', $request->leadIds)->whereNotNull('zip')->get();
            // if ($std_by_id->isEmpty()) {
            //     $data = ['status' => false, 'message' => "You can not assign without Pincode ! "];
            //     return response()->json($data);
            // }else{
            $user = User::where('id', $request->agentId)->select('id', 'added_by')->first();
            //dd($user);
            if ($users->hasRole('Administrator')) {
                StudentByAgent::whereIn('id', $request->leadIds)->update(StudentByAgent::assignmentNotificationStamp() + [
                    'added_by_agent_id' => $request->agentId,
                    'assigned_to' => $request->agentId,
                ]);
                $franchise_user = User::find($request->agentId);
                $count = count($request->leadIds);
                // if ($franchise_user) {
                //     $data = [
                //         'user_id' => $franchise_user->name,
                //         'message' => " . $count . A Lead has been assigned to you",
                //     ];
                //     Mail::to($franchise_user->email)->send(new assignLeadsMail($data));
                // }

                $data = ['status' => true, 'message' => "Admin  Assigned  to Franchise Successfully ! " . $count . " leads has been assigned to $franchise_user->name"];
            } else if ($users->hasRole('agent')) {
                StudentByAgent::whereIn('id', $request->leadIds)->update(StudentByAgent::assignmentNotificationStamp() + [
                    'assigned_to' => $request->agentId,
                ]);
                $franchise_user = User::find($request->agentId);
                $count = count($request->leadIds);

                // if ($franchise_user) {
                //     $data = [
                //         'user_id' => $franchise_user->name,
                //         'message' => "  . $count . A Lead has been assigned to you",
                //     ];
                //     Mail::to($franchise_user->email)->send(new assignLeadsMail($data));
                // }

                $data = ['status' => true, 'message' => "Franchies Assigned to Successfully ! " . $count . " leads has been assigned to $franchise_user->name"];
            } else {
                $data = ['status' => false, 'message' => "Something Went Wrong !"];
            }
            // }
        } else {
            $data = ['status' => false, 'message' => "Please Select leads"];
        }

        $validator = Validator::make($request->all(), [
            'agentId' => ['required', 'integer', 'min:1'],
            'leadIds' => ['required', 'array', 'min:1'],
            'leadIds.*' => ['required', 'integer', 'min:1', 'distinct'],
        ]);
        if ($validator->fails()) {
            return response()->json(['status' => false, 'message' => $validator->errors()->first()], 422);
        }

        $data = $validator->validated();

        return DB::transaction(function () use ($user, $isAdmin, $data) {
            $assignee = $this->eligibleLeadAssignees($user)->lockForUpdate()->find($data['agentId']);
            if (!$assignee) {
                return response()->json(['status' => false, 'message' => 'That assignee is not eligible.'], 422);
            }

            $leads = StudentByAgent::visibleTo($user)->whereKey($data['leadIds']);
            $authorizedIds = (clone $leads)->orderBy('id')->lockForUpdate()->pluck('id');
            $count = count($data['leadIds']);
            if ($authorizedIds->count() !== $count) {
                return response()->json(['status' => false, 'message' => 'One or more selected leads are unavailable for assignment.'], 403);
            }

            $changes = ['assigned_to' => $assignee->id];
            if ($isAdmin) {
                $changes['added_by_agent_id'] = $assignee->id;
            }
            (clone $leads)->where(function ($query) use ($assignee) {
                $query->whereNull('assigned_to')->orWhere('assigned_to', '!=', $assignee->id);
            })->update($changes + StudentByAgent::assignmentNotificationStamp());
            if ($isAdmin) {
                (clone $leads)->where('assigned_to', $assignee->id)
                    ->where(function ($query) use ($assignee) {
                        $query->whereNull('added_by_agent_id')->orWhere('added_by_agent_id', '!=', $assignee->id);
                    })->update(['added_by_agent_id' => $assignee->id]);
            }

            $label = $count === 1 ? 'lead' : 'leads';

            return response()->json([
                'status' => true,
                'message' => "Assigned {$count} {$label} to {$assignee->name}.",
            ]);
        }, 3);
    }

    public function create_student_profile_old(Request $request, $id)
    {

        $student_agent = StudentByAgent::where('id', $id)->first();
        $input['is_active'] = 1;
        $input['name'] = $student_agent->name;
        $input['password'] = Hash::make($student_agent->name);
        $input['admin_type'] = 'student';
        $input['email'] = $student_agent->email;
        $input['phone_number'] = $student_agent->phone_number;
        $input['added_by'] = Auth::user()->id;
        $userInserted = DB::table('users')->insert($input);

        if ($userInserted) {
            $user = User::where('email', $student_agent->email)->first();

            $role = Role::where('name', 'student')->first();
            if (!isset($student_agent->dob) || empty($student_agent->dob)) {
                $dob = null;
            } else {
                $dob = $student_agent->dob;
            }
            $student_data = [
                'user_id' => $user->id,
                'first_name' => $student_agent->name ?? null,
                'middle_name' => $student_agent->middle_name ?? null,
                'last_name' => $student_agent->last_name ?? null,
                'country_id' => $student_agent->country_id ?? null,
                'gender' => $student_agent->gender ?? null,
                'dob' => $dob,
                'province_id' => $student_agent->province_id ?? null,
                'zip' => $student_agent->zip ?? null,
                'email' => $student_agent->email ?? null,
                'phone_number' => $student_agent->phone_number ?? null,
                'country_preference_completed' => $student_agent->preferred_country_id ?? null,
                'pref_subjects' => $student_agent->subject ?? null,
                'added_by' => Auth::user()->id,
                'added_by_agent_id' => Auth::user()->added_by
            ];


            $student_agent->update([
                "student_user_id" => $user->id ?? null,
            ]);


            DB::table('student')->insert($student_data);
            if ($role) {
                $user->assignRole([$role->id]);
            }
            try {
                Mail::to($student_agent->email)->send(new StudentRegistraionMail($student_data));
            } catch (\Exception $e) {
                Log::info('Mail not send to ' . $student_agent->email);
            }
        }
        return redirect()->route('leads-filter')->with('success', 'User Profile Created Successfully');
    }

    public function create_student_profile1(Request $request, $id)
    {

        // Retrieve the student by agent record
        $student_agent = StudentByAgent::find($id);


        if (!$student_agent) {
            return redirect()->back()->with('error', 'Student agent record not found.');
        }

        // Start a database transaction for data integrity
        DB::beginTransaction();

        try {

            // Create new user
            $user = User::create([
                'is_active'   => 1,
                'name'        => $student_agent->name,
                'password'    => Hash::make($student_agent->name),
                'admin_type'  => 'student',
                'email'       => $student_agent->email,
                'phone_number' => $student_agent->phone_number,
                'added_by'    => Auth::id(),
            ]);

            // Assign role
            $role = Role::where('name', 'student')->first();
            if ($role) {
                $user->assignRole([$role->id]);
            }

            // Prepare student data
            $student_data = [
                'user_id'                     => $user->id,
                'first_name'                  => $student_agent->name ?? null,
                'middle_name'                 => $student_agent->middle_name ?? null,
                'last_name'                   => $student_agent->last_name ?? null,
                'country_id'                  => $student_agent->country_id ?? null,
                'gender'                      => $student_agent->gender ?? null,
                'dob'                         => $student_agent->dob ?? null,
                'province_id'                 => $student_agent->province_id ?? null,
                'zip'                         => $student_agent->zip ?? null,
                'email'                       => $student_agent->email ?? null,
                'phone_number'                => $student_agent->phone_number ?? null,
                'country_preference_completed' => $student_agent->preferred_country_id ?? null,
                'pref_subjects'               => $student_agent->subject ?? null,
                'added_by'                    => Auth::id(),
                'added_by_agent_id'           => Auth::user()->added_by ?? null,
            ];

            // Insert student record
            DB::table('student')->insert($student_data);

            // Update agent record with created user ID
            $student_agent->update([
                'student_user_id' => $user->id,
            ]);

            // Try sending the registration email
            try {
                Log::info('Sending registration email to ' . $student_agent->email);

                Mail::to($student_agent->email)->send(new StudentRegistraionMail($student_data));
            } catch (\Exception $e) {
                Log::warning('Failed to send registration mail to ' . $student_agent->email . ': ' . $e->getMessage());
            }

            // Commit the transaction
            DB::commit();

            return redirect()->route('leads-filter')->with('success', 'User profile created successfully.');
        } catch (\Exception $e) {
            // Rollback if anything fails
            DB::rollBack();
            Log::error('Error creating student profile: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Something went wrong while creating the profile.');
        }
    }

    public function create_student_profile(Request $request, $id)
    {
        $student_agent = StudentByAgent::find($id);

        if (!$student_agent) {
            return back()->with('error', 'Student agent record not found.');
        }

        // STOP DUPLICATE USER
        if (User::where('email', $student_agent->email)->exists()) {
            return redirect()->route('leads-filter')
                ->with('success', 'User already created.');
        }

        DB::beginTransaction();

        try {

            // Create User
            $plain_password = $student_agent->name; // or random

            $user = User::create([
                'is_active'     => 1,
                'name'          => $student_agent->name,
                'password'      => Hash::make($plain_password),
                'admin_type'    => 'student',
                'email'         => $student_agent->email,
                'phone_number'  => $student_agent->phone_number,
                'added_by'      => Auth::id(),
            ]);

            // FAST ROLE INSERT
            $roleId = Role::where('name', 'student')->value('id');
            DB::table('model_has_roles')->insert([
                'role_id' => $roleId,
                'model_type' => User::class,
                'model_id' => $user->id
            ]);

            // Insert Student & GET ID
            $student_id = DB::table('student')->insertGetId([
                'user_id' => $user->id,
                'first_name' => $student_agent->name,
                'middle_name' => $student_agent->middle_name,
                'last_name' => $student_agent->last_name,
                'country_id' => $student_agent->country_id,
                'gender' => $student_agent->gender,
                'dob' => $student_agent->dob,
                'province_id' => $student_agent->province_id,
                'zip' => $student_agent->zip,
                'email' => $student_agent->email,
                'phone_number' => $student_agent->phone_number,
                'country_preference_completed' => $student_agent->preferred_country_id,
                'pref_subjects' => $student_agent->subject,
                'added_by' => Auth::id(),
                'added_by_agent_id' => Auth::user()->added_by,
            ]);

            // Fetch inserted student data
            $student_data = DB::table('student')->where('id', $student_id)->first();
            $student_data->password = $plain_password; // add password

            // Update agent
            $student_agent->update(['student_user_id' => $user->id]);

            DB::commit();

            // SEND MAIL QUEUE
            if ($student_agent->mail_count == 0) {

                Log::info("📤 Dispatching registration mail job for: " . $student_agent->email);

                dispatch(new \App\Jobs\SendStudentRegistrationMailJob(
                    $student_agent->email,
                    (array)$student_data
                ));

                $student_agent->update(['mail_count' => 1]);
            }

            return redirect()->route('leads-filter')
                ->with('success', 'User profile created successfully.');
        } catch (\Exception $e) {

            DB::rollBack();
            Log::error($e->getMessage());

            return back()->with('error', 'Something went wrong.');
        }
    }


    public function show_lead(Request $request, $id)
    {
        return $this->leadDetail($request, $id, 'details');
    }


    public function university_course(Request $request)
    {
        $program = Program::where('school_id', $request->university_id)->where('is_approved', 1)->get();
        $data = [
            'success' => true,
            'status' => true,
            'program' => $program,
            'college_id' => $request->university_id,
        ];
        return response()->json($data);
    }

    public function fetch_visa_sub_document(Request $request)
    {
        if ($request->ajax()) {
            $visa_sub_documents = VisaSubDocument::where('visa_document_id', $request->visa_document_id)->get();
            return response()->json(['data' => $visa_sub_documents]);
        }
    }

    public function get_visa_document(Request $request)
    {
        if ($request->ajax()) {
            $visa_document = DB::table('tbl_three_sixtee_image')
                ->select('tbl_three_sixtee_image.id', 'tbl_three_sixtee_image.user_id', 'tbl_three_sixtee_image.image_type', 'tbl_three_sixtee_image.image', 'visa_documents.name AS visa_document_name', 'visa_sub_documents.name AS visa_sub_document_name')
                ->join('visa_documents', 'tbl_three_sixtee_image.visa_document_type', '=', 'visa_documents.id')
                ->join('visa_sub_documents', 'tbl_three_sixtee_image.visa_sub_document_type', '=', 'visa_sub_documents.id')
                ->where('tbl_three_sixtee_image.user_id', $request->sba_id)
                ->where('tbl_three_sixtee_image.image_type', 'visa_application_document')->get();

            $data = [
                'success' => true,
                'status' => true,
                'visa_document' => $visa_document
            ];
            return response()->json(['data' => $data]);
        }
    }


    public function delete_visa_document(Request $request)
    {
        if ($request->ajax()) {
            $visa_document = DB::table('tbl_three_sixtee_image')->where('id', $request->id)->delete();
            return response()->json(['success' => true, 'status' => true]);
        }
    }


    public function getCourses(Request $request)
    {




        $threesixtee = DB::table('tbl_three_sixtee')
            ->where('user_id', $request->sba_id)

            ->first();
        $uni_id = explode(',', $threesixtee->college);
        $cou_id = explode(',', $threesixtee->courses);

        // $dd->whereIn('college', (array) $request->university_id);
        $course_in_three_sixtee = DB::table('program')->wherein('id', $cou_id)->where('school_id', $request->university_id)->select('name', 'id')->get();


        return response()->json(['courses' => $course_in_three_sixtee]);
    }


    public function lead_quality_store(Request $request)
    {


        $sum = $request->name + $request->phone + $request->father_working +
            $request->mother_working + $request->age + $request->english_efficiency +
            $request->sibling + $request->financial_condition + $request->education + $request->intrested;


        if ($sum >= 7) {
            $quality = "High Quality";
        } else {
            $quality = "Low Quality";
        }
        LeadStatusQuality::updateOrCreate(
            ['student_id' => $request->student_id], // Find by student_id
            [
                'name' => $request->name,
                'phone' => $request->phone,
                'father_working' => $request->father_working,
                'mother_working' => $request->mother_working,
                'age' => $request->age,
                'english_efficiency' => $request->english_efficiency,
                'sibling' => $request->sibling,
                'financial_condition' => $request->financial_condition,
                'education' => $request->education,
                'intrested' => $request->intrested,
                'total_status' => $sum,
                'quality_type' => $quality,
            ]
        );

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['status' => true, 'message' => 'Lead quality saved', 'total_status' => $sum, 'quality_type' => $quality]);
        }

        return back()->with('success', 'Lead quality saved successfully.');
    }



    public function countSelections()
    {

        $lowStatuses = ['No', 'Bad', 'Low']; // Define Low Quality
        $mediumStatuses = ['Yes', 'Medium']; // Define Medium Quality
        $highStatuses = ['Good', 'Yes', 'Advanced']; // Define High Quality
        $counts_quality = [
            'Low' => LeadStatusQuality::whereIn('quality', $lowStatuses)->count(),
            'Medium' => LeadStatusQuality::whereIn('quality', $mediumStatuses)->count(),
            'High' => LeadStatusQuality::whereIn('quality', $highStatuses)->count(),
        ];

        $counts = LeadStatusQuality::select('name', 'quality') // Select name and quality
            ->groupBy('name', 'quality') // Group by both name and quality
            ->selectRaw('COUNT(*) as count') // Count rows for each group
            ->get();


        return response()->json($counts, 200, $counts_quality);
    }
}
