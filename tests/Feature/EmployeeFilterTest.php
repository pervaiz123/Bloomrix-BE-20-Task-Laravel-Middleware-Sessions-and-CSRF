<?php

namespace Tests\Feature;

use Tests\Feature\Concerns\AuthenticatesAsAdmin;

use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EmployeeFilterTest extends TestCase
{
    use AuthenticatesAsAdmin;

    use RefreshDatabase;

    private function createDepartment(string $name): Department
    {
        return Department::factory()->create([
            'name' => $name,
        ]);
    }

    private function createDesignation(Department $department, string $name): Designation
    {
        return Designation::factory()->create([
            'department_id' => $department->id,
            'name' => $name,
        ]);
    }

    private function createEmployee(
        Department $department,
        Designation $designation,
        array $attributes = []
    ): Employee {
        return Employee::factory()->create(array_merge([
            'department_id' => $department->id,
            'designation_id' => $designation->id,
        ], $attributes));
    }

    public function test_search_matches_name_email_and_employee_code(): void
    {
        $department = $this->createDepartment('Search Department');
        $designation = $this->createDesignation($department, 'Search Role');

        $employee = $this->createEmployee($department, $designation, [
            'first_name' => 'Pervaiz',
            'last_name' => 'Ahmed',
            'email' => 'be18-search@example.test',
            'employee_code' => 'EMP-BE180001',
        ]);

        $otherEmployee = $this->createEmployee($department, $designation, [
            'first_name' => 'Different',
            'last_name' => 'Person',
            'email' => 'different@example.test',
            'employee_code' => 'EMP-BE180002',
        ]);

        foreach ([
            'Pervaiz Ahmed',
            'be18-search@example.test',
            'EMP-BE180001',
        ] as $search) {
            $this->get(route('employees.index', ['search' => $search]))
                ->assertOk()
                ->assertSee($employee->email)
                ->assertDontSee($otherEmployee->email);
        }
    }

    public function test_multiple_filters_are_combined(): void
    {
        $department = $this->createDepartment('Engineering');
        $designation = $this->createDesignation($department, 'Developer');
        $matchingEmployee = $this->createEmployee($department, $designation, [
            'status' => 'active',
            'date_of_joining' => '2025-06-15',
            'email' => 'matching@example.test',
        ]);

        $this->createEmployee($department, $designation, [
            'status' => 'inactive',
            'date_of_joining' => '2025-06-15',
            'email' => 'wrong-status@example.test',
        ]);

        $this->createEmployee($department, $designation, [
            'status' => 'active',
            'date_of_joining' => '2023-06-15',
            'email' => 'wrong-date@example.test',
        ]);

        $this->get(route('employees.index', [
            'department_ids' => [$department->id],
            'designation_ids' => [$designation->id],
            'statuses' => ['active'],
            'date_from' => '2025-01-01',
            'date_to' => '2025-12-31',
        ]))
            ->assertOk()
            ->assertSee($matchingEmployee->email)
            ->assertDontSee('wrong-status@example.test')
            ->assertDontSee('wrong-date@example.test');
    }

    public function test_multiple_values_for_each_filter_use_or_logic(): void
    {
        $firstDepartment = $this->createDepartment('First Department');
        $secondDepartment = $this->createDepartment('Second Department');
        $thirdDepartment = $this->createDepartment('Third Department');

        $firstDesignation = $this->createDesignation($firstDepartment, 'First Role');
        $secondDesignation = $this->createDesignation($secondDepartment, 'Second Role');
        $thirdDesignation = $this->createDesignation($thirdDepartment, 'Third Role');

        $firstEmployee = $this->createEmployee($firstDepartment, $firstDesignation, [
            'status' => 'active',
            'email' => 'first-match@example.test',
        ]);
        $secondEmployee = $this->createEmployee($secondDepartment, $secondDesignation, [
            'status' => 'inactive',
            'email' => 'second-match@example.test',
        ]);
        $thirdEmployee = $this->createEmployee($thirdDepartment, $thirdDesignation, [
            'status' => 'on_leave',
            'email' => 'not-a-match@example.test',
        ]);

        $this->get(route('employees.index', [
            'department_ids' => [$firstDepartment->id, $secondDepartment->id],
            'designation_ids' => [$firstDesignation->id, $secondDesignation->id],
            'statuses' => ['active', 'inactive'],
        ]))
            ->assertOk()
            ->assertSee($firstEmployee->email)
            ->assertSee($secondEmployee->email)
            ->assertDontSee($thirdEmployee->email);
    }

    public function test_employees_can_be_sorted_by_name_joining_date_and_department(): void
    {
        $zuluDepartment = $this->createDepartment('Zulu Department');
        $alphaDepartment = $this->createDepartment('Alpha Department');
        $zuluDesignation = $this->createDesignation($zuluDepartment, 'Zulu Role');
        $alphaDesignation = $this->createDesignation($alphaDepartment, 'Alpha Role');

        $this->createEmployee($zuluDepartment, $zuluDesignation, [
            'first_name' => 'Zack',
            'last_name' => 'Person',
            'date_of_joining' => '2025-01-01',
            'email' => 'zack@example.test',
        ]);
        $this->createEmployee($alphaDepartment, $alphaDesignation, [
            'first_name' => 'Alice',
            'last_name' => 'Person',
            'date_of_joining' => '2024-01-01',
            'email' => 'alice@example.test',
        ]);

        $this->get(route('employees.index', [
            'sort_by' => 'name',
            'sort_direction' => 'asc',
        ]))
            ->assertOk()
            ->assertSeeInOrder(['Alice Person', 'Zack Person']);

        $this->get(route('employees.index', [
            'sort_by' => 'name',
            'sort_direction' => 'desc',
        ]))
            ->assertOk()
            ->assertSeeInOrder(['Zack Person', 'Alice Person']);

        $this->get(route('employees.index', [
            'sort_by' => 'joining_date',
            'sort_direction' => 'asc',
        ]))
            ->assertOk()
            ->assertSeeInOrder(['2024-01-01', '2025-01-01']);

        $this->get(route('employees.index', [
            'sort_by' => 'department',
            'sort_direction' => 'asc',
        ]))
            ->assertOk()
            ->assertSeeInOrder(['Alice Person', 'Zack Person']);
    }

    public function test_pagination_preserves_active_filters(): void
    {
        $department = $this->createDepartment('Pagination Department');
        $designation = $this->createDesignation($department, 'Pagination Role');

        $this->createEmployee($department, $designation, [
            'status' => 'active',
        ]);
        Employee::factory()->count(11)->create([
            'department_id' => $department->id,
            'designation_id' => $designation->id,
            'status' => 'active',
        ]);

        $response = $this->get(route('employees.index', [
            'department_ids' => [$department->id],
            'statuses' => ['active'],
            'sort_by' => 'name',
            'sort_direction' => 'asc',
        ]))->assertOk();

        $response->assertViewHas('employees', function ($employees) use ($department): bool {
            $pageTwoUrl = $employees->url(2);

            return $employees->total() === 12
                && str_contains($pageTwoUrl, 'department_ids%5B0%5D='.$department->id)
                && str_contains($pageTwoUrl, 'statuses%5B0%5D=active')
                && str_contains($pageTwoUrl, 'sort_by=name');
        });
    }

    public function test_invalid_filter_values_are_rejected(): void
    {
        $this->getJson(route('employees.index', [
            'department_ids' => ['not-an-id'],
        ]))->assertUnprocessable()
            ->assertJsonValidationErrors('department_ids.0');

        $this->getJson(route('employees.index', [
            'sort_by' => 'salary',
        ]))->assertUnprocessable()
            ->assertJsonValidationErrors('sort_by');

        $this->getJson(route('employees.index', [
            'statuses' => ['unknown'],
        ]))->assertUnprocessable()
            ->assertJsonValidationErrors('statuses.0');

        $this->getJson(route('employees.index', [
            'date_from' => '2025-12-31',
            'date_to' => '2025-01-01',
        ]))->assertUnprocessable()
            ->assertJsonValidationErrors('date_to');
    }

    public function test_employee_listing_query_count_does_not_grow_per_employee(): void
    {
        $department = $this->createDepartment('Query Department');
        $designation = $this->createDesignation($department, 'Query Role');

        $this->createEmployee($department, $designation);
        $singleEmployeeQueryCount = $this->countEmployeeListingSelects();

        Employee::factory()->count(14)->create([
            'department_id' => $department->id,
            'designation_id' => $designation->id,
        ]);
        $multipleEmployeeQueryCount = $this->countEmployeeListingSelects();

        $this->assertSame($singleEmployeeQueryCount, $multipleEmployeeQueryCount);
    }

    private function countEmployeeListingSelects(): int
    {
        $count = 0;

        DB::listen(function (QueryExecuted $query) use (&$count): void {
            if (str_starts_with(strtolower(ltrim($query->sql)), 'select')) {
                $count++;
            }
        });

        $this->get(route('employees.index'))->assertOk();

        return $count;
    }
}
