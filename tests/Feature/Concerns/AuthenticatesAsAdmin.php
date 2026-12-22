<?php

namespace Tests\Feature\Concerns;

use App\Models\User;

trait AuthenticatesAsAdmin
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->authenticateAsAdmin();
    }

    protected function authenticateAsAdmin(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();

        $this->actingAs($admin);
    }
}
