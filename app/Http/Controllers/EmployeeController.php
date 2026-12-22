<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEmployeeRequest;
use App\Http\Requests\UpdateEmployeeRequest;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\Project;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'department_ids' => ['sometimes', 'array', 'max:20'],
            'department_ids.*' => ['integer', 'distinct', 'exists:departments,id'],
            'designation_ids' => ['sometimes', 'array', 'max:20'],
            'designation_ids.*' => ['integer', 'distinct', 'exists:designations,id'],
            'statuses' => ['sometimes', 'array', 'max:3'],
            'statuses.*' => ['string', Rule::in(['active', 'inactive', 'on_leave'])],
            'date_from' => ['nullable', 'date'],
            'date_to' => array_merge(
                ['nullable', 'date'],
                $request->filled('date_from') ? ['after_or_equal:date_from'] : []
            ),
            'sort_by' => ['nullable', Rule::in(['name', 'joining_date', 'department'])],
            'sort_direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ]);

        $employees = Employee::query()
            ->with([
                'department:id,name',
                'designation:id,name',
            ])
            ->when(
                isset($filters['search']) && $filters['search'] !== '',
                fn (Builder $query) => $query->search($filters['search'])
            )
            ->when(
                $filters['department_ids'] ?? [],
                fn (Builder $query, array $ids) => $query->filterDepartments($ids)
            )
            ->when(
                $filters['designation_ids'] ?? [],
                fn (Builder $query, array $ids) => $query->filterDesignations($ids)
            )
            ->when(
                $filters['statuses'] ?? [],
                fn (Builder $query, array $statuses) => $query->filterStatuses($statuses)
            )
            ->when(
                $filters['date_from'] ?? $filters['date_to'] ?? null,
                fn (Builder $query) => $query->joiningDateRange(
                    $filters['date_from'] ?? null,
                    $filters['date_to'] ?? null
                )
            )
            ->sortBy(
                $filters['sort_by'] ?? 'joining_date',
                $filters['sort_direction'] ?? 'desc'
            )
            ->paginate(10)
            ->withQueryString();

        return view('employees.index', [
            'employees' => $employees,
            'departments' => Department::query()
                ->orderBy('name')
                ->get(['id', 'name']),
            'designations' => Designation::query()
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }

    public function create(): View
    {
        return view('employees.create', [
            'departments' => Department::orderBy('name')->get(),
            'designations' => Designation::orderBy('name')->get(),
        ]);
    }

    public function store(StoreEmployeeRequest $request): RedirectResponse
    {
        $employee = Employee::create($request->validated());

        return redirect()
            ->route('employees.show', $employee)
            ->with('success', 'Employee created successfully.');
    }

    public function show(Employee $employee): View
    {
        $employee->load([
            'department',
            'designation',
            'documents',
            'projects',
        ]);

        $availableProjects = Project::query()
            ->whereDoesntHave('employees', function (Builder $query) use ($employee) {
                $query->whereKey($employee->getKey());
            })
            ->orderBy('name')
            ->get();

        return view('employees.show', compact('employee', 'availableProjects'));
    }

    public function edit(Employee $employee): View
    {
        return view('employees.edit', [
            'employee' => $employee,
            'departments' => Department::orderBy('name')->get(),
            'designations' => Designation::orderBy('name')->get(),
        ]);
    }

    public function update(
        UpdateEmployeeRequest $request,
        Employee $employee
    ): RedirectResponse {
        $employee->update($request->validated());

        return redirect()
            ->route('employees.show', $employee)
            ->with('success', 'Employee updated successfully.');
    }

    public function destroy(Employee $employee): RedirectResponse
    {
        $employee->delete();

        return redirect()
            ->route('employees.index')
            ->with('success', 'Employee moved to trash successfully.');
    }

    public function trashed(): View
    {
        $employees = Employee::onlyTrashed()
            ->with(['department', 'designation'])
            ->latest('deleted_at')
            ->paginate(10);

        return view('employees.trashed', compact('employees'));
    }

    public function restore(int $id): RedirectResponse
    {
        $employee = Employee::onlyTrashed()->findOrFail($id);

        $employee->restore();

        return redirect()
            ->route('employees.show', $employee)
            ->with('success', 'Employee restored successfully.');
    }
}
