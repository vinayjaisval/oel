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
    public function index(Request $request)
    {
        $request->validate(['year' => 'nullable|integer|between:1900,2100']);
        $year = (int) ($request->year ?: now()->year);
        $due = PaymentsLink::whereHas('payments', fn ($q) => $q->where('payment_status', 'success'))
            ->join('payments', 'payments.fallowp_unique_id', '=', 'payments_link.fallowp_unique_id')
            ->sum('payments_link.panding');

        $services = [
            1 => 'OEL Registration', 'University Application', 'Course Tuition', 'Visa Processing',
            'Embassy', 'Accommodation', 'Ticket', 'English Test',
        ];
        $colors = [1 => '#257de0', '#f47230', '#9166ce', '#00b894', '#de526e', '#348b99', '#607289', '#f2a600'];
        $monthly = $totals = [];
        foreach ($services as $id => $label) {
            $totals[$id] = $this->getFeesByMasterService($id);
            foreach (range(1, 12) as $month) {
                $monthly[$month][$id] = $this->getFeesByMasterServiceByMonth($id, $month, $year);
            }
        }
        $current = $year === now()->year ? array_sum($monthly[now()->month]) :
            collect(array_keys($services))->sum(fn ($id) => $this->getFeesByMasterServiceByMonth($id, now()->month, now()->year));

        $recent = $this->statementBase($request->user())
            ->where('payments.payment_status', 'success')
            ->with('paymentLink.master_services')
            ->select('payments.*', 'student_by_agent.id as lead_id', 'student_by_agent.name as student_name')
            ->latest('payments.created_at')->orderByDesc('payments.id')->limit(5)->get();

        return view('admin.accounting.index', compact('year', 'due', 'services', 'colors', 'monthly', 'totals', 'current', 'recent'));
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

     public function student_reviewold(Request $request)
    {
        $user = Auth::user();

        // Base Query WITH JOIN FIRST
        $query = Payment::query()
            ->join('student_by_agent', 'student_by_agent.email', '=', 'payments.customer_email');

        // ------------------------
        // ROLE FILTERS
        // ------------------------
        if ($user->hasRole('agent')) {
            $query->where(function ($q) use ($user) {
                $q->where(function ($qq) use ($user) {
                    $qq->where('student_by_agent.added_by_agent_id', $user->id)
                        ->where('payments.payment_status', 'success');
                })
                    ->orWhereNull('student_by_agent.added_by_agent_id');
            });
        }

        if ($user->hasRole('sub_agent')) {
            $query->where('student_by_agent.assigned_to', $user->id);
        }

        // ------------------------
        // SEARCH FILTERS
        // ------------------------
        if ($request->first_name) {
            $query->where('student_by_agent.name', 'like', '%' . $request->first_name . '%');
        }

        if ($request->email) {
            $query->where('student_by_agent.email', 'like', '%' . $request->email . '%');
        }

        if ($request->phone_number) {
            $query->where('student_by_agent.phone_number', 'like', '%' . $request->phone_number . '%');
        }

        // ------------------------
        // RESULT
        // ------------------------
        $students = $query
            ->select('student_by_agent.*',
                    'payments.created_at as payment_date' )
            ->distinct('student_by_agent.email')
           ->orderBy('student_by_agent.id', 'DESC')   // 👈 DESC ORDER ADDED
            ->paginate(15);

        return view('admin.accounting.student-reviews', compact('students'));
    }
  
  public function student_review(Request $request)
{
    $user = Auth::user();

    // ===================== STUDENT TABLE QUERY =====================
    $studentsQuery = Payment::query()
        ->join('student_by_agent', 'student_by_agent.email', '=', 'payments.customer_email')
        ->where('student_by_agent.lead_status', 7);

    // Role Filters
    if ($user->hasRole('agent')) {
        $studentsQuery->where(function ($q) use ($user) {
            $q->where(function ($qq) use ($user) {
                $qq->where('student_by_agent.added_by_agent_id', $user->id)
                    ->where('payments.payment_status', 'success');
            })->orWhereNull('student_by_agent.added_by_agent_id');
        });
    }

    if ($user->hasRole('sub_agent')) {
        $studentsQuery->where('student_by_agent.assigned_to', $user->id);
    }

    // Search Filters
    if ($request->first_name) {
        $studentsQuery->where('student_by_agent.name', 'like', '%' . $request->first_name . '%');
    }

    if ($request->email) {
        $studentsQuery->where('student_by_agent.email', 'like', '%' . $request->email . '%');
    }

    if ($request->phone_number) {
        $studentsQuery->where('student_by_agent.phone_number', 'like', '%' . $request->phone_number . '%');
    }

    if ($request->day) {
        $studentsQuery->whereDate('payments.created_at', $request->day);
    }

    if ($request->month) {
        $studentsQuery->whereMonth('payments.created_at', \Carbon\Carbon::parse($request->month)->month)
            ->whereYear('payments.created_at', \Carbon\Carbon::parse($request->month)->year);
    }

    if ($request->year) {
        $studentsQuery->whereYear('payments.created_at', $request->year);
    }

    $students = $studentsQuery
        ->select('student_by_agent.*', 'payments.amount', 'payments.created_at as payment_date')
        ->orderBy('payments.created_at', 'DESC')
        ->paginate(15);

    // ===================== TOTALS =====================
    $dailyTotal = collect();
    $monthlyTotal = collect();
    $yearlyTotal = collect();

    if ($request->day || $request->month || $request->year) {

        $totalQuery = Payment::query()
            ->join('student_by_agent', 'student_by_agent.email', '=', 'payments.customer_email')
            ->where('student_by_agent.lead_status', 7);

        // Role Filters
        if ($user->hasRole('agent')) {
            $totalQuery->where(function ($q) use ($user) {
                $q->where(function ($qq) use ($user) {
                    $qq->where('student_by_agent.added_by_agent_id', $user->id)
                        ->where('payments.payment_status', 'success');
                })->orWhereNull('student_by_agent.added_by_agent_id');
            });
        }

        if ($user->hasRole('sub_agent')) {
            $totalQuery->where('student_by_agent.assigned_to', $user->id);
        }

        // Same Filters
        if ($request->first_name) {
            $totalQuery->where('student_by_agent.name', 'like', '%' . $request->first_name . '%');
        }

        if ($request->email) {
            $totalQuery->where('student_by_agent.email', 'like', '%' . $request->email . '%');
        }

        if ($request->phone_number) {
            $totalQuery->where('student_by_agent.phone_number', 'like', '%' . $request->phone_number . '%');
        }

        if ($request->day) {
            $totalQuery->whereDate('payments.created_at', $request->day);
        }

        if ($request->month) {
            $totalQuery->whereMonth('payments.created_at', \Carbon\Carbon::parse($request->month)->month)
                ->whereYear('payments.created_at', \Carbon\Carbon::parse($request->month)->year);
        }

        if ($request->year) {
            $totalQuery->whereYear('payments.created_at', $request->year);
        }

        // Daily Total
        $dailyTotal = (clone $totalQuery)
            ->selectRaw('DATE(payments.created_at) as day, SUM(payments.amount) as total')
            ->groupBy('day')
            ->orderBy('day', 'DESC')
            ->get();

        // Monthly Total
        $monthlyTotal = (clone $totalQuery)
            ->selectRaw("DATE_FORMAT(payments.created_at,'%Y-%m') as month, SUM(payments.amount) as total")
            ->groupBy('month')
            ->orderBy('month', 'DESC')
            ->get();

        // Yearly Total
        $yearlyTotal = (clone $totalQuery)
            ->selectRaw("YEAR(payments.created_at) as year, SUM(payments.amount) as total")
            ->groupBy('year')
            ->orderBy('year', 'DESC')
            ->get();
    }

    return view('admin.accounting.student-reviews', compact(
        'students',
        'dailyTotal',
        'monthlyTotal',
        'yearlyTotal'
    ));
}

    public function student_view($id)
    {
        // $student=Student::with('country')->where('user_id',$id)->first();
        $student = StudentByAgent::where('id', $id)->first();

        $payments = Payment::with(['PaymentLink' => function ($query) {
            $query->with(['master_services' => function ($query) {

                $query->select('name', 'id', 'amount');
            }]);
        }])->where('payment_status', 'success')->where('customer_email', $student->email)->get();

        
        return view('admin.accounting.student-view', compact('student', 'payments'));
    }

    public function student_invoice($id)
    {

       $student = StudentByAgent::where('id', $id)->first();

          if (!$student) {
             
              $payments = collect();
            
              
          } else {
              $payments = Payment::with(['PaymentLink' => function ($query) {
                  $query->with(['master_services' => function ($query) {
                      $query->select('name', 'id', 'amount', 'created_at', 'updated_at');
                  }]);
              }])
              ->where('payment_status', 'success')
              ->where('customer_email', $student->email)
              ->get();
          }


        // dd($payments->PaymentLink);
        return view('admin.invoice', compact('student', 'payments'));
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
