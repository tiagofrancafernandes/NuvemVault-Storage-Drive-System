<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Plan;
use App\Models\User;
use App\Services\LocaleResolverService;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndLocaleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PlanSeeder::class);
    }

    public function testRegisterAssignsFreePlanAndLowercasesEmail(): void
    {
        $response = $this->post('/register', [
            'name' => 'Ana Silva',
            'email' => 'ANA.SILVA@EXAMPLE.COM',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
        ]);

        $response->assertRedirect(route('drive.index'));
        $this->assertAuthenticated();

        $user = User::where('email', 'ana.silva@example.com')->firstOrFail();
        $freePlan = Plan::where('slug', 'free')->firstOrFail();

        $this->assertDatabaseHas('subscriptions', [
            'user_id' => $user->id,
            'plan_id' => $freePlan->id,
            'status' => 'active',
        ]);
    }

    public function testRegisterWithSelectedPaidPlanRecordsPaymentReference(): void
    {
        $response = $this->post('/register', [
            'name' => 'Bruno Costa',
            'email' => 'bruno@example.com',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'plan' => 'pro',
        ]);

        $response->assertRedirect(route('drive.index'));

        $user = User::where('email', 'bruno@example.com')->firstOrFail();
        $proPlan = Plan::where('slug', 'pro')->firstOrFail();

        $subscription = $user->activeSubscription()->firstOrFail();
        $this->assertSame($proPlan->id, $subscription->plan_id);
        $this->assertNotNull($subscription->payment_reference);
        $this->assertNotNull($subscription->current_period_end);
    }

    public function testLoginRedirectsUserToDriveAndSuperadminToAdmin(): void
    {
        $regularUser = User::factory()->create([
            'password' => Hash::make('secret123'),
            'role' => UserRole::User,
        ]);
        $superadmin = User::factory()->create([
            'password' => Hash::make('secret123'),
            'role' => UserRole::Superadmin,
        ]);

        $this->post('/login', [
            'email' => $regularUser->email,
            'password' => 'secret123',
        ])->assertRedirect(route('drive.index'));

        $this->post('/logout')->assertRedirect(route('home'));

        $this->post('/login', [
            'email' => $superadmin->email,
            'password' => 'secret123',
        ])->assertRedirect(route('admin.dashboard'));
    }

    public function testLoginRejectsInvalidCredentials(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('correct-password'),
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function testSuspendedUserCannotLoginAndActiveSessionIsInvalidated(): void
    {
        $suspendedUser = User::factory()->create([
            'password' => Hash::make('secret123'),
            'status' => 'suspended',
            'suspended_at' => now(),
        ]);

        $this->post('/login', [
            'email' => $suspendedUser->email,
            'password' => 'secret123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        $this->actingAs($suspendedUser)
            ->get(route('drive.index'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function testLocaleSwitchNormalizesAndPersistsToSessionAndUser(): void
    {
        $user = User::factory()->create(['locale' => LocaleResolverService::EN_US]);

        $this->actingAs($user)
            ->post(route('locale.update'), ['locale' => 'pt--BR'])
            ->assertSessionHas('locale', LocaleResolverService::PT_BR);

        $this->assertSame(LocaleResolverService::PT_BR, $user->fresh()->locale);
    }

    public function testThemeSwitchValidatesAndPersists(): void
    {
        $user = User::factory()->create(['theme' => 'light']);

        $this->actingAs($user)
            ->post(route('theme.update'), ['theme' => 'invalid'])
            ->assertSessionHasErrors('theme');

        $this->actingAs($user)
            ->post(route('theme.update'), ['theme' => 'dark'])
            ->assertSessionHas('theme', 'dark');

        $this->assertSame('dark', $user->fresh()->theme);
    }
}
