<?php

namespace App\Http\Requests;

use App\Rules\EmployeeCodeFormat;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

abstract class EmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        $email = $this->input('email');
        if (is_string($email)) {
            $normalized['email'] = strtolower(trim($email));
        }

        $employeeCode = $this->input('employee_code');
        if (is_string($employeeCode)) {
            $normalized['employee_code'] = strtoupper(trim($employeeCode));
        }

        if ($normalized !== []) {
            $this->merge($normalized);
        }
    }

    protected function employeeRules(
        Unique $emailUniqueRule,
        Unique $employeeCodeUniqueRule
    ): array {
        $departmentId = $this->input('department_id');
        $departmentId = is_int($departmentId)
            ? $departmentId
            : (is_string($departmentId) && ctype_digit($departmentId)
                ? (int) $departmentId
                : null);

        return [
            'employee_code' => [
                'sometimes',
                'string',
                'max:30',
                new EmployeeCodeFormat,
                $employeeCodeUniqueRule,
            ],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email:rfc', 'max:150', $emailUniqueRule],
            'phone' => ['nullable', 'string', 'max:30'],
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'designation_id' => [
                'required',
                'integer',
                Rule::exists('designations', 'id')->where(
                    fn (QueryBuilder $query) => $query->where('department_id', $departmentId)
                ),
            ],
            'date_of_joining' => ['required', 'date_format:Y-m-d'],
            'employment_type' => ['required', Rule::in(['permanent', 'contract', 'part_time'])],
            'salary' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'status' => ['required', Rule::in(['active', 'inactive', 'on_leave'])],
            'address' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'first_name.required' => 'Please enter the employee first name.',
            'last_name.required' => 'Please enter the employee last name.',
            'email.required' => 'Please enter the employee email address.',
            'email.email' => 'Please enter a valid email address.',
            'email.unique' => 'This email address is already assigned to another employee.',
            'phone.string' => 'The phone number must be text.',
            'phone.max' => 'The phone number may not exceed 30 characters.',
            'department_id.required' => 'Please select a department.',
            'department_id.exists' => 'Please select an existing department.',
            'designation_id.required' => 'Please select a designation.',
            'designation_id.exists' => 'The selected designation must belong to the selected department.',
            'date_of_joining.required' => 'Please enter the joining date.',
            'date_of_joining.date_format' => 'The joining date must be a valid date in YYYY-MM-DD format.',
            'employment_type.required' => 'Please select an employment type.',
            'employment_type.in' => 'Please select a valid employment type.',
            'salary.required' => 'Please enter the employee salary.',
            'salary.numeric' => 'The salary must be a number.',
            'salary.min' => 'The salary cannot be negative.',
            'salary.max' => 'The salary exceeds the supported maximum.',
            'status.required' => 'Please select an employment status.',
            'status.in' => 'Please select a valid employment status.',
            'employee_code.unique' => 'This employee code is already in use.',
        ];
    }

    public function attributes(): array
    {
        return [
            'employee_code' => 'employee code',
            'first_name' => 'first name',
            'last_name' => 'last name',
            'department_id' => 'department',
            'designation_id' => 'designation',
            'date_of_joining' => 'joining date',
            'employment_type' => 'employment type',
        ];
    }
}
