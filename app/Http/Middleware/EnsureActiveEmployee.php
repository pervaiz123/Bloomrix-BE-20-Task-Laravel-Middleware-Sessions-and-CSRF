<?php

namespace App\Http\Middleware;

use App\Models\Employee;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveEmployee
{
    public function handle(Request $request, Closure $next): Response
    {
        $employee = Employee::query()
            ->where('email', $request->user()->email)
            ->first();

        if (! $employee || $employee->status !== 'active') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->with('error', 'Your employee account is inactive or is not linked to an employee record.');
        }

        $request->attributes->set('currentEmployee', $employee);

        return $next($request);
    }
}
