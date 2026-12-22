<?php

namespace Tests\Feature;

use Tests\Feature\Concerns\AuthenticatesAsAdmin;

use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeFormRequestTest extends TestCase
{
    use AuthenticatesAsAdmin;

    use RefreshDatabase;

    private function validEmployeeData(): array
    {
        $department = Department::factory()->create();
        $designation = Designation::factory()->create([
            'department_id' => $department->id,
        ]);

        return [
            'first_name' => 'Pervaiz',
            'last_name' => 'Ahmed',
            'email' => fake()->unique()->safeEmail(),
            'phone' => '03001234567',
            'department_id' => $department->id,
            'designation_id' => $designation->id,
            'date_of_joining' => '2025-01-15',
            'employment_type' => 'permanent',
            'salary' => 75000,
            'status' => 'active',
            'address' => 'Karachi, Pakistan',
        ];
    }

    public function test_employee_can_be_created_and_employee_code_is_generated(): void
    {
        $data = $this->validEmployeeData();

        $this->post(route('employees.store'), $data)
            ->assertRedirect();

        $employee = Employee::query()
            ->where('email', $data['email'])
            ->firstOrFail();

        $this->assertMatchesRegularExpression(
            '/\AEMP-[A-Z0-9]{10}\z/',
            $employee->employee_code
        );
    }

    public function test_store_rejects_an_email_already_used_by_another_employee(): void
    {
        $existingEmployee = Employee::factory()->create();
        $data = $this->validEmployeeData();
        $data['email'] = strtoupper($existingEmployee->email);

        $this->post(route('employees.store'), $data)
            ->assertSessionHasErrors('email');

        $this->assertDatabaseCount('employees', 1);
    }

    public function test_update_allows_the_current_employees_existing_email(): void
    {
        $employee = Employee::factory()->create();
        $data = $this->validEmployeeData();
        $data['email'] = strtoupper($employee->email);

        $this->put(route('employees.update', $employee), $data)
            ->assertRedirect();

        $this->assertDatabaseHas('employees', [
            'id' => $employee->id,
            'email' => strtolower($employee->email),
            'first_name' => 'Pervaiz',
        ]);
    }

    public function test_update_rejects_an_email_used_by_another_employee(): void
    {
        $employee = Employee::factory()->create();
        $anotherEmployee = Employee::factory()->create();
        $originalFirstName = $employee->first_name;
        $data = $this->validEmployeeData();
        $data['email'] = $anotherEmployee->email;
        $data['first_name'] = 'This must not be saved';

        $this->put(route('employees.update', $employee), $data)
            ->assertSessionHasErrors('email');

        $this->assertDatabaseHas('employees', [
            'id' => $employee->id,
            'first_name' => $originalFirstName,
        ]);
        $this->assertDatabaseCount('employees', 2);
    }

    public function test_store_rejects_nonexistent_department_and_designation_ids(): void
    {
        $data = $this->validEmployeeData();
        $data['department_id'] = 999999;
        $data['designation_id'] = 999999;

        $this->post(route('employees.store'), $data)
            ->assertSessionHasErrors(['department_id', 'designation_id']);

        $this->assertDatabaseCount('employees', 0);
    }

    public function test_store_rejects_a_designation_from_a_different_department(): void
    {
        $data = $this->validEmployeeData();
        $anotherDepartment = Department::factory()->create();
        $otherDesignation = Designation::factory()->create([
            'department_id' => $anotherDepartment->id,
        ]);
        $data['designation_id'] = $otherDesignation->id;

        $this->post(route('employees.store'), $data)
            ->assertSessionHasErrors('designation_id');

        $this->assertDatabaseCount('employees', 0);
    }

    public function test_employee_code_must_match_the_required_format(): void
    {
        $data = $this->validEmployeeData();
        $data['employee_code'] = 'EMP-SHORT';

        $this->post(route('employees.store'), $data)
            ->assertSessionHasErrors('employee_code');

        $this->assertDatabaseCount('employees', 0);
    }

    public function test_valid_employee_code_is_normalized_and_accepted(): void
    {
        $data = $this->validEmployeeData();
        $data['employee_code'] = 'emp-abcd123456';

        $this->post(route('employees.store'), $data)
            ->assertRedirect();

        $this->assertDatabaseHas('employees', [
            'email' => $data['email'],
            'employee_code' => 'EMP-ABCD123456',
        ]);
    }

    public function test_employee_code_must_be_unique(): void
    {
        $existingEmployee = Employee::factory()->create();
        $data = $this->validEmployeeData();
        $data['employee_code'] = $existingEmployee->employee_code;

        $this->post(route('employees.store'), $data)
            ->assertSessionHasErrors('employee_code');

        $this->assertDatabaseCount('employees', 1);
    }

    public function test_invalid_employee_fields_are_rejected_without_creating_a_record(): void
    {
        $data = $this->validEmployeeData();
        $data['phone'] = str_repeat('1', 31);
        $data['date_of_joining'] = 'not-a-date';
        $data['employment_type'] = 'freelance';
        $data['salary'] = -1;
        $data['status'] = 'pending';

        $this->post(route('employees.store'), $data)
            ->assertSessionHasErrors([
                'phone',
                'date_of_joining',
                'employment_type',
                'salary',
                'status',
            ]);

        $this->assertDatabaseCount('employees', 0);
    }

    public function test_employment_type_and_status_errors_are_displayed_in_the_blade_form(): void
    {
        $data = $this->validEmployeeData();
        $data['employment_type'] = 'freelance';
        $data['status'] = 'pending';

        $this->from(route('employees.create'))
            ->post(route('employees.store'), $data)
            ->assertRedirect(route('employees.create'))
            ->assertSessionHasErrors(['employment_type', 'status']);

        $this->withViewErrors([
            'employment_type' => ['Please select a valid employment type.'],
            'status' => ['Please select a valid employment status.'],
        ])
            ->view('employees.partials.form', [
                'employee' => null,
                'departments' => collect(),
                'designations' => collect(),
                'submitLabel' => 'Save Employee',
            ])
            ->assertSee('Please select a valid employment type.')
            ->assertSee('Please select a valid employment status.');

        $this->assertDatabaseCount('employees', 0);
    }

    public function test_json_requests_receive_a_422_validation_response(): void
    {
        $data = $this->validEmployeeData();
        $data['email'] = 'not-an-email-address';

        $this->postJson(route('employees.store'), $data)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertDatabaseCount('employees', 0);
    }
}
