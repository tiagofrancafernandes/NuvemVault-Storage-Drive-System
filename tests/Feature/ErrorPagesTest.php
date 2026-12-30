<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PlanSeeder::class);
    }

    public function testNotFoundRendersInertiaErrorPageWithStatus404(): void
    {
        $response = $this->get('/this-route-does-not-exist');

        $response->assertNotFound();
        $response->assertInertia(
            fn (Assert $page) => $page
                ->component('Error')
                ->where('status', 404)
        );
    }

    public function testForbiddenRendersInertiaErrorPageWithStatus403(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);

        $response = $this->actingAs($user)->get(route('admin.dashboard'));

        $response->assertForbidden();
        $response->assertInertia(
            fn (Assert $page) => $page
                ->component('Error')
                ->where('status', 403)
        );
    }

    public function testJsonRequestsStillReceiveJsonOnErrors(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);

        $this->actingAs($user)
            ->getJson(route('admin.dashboard'))
            ->assertForbidden()
            ->assertJsonStructure(['message']);
    }
}
