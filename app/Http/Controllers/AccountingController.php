<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\PaymentsLink;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Models\Payment;
use App\Models\Student;
use App\Models\StudentByAgent;
use App\Models\SubService;
use App\Services\AccountYears;
use App\Services\InvoiceAmounts;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Mail;
use Carbon\Carbon;

class AccountingController extends Controller
{

    public function getFeesByMasterService($master_service)
    {

        $user = Auth::user();
        $query = PaymentsLink::with('payments')
            ->whereHas('payments', function ($query)     {
                $query->where('payment_status', 'success');
            })
            ->wherein('master_service', [$master_service]);

            // dd($query  );
        if ($user->hasRole('Administrator')) {
            return $query->sum('amount');
        }

        $userId = $user->id;
        if ($user->hasRole('agent')) {
            $usersId = StudentByAgent::where('added_by_agent_id', $userId)
                // ->whereNotIn('admin_type', ['student'])
                ->orWhere('added_by_agent_id', null)
                ->pluck('email')
                ->toArray();
            if (!empty($usersId)) {
                $usersId[] = $userId;
            }
            return $query->whereIn('email', $usersId)->sum('amount');
        }

        if ($user->hasRole('sub_agent')) {
            $usersId = StudentByAgent::where('assigned_to', $userId)
                // ->whereNotIn('admin_stype', ['student'])
                ->pluck('email')
                ->toArray();
                
               
            if (!empty($usersId)) {
                $usersId[] = $userId;
            }

          // $value=$query->whereIn('email', $usersId)->sum('amount');
           // dd($value);
            return $query->whereIn('email', $usersId)->sum('amount');
        }


        return $query->where('email', $userId)->sum('amount');
    }

   public function getFeesByMasterServiceByMonth($master_service, $month = 1, $year = 2026)
{
    $user = Auth::user();

    $query = PaymentsLink::with('payments')
        ->whereHas('payments', function ($query) use ($month, $year) {
            $query->where('payment_status', 'success');

            if ($month) {
                $query->whereMonth('created_at', $month);
            }

            if ($year) {
                $query->whereYear('created_at', $year); // ✅ FIX
            }
        })
        ->whereIn('master_service', [$master_service]);

    if ($user->hasRole('Administrator')) {
        return $query->sum('amount');
    }

    $userId = $user->id;

    if ($user->hasRole('agent')) {
        return $query->whereIn('email', function ($subquery) use ($userId) {
                $subquery->select('email')
                    ->from('student_by_agent')
                    ->where('added_by_agent_id', $userId)
                    ->orWhereNull('added_by_agent_id'); // FIXED order
            })
            ->orWhere('email', $user->email)
            ->sum('amount');
    }

    if ($user->hasRole('sub_agent')) {
        $usersEmail = StudentByAgent::where('assigned_to', $userId)
            ->pluck('email')
            ->toArray();

        if (!empty($usersEmail)) {
            $usersEmail[] = $user->email; // ⚠️ yahan ID nahi, email hona chahiye
        }

        return $query->whereIn('email', $usersEmail)->sum('amount');
    }

    return $query->where('email', $user->email)->sum('amount');
}
    private const DUE_SQL = "COALESCE(pl.panding,0) > 0 OR COALESCE(payments.payment_status,'') NOT IN ('success','captured','free')";

    public function index(Request $request)
    {
        $user = $request->user();
        $overview = $user->can('account_dashboard.view');
        $invoices = $user->can('student_amount.view');
        abort_unless($overview || $invoices, 403);
        $showList = $request->query('tab') === 'invoices' || !$overview;
        abort_if($showList && !$invoices, 403);

        $years = new AccountYears($request->query('year'));
        $year = $years->selected;
        $counts = $invoices ? $this->statementBase($user)
            ->leftJoin('payments_link as pl', 'pl.fallowp_unique_id', '=', 'payments.fallowp_unique_id')
            ->selectRaw('COUNT(*) as invoices, COALESCE(SUM(CASE WHEN ('.self::DUE_SQL.') THEN 1 ELSE 0 END),0) as dues')
            ->first() : null;
        $tab = $showList ? ($request->status === 'due' ? 'dues' : 'invoices') : 'overview';
        $data = $showList ? $this->statement($request, $years) : $this->overview($request, $year);
        if (!$showList && $request->query('export') === 'csv') {
            return $this->export($year, $data['services'], $data['monthly']);
        }
        $data += compact('tab', 'years', 'counts', 'overview', 'invoices');
        return view($request->ajax() ? 'admin.accounting.tabs' : 'admin.accounting.accounts', $data);
    }

    private function export(int $year, array $services, array $monthly)
    {
        return response()->streamDownload(function () use ($services, $monthly, $year) {
            $out = fopen('php://output', 'w');
            fputcsv($out, array_merge(['Month'], $services, ['Total (INR)']));
            foreach ($monthly as $month => $values) {
                fputcsv($out, array_merge([sprintf('%04d-%02d', $year, $month)], $values, [array_sum($values)]));
            }
            fclose($out);
        }, "accounts-$year.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function overview(Request $request, int $year): array
    {
        $hasData = Payment::whereYear('created_at', $year)->exists();
        $due = !$hasData ? 0 : PaymentsLink::whereHas('payments', fn ($q) => $q->where('payment_status', 'success'))
            ->join('payments', 'payments.fallowp_unique_id', '=', 'payments_link.fallowp_unique_id')
            ->sum('payments_link.panding');

        $services = [
            1 => 'OEL Registration', 'University Application', 'Course Tuition', 'Visa Processing',
            'Embassy', 'Accommodation', 'Ticket', 'English Test',
        ];
        $colors = [1 => '#257de0', '#f47230', '#9166ce', '#00b894', '#de526e', '#348b99', '#607289', '#f2a600'];
        $monthly = $totals = [];
        foreach ($services as $id => $label) {
            $totals[$id] = !$hasData ? 0 : $this->getFeesByMasterService($id);
            foreach (range(1, 12) as $month) {
                $monthly[$month][$id] = !$hasData ? 0 : $this->getFeesByMasterServiceByMonth($id, $month, $year);
            }
        }
        $current = !$hasData || $year === now()->year ? array_sum($monthly[now()->month]) :
            collect(array_keys($services))->sum(fn ($id) => $this->getFeesByMasterServiceByMonth($id, now()->month, now()->year));

        $recent = !$hasData || !$request->user()->can('student_amount.view') || !$request->user()->can('accounting.view') ? collect() : $this->statementBase($request->user())
            ->where('payments.payment_status', 'success')
            ->with('paymentLink.master_services')
            ->select('payments.*', 'student_by_agent.id as lead_id', 'student_by_agent.name as student_name')
            ->latest('payments.created_at')->orderByDesc('payments.id')->limit(5)->get();

        return compact('year', 'due', 'services', 'colors', 'monthly', 'totals', 'current', 'recent', 'hasData');
    }

    private function statementBase(User $user)
    {
        $query = Payment::query()
            ->join('student_by_agent', 'student_by_agent.email', '=', 'payments.customer_email')
            ->where('student_by_agent.lead_status', 7);
        if ($user->hasRole('agent')) {
            $query->where(function ($scope) use ($user) {
                $scope->where(function ($owned) use ($user) {
                    $owned->where('student_by_agent.added_by_agent_id', $user->id)
                        ->where('payments.payment_status', 'success');
                })->orWhereNull('student_by_agent.added_by_agent_id');
            });
        }
        if ($user->hasRole('sub_agent')) {
            $query->where('student_by_agent.assigned_to', $user->id);
        }
        return $query;
    }

    public function student_review(Request $request)
    {
        return redirect()->route('accounting', ['tab'=>'invoices'] + $request->query());
    }

    private function statement(Request $request, AccountYears $years): array
    {
        $request->validate([
            'day' => 'nullable|date_format:Y-m-d', 'month' => 'nullable|date_format:Y-m',
            'status' => 'nullable|in:paid,due', 'q' => 'nullable|string',
            'first_name' => 'nullable|string', 'email' => 'nullable|string', 'phone_number' => 'nullable|string',
        ]);
        $day = $request->day;
        $month = $request->month ?: ($day ? substr($day, 0, 7) : null);
        $filterYear = $request->filled('year') || $month;
        $year = !$request->filled('year') && $years->valid(substr((string)$month, 0, 4))
            ? (int) substr($month, 0, 4) : $years->selected;
        if ($month && substr($month, 0, 4) !== (string)$year) {
            $month = $day = null;
        }
        if ($day && substr($day, 0, 7) !== $month) {
            $day = null;
        }
        $base = $this->statementBase($request->user())
            ->leftJoin('payments_link as pl', 'pl.fallowp_unique_id', '=', 'payments.fallowp_unique_id');

        $fields = ['first_name'=>'student_by_agent.name', 'email'=>'student_by_agent.email',
            'phone_number'=>'student_by_agent.phone_number'];
        foreach ($fields as $key => $column) {
            if ($request->filled($key)) {
                $base->where($column, 'like', '%'.$request->input($key).'%');
            }
        }
        if ($request->filled('q')) {
            $base->where(function ($query) use ($fields, $request) {
                $pattern = '%'.$request->q.'%';
                foreach ($fields as $column) {
                    $query->orWhere($column, 'like', $pattern);
                }
                $query->orWhereRaw("CONCAT('OEL-', YEAR(student_by_agent.created_at), '-00', student_by_agent.id) LIKE ?", [$pattern]);
            });
        }
        $dueSql = self::DUE_SQL;
        if ($request->status) {
            $base->whereRaw(($request->status === 'paid' ? 'NOT ' : '')."($dueSql)");
        }
        $annual = (clone $base)->whereYear('payments.created_at', $year);
        $period = clone $annual;
        if ($month) {
            $period->whereMonth('payments.created_at', substr($month, 5))
                ->whereYear('payments.created_at', substr($month, 0, 4));
        }
        $daily = (clone $period)->selectRaw('DATE(payments.created_at) as day, SUM(payments.amount) as total, COUNT(*) as invoices')
            ->groupByRaw('DATE(payments.created_at)')->orderByDesc('day')
            ->when(!$month, fn ($q) => $q->limit(31))->get();
        $summary = fn ($query) => (clone $query)
            ->selectRaw('COALESCE(SUM(payments.amount),0) as total, COUNT(*) as invoices')->first();
        $cards = ['year' => ["Year · $year", $summary($annual)]];
        if ($month) {
            $cards['month'] = ['Month · '.Carbon::parse($month.'-01')->format('F Y'), $summary($period)];
        }
        if ($day) {
            $period->whereDate('payments.created_at', $day);
            $cards['day'] = ['Day · '.Carbon::parse($day)->format('d M Y'), $summary($period)];
        }
        // Keep the unfiltered legacy list across years until a period is selected.
        $rows = $filterYear ? $period : $base;
        $title = $day ? 'Invoices on '.Carbon::parse($day)->format('d M Y')
            : ($month ? 'Invoices in '.Carbon::parse($month.'-01')->format('F Y')
                : ($filterYear ? "Invoices in $year" : 'All invoices'));
        $students = $rows->leftJoin('master_service as ms', 'ms.id', '=', 'pl.master_service')
            ->select('payments.*', 'student_by_agent.id as lead_id', 'student_by_agent.name as student_name',
                'student_by_agent.email', 'student_by_agent.phone_number', 'ms.name as service')
            ->selectRaw("($dueSql) as is_due, CONCAT('OEL-',YEAR(student_by_agent.created_at),'-00',student_by_agent.id) as invoice")
            ->latest('payments.created_at')->orderByDesc('payments.id')
            ->paginate(in_array((int)$request->per_page, [25,50,100], true) ? (int)$request->per_page : 15);
        return compact('students','year','filterYear','month','day','daily','cards','title');
    }

    public function student_view(Request $request, $id)
    {
        return redirect()->route('view-student-invoice', ['id'=>$id] + $request->only('payment','return'));
    }

    public function student_invoice(Request $request, $id)
    {
        $user = $request->user();
        $student = StudentByAgent::findOrFail($id);
        $isStudent = $user->admin_type === 'student' || $user->hasRole('student');
        $owner = $isStudent && (int)$student->student_user_id === (int)$user->id
            && $student->email && strcasecmp($student->email, $user->email) === 0;
        $staff = !$isStudent && $user->can('accounting.view') && $user->can('student_amount.view');
        abort_unless($owner || $staff, 403);
        abort_if($request->isMethod('post') && !$staff, 403);
        if ($user->hasRole('agent')) {
            abort_if($student->added_by_agent_id !== null && $student->added_by_agent_id != $user->id, 403);
        }
        if ($user->hasRole('sub_agent')) {
            abort_unless($student->assigned_to == $user->id, 403);
        }
        $request->validate(['payment'=>'nullable|integer|min:1']);
        $query = Payment::with('paymentLink.master_services')->where('customer_email', $student->email);
        if ($owner) {
            $query->where('user_id', $user->id);
        }
        if ($request->filled('payment')) {
            $query->whereKey($request->payment);
        } else {
            $query->where('payment_status','success');
        }
        $payments = $query->latest()->get();
        abort_if($payments->isEmpty(), 403);
        $student->load(['state','assigned_to_user']);
        $payment = $payments->first();
        $profile = $student->student_user_id
            ? Student::with('province')->where('user_id',$student->student_user_id)->first() : null;
        $state = $profile?->province?->name ?: $student->state?->name;
        $code = InvoiceAmounts::stateCode($state);
        $number = 'OEL-'.$student->created_at->format('Y').'-00'.$student->id;
        $ids = fn ($row) => array_filter(explode(',', $row->paymentLink?->sub_service ?? ''));
        $names = SubService::whereIn('id', $payments->flatMap($ids)->unique())->pluck('name','id');
        $lines = $payments->map(function ($row) use ($ids, $names) {
            $link = $row->paymentLink;
            $discount = (float) ($link?->discount ?? 0);
            $due = (float) ($link?->panding ?? 0);
            $settled = in_array($row->payment_status, ['success','captured','free'], true);
            $reference = $link?->razorpay_payment_id ?: (str_starts_with((string)$row->payment_id,'pay_') ? $row->payment_id : null);
            return [
                'service' => $link?->master_services?->name ?: ($row->product_name ?: 'Student service'),
                'tags' => $names->only($ids($row))->values(),
                'amount' => $row->amount + $discount, 'discount' => $discount, 'total' => $row->amount,
                'due' => $due > 0 || !$settled, 'settled' => $settled,
                'reference' => $reference, 'mode' => $row->payment_method ?: ($link?->payment_mode ?: '—'),
                'date' => $row->created_at->format('d M Y'),
            ];
        });
        $due = $lines->contains('due',true);
        $tax = InvoiceAmounts::split($lines->sum('total'), $code);
        $words = InvoiceAmounts::words($tax['total']);
        $company = config('oel.company');
        $data = compact('student','profile','state','code','number','lines','due','tax','words','company','payment','staff');
        if (!$request->boolean('pdf') && !$request->isMethod('post')) {
            return view('admin.invoice', $data);
        }
        $pdf = Pdf::loadView('admin.accounting.invoice-pdf', $data)->setPaper('a4');
        if ($request->isMethod('post')) {
            abort_unless(filter_var($student->email, FILTER_VALIDATE_EMAIL), 422);
            Mail::raw("Please find your invoice $number attached.", function ($mail) use ($student,$number,$pdf) {
                $mail->to($student->email)->subject("Invoice $number")
                    ->attachData($pdf->output(), "$number.pdf", ['mime'=>'application/pdf']);
            });
            return back()->with('success','Invoice sent to the student.');
        }
        return $pdf->download("$number.pdf");
    }

    public function due_amount_student(Request $request)
    {

        $query = Payment::join('student', 'student.email', '=', 'payments.customer_email')
            ->join('payments_link', 'payments_link.email', '=', 'payments.customer_email')
            ->select(
                'student.first_name',
                'student.last_name',
                'student.email',
                'student.phone_number',
                'payments_link.due_date',
                'payments_link.amount'
            )
            ->whereDate('payments_link.due_date', '<', Carbon::now())
            ->distinct('student.email');

        // Filters
        if ($request->filled('first_name')) {
            $query->where('student.first_name', 'like', '%' . $request->first_name . '%');
        }
        if ($request->filled('email')) {
            $query->where('student.email', 'like', '%' . $request->email . '%');
        }
        if ($request->filled('phone_number')) {
            $query->where('student.phone_number', 'like', '%' . $request->phone_number . '%');
        }

        // Paginate results
        $students = $query->paginate(15);
        // You can change the page size if needed



        return view('admin.accounting.pandingamount', compact('students'));
    }
}
