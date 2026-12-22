@extends('layouts.app')

@section('title', 'Employees')

@section('content')
    <div class="card">
        <h1>Employee Management</h1>

        <p>Search, filter and sort employee records.</p>

        <a href="{{ route('employees.create') }}" class="btn">
            Register Employee
        </a>

        <a href="{{ route('employees.trashed') }}" class="btn btn-secondary">
            Deleted Employees
        </a>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('employees.index') }}">
            <div class="filters">
                <div>
                    <label for="search">Search by name, email or employee code</label>
                    <input
                        type="text"
                        id="search"
                        name="search"
                        value="{{ request('search') }}"
                        maxlength="100"
                    >
                </div>

                <div>
                    <label for="department_ids">Departments (multiple)</label>
                    <select id="department_ids" name="department_ids[]" multiple size="4">
                        @foreach ($departments as $department)
                            <option
                                value="{{ $department->id }}"
                                @selected(in_array($department->id, (array) request('department_ids', [])))
                            >
                                {{ $department->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="designation_ids">Designations (multiple)</label>
                    <select id="designation_ids" name="designation_ids[]" multiple size="4">
                        @foreach ($designations as $designation)
                            <option
                                value="{{ $designation->id }}"
                                @selected(in_array($designation->id, (array) request('designation_ids', [])))
                            >
                                {{ $designation->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="statuses">Employment status (multiple)</label>
                    <select id="statuses" name="statuses[]" multiple size="3">
                        <option value="active" @selected(in_array('active', (array) request('statuses', [])))>Active</option>
                        <option value="inactive" @selected(in_array('inactive', (array) request('statuses', [])))>Inactive</option>
                        <option value="on_leave" @selected(in_array('on_leave', (array) request('statuses', [])))>On Leave</option>
                    </select>
                </div>

                <div>
                    <label for="date_from">Joining date from</label>
                    <input type="date" id="date_from" name="date_from" value="{{ request('date_from') }}">
                </div>

                <div>
                    <label for="date_to">Joining date to</label>
                    <input type="date" id="date_to" name="date_to" value="{{ request('date_to') }}">
                </div>

                <div>
                    <label for="sort_by">Sort by</label>
                    <select id="sort_by" name="sort_by">
                        <option value="name" @selected(request('sort_by') === 'name')>Name</option>
                        <option value="joining_date" @selected(request('sort_by', 'joining_date') === 'joining_date')>Joining date</option>
                        <option value="department" @selected(request('sort_by') === 'department')>Department</option>
                    </select>
                </div>

                <div>
                    <label for="sort_direction">Sort direction</label>
                    <select id="sort_direction" name="sort_direction">
                        <option value="asc" @selected(request('sort_direction') === 'asc')>Ascending</option>
                        <option value="desc" @selected(request('sort_direction', 'desc') === 'desc')>Descending</option>
                    </select>
                </div>

                <div class="actions">
                    <button type="submit">Apply Filters</button>
                    <a href="{{ route('employees.index') }}" class="btn btn-secondary">Reset</a>
                </div>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Employees ({{ $employees->total() }})</h2>

        <div style="overflow-x:auto">
            <table>
                <thead>
                    <tr>
                        <th>Employee Code</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Department</th>
                        <th>Designation</th>
                        <th>Joining Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($employees as $employee)
                        <tr>
                            <td>{{ $employee->employee_code }}</td>
                            <td>{{ $employee->full_name }}</td>
                            <td>{{ $employee->email }}</td>
                            <td>{{ $employee->department?->name }}</td>
                            <td>{{ $employee->designation?->name }}</td>
                            <td>{{ $employee->date_of_joining->format('Y-m-d') }}</td>
                            <td>
                                <span class="badge badge-{{ $employee->status }}">
                                    {{ ucfirst(str_replace('_', ' ', $employee->status)) }}
                                </span>
                            </td>
                            <td>
                                <div class="actions">
                                    <a href="{{ route('employees.show', $employee) }}" class="btn">View</a>
                                    <a href="{{ route('employees.edit', $employee) }}" class="btn btn-secondary">Edit</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">No employees match the selected filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $employees->links() }}
    </div>
@endsection
