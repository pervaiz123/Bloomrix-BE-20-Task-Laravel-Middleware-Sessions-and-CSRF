<?php

namespace App\Http\Requests;

use App\Models\Employee;
use Illuminate\Validation\Rule;

class UpdateEmployeeRequest extends EmployeeRequest
{
    public function rules(): array
    {
        $employee = $this->route('employee');
        abort_unless($employee instanceof Employee, 404);

        return $this->employeeRules(
            Rule::unique('employees', 'email')->ignore($employee->getKey()),
            Rule::unique('employees', 'employee_code')->ignore($employee->getKey())
        );
    }
}
