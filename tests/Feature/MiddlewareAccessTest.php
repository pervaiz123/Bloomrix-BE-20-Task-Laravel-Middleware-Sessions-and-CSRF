<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MiddlewareAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_employee_or_administrator_routes(): void
    {
        $this->get(route('employee.portal.dashboard'))->assertRedirect(route('login'));
        $this->get(route('employees.index'))->assertRedirect(route('login'));
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_employee_can_access_the_employee_portal_but_not_admin_routes(): void
    {
        $user = $this->createEmployeeUser('active');

        $this->actingAs($user)
            ->get(route('employee.portal.dashboard'))
            ->assertOk()
            ->assertSee('Employee Portal');

        $this->actingAs($user)
            ->get(route('employees.index'))
            ->assertForbidden();
    }

    public function test_inactive_employee_is_signed_out_and_denied_portal_access(): void
    {
        $user = $this->createEmployeeUser('inactive');

        $this->actingAs($user)
            ->get(route('employee.portal.dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');

        $this->assertGuest();
    }

    public function test_employee_without_matching_employee_record_cannot_access_portal(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => 'employee'])->save();

        $this->actingAs($user)
            ->get(route('employee.portal.dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');

        $this->assertGuest();
    }

    public function test_administrator_can_access_employee_management_but_not_employee_portal(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();

        $this->actingAs($admin)
            ->get(route('employees.index'))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('employee.portal.dashboard'))
            ->assertForbidden();
    }

    public function test_login_uses_flash_messages_and_redirects_by_role(): void
    {
        $admin = User::factory()->create([
            'password' => Hash::make('StrongPass123!'),
        ]);
        $admin->forceFill(['role' => 'admin'])->save();

        $this->post(route('login.store'), [
            'email' => $admin->email,
            'password' => 'StrongPass123!',
        ])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('success');
    }

    public function test_login_rejects_invalid_credentials_with_an_error_flash(): void
    {
        $this->post(route('login.store'), [
            'email' => 'unknown@example.test',
            'password' => 'incorrect-password',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');
    }

    public function test_login_route_has_request_throttling(): void
    {
        $route = app('router')->getRoutes()->getByName('login.store');

        $this->assertNotNull($route);
        $this->assertContains('throttle:5,1', $route->middleware());
    }

    private function createEmployeeUser(string $status): User
    {
        $user = User::factory()->create();

        Employee::factory()->create([
            'email' => $user->email,
            'status' => $status,
        ]);

        $user->forceFill(['role' => 'employee'])->save();

        return $user->fresh();
    }
}
