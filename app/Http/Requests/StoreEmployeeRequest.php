<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class StoreEmployeeRequest extends EmployeeRequest
{
    public function rules(): array
    {
        return $this->employeeRules(
            Rule::unique('employees', 'email'),
            Rule::unique('employees', 'employee_code')
        );
    }
}
