<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RequireStaff
{
    private const ROLES = [
        'Administrator', 'Sub Admin', 'agent', 'sub_agent', 'Application Punching',
        'Data oprator', 'Sub Data-Operator', 'Digital Marketing', 'visa',
    ];

    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        abort_if($user === null, 403);

        if ($user->hasAnyRole(self::ROLES)) {
            return $next($request);
        }

        if ($request->routeIs('apply-oel-360') && ($user->hasRole('student') || $user->admin_type === 'student')) {
            return redirect()->route('student-oel-360');
        }

        abort(403);
    }
}
