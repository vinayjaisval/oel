<?php

namespace App\Http\Controllers;

use App\Models\Program;
use App\Models\Student;
use App\Models\StudentByAgent;
use App\Models\University;
use Illuminate\Http\Request;

class HeaderSearchController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        abort_if($user->hasRole('student'), 403);
        $term = trim($request->validate(['q' => 'required|string|min:2|max:100'])['q']);
        abort_if(mb_strlen($term) < 2, 422);
        $like = '%' . addcslashes($term, '%_\\') . '%';
        $groups = [];
        $people = function ($query, $fields) use ($like) {
            return $query->where(function ($match) use ($like, $fields) {
                foreach ([...$fields, 'email', 'phone_number'] as $field) {
                    $match->orWhere($field, 'like', $like);
                }
            })->latest('id')->limit(4)->get(['id', ...$fields, 'email', 'phone_number'])
                ->map(function ($row) use ($fields) {
                    $phone = preg_replace('/\D/', '', (string) $row->phone_number);
                    return [
                        'id' => $row->id,
                        'name' => trim(implode(' ', array_map(fn ($key) => $row->$key, $fields))),
                        'email' => $row->email,
                        'phone' => strlen($phone) >= 7 ? substr($phone, 0, 2) . '•••••' . substr($phone, -3) : '',
                    ];
                });
        };

        if ($user->can('student.view')) {
            $groups['Students'] = $people(Student::visibleTo($user), ['first_name', 'last_name']);
        }
        if ($user->can('leads_lists.view')) {
            $groups['Leads'] = $people(StudentByAgent::visibleTo($user), ['name']);
        }
        if ($user->can('manage_program.manage_program_view')) {
            $groups['Programs'] = Program::where('name', 'like', $like)->orderBy('name')->limit(4)->get(['id', 'name']);
        } elseif ($user->hasRole(['agent', 'sub_agent'])) {
            $groups['Programs'] = Program::where('is_approved', 1)->where('name', 'like', $like)
                ->orderBy('name')->limit(4)->get(['id', 'name']);
        }
        if ($user->can('manage_university.manage_university_view') || $user->can('approve_university.approve_university_view')) {
            $groups['Universities'] = University::where('is_approved', 1)->where('is_draft', 0)
                ->when(!$user->hasRole(['Administrator', 'Data oprator', 'Sub Data-Operator', 'Digital Marketing']),
                    fn ($query) => $query->where('user_id', $user->id))
                ->where('university_name', 'like', $like)
                ->orderBy('university_name')->limit(4)->get(['id', 'university_name as name']);
        }

        return response()->json($groups)->header('Cache-Control', 'private, no-store');
    }
}
