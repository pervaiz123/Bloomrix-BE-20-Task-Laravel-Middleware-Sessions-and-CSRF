<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class EmployeePortalController extends Controller
{
    public function dashboard(Request $request): View
    {
        $employee = $request->attributes->get('currentEmployee');
        $lastAccessedAt = now()->toDateTimeString();

        $request->session()->put('portal.last_accessed_at', $lastAccessedAt);
        $lastAccessedAt = $request->session()->get('portal.last_accessed_at');

        return view('employee-portal.dashboard', compact('employee', 'lastAccessedAt'));
    }
}
