<?php

namespace App\Http\Controllers\Public;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Services\LocaleResolverService;
use App\Services\Payment\PaymentGatewayInterface;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class AuthController extends Controller
{
    public function showLogin(): Response
    {
        return Inertia::render('Public/Auth/Login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors([
                'email' => __('auth.failed'),
            ])->onlyInput('email');
        }

        $user = $request->user();

        if ($user->isSuspended()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors([
                'email' => app()->getLocale() === 'pt-BR'
                    ? 'Sua conta está suspensa.'
                    : 'Your account is suspended.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended($user->isSuperadmin() ? route('admin.dashboard') : route('drive.index'));
    }

    public function showRegister(Request $request): Response
    {
        return Inertia::render('Public/Auth/Register', [
            'plans' => Plan::where('is_active', true)->orderBy('sort_order')->get(),
            'selectedPlan' => $request->query('plan', 'free'),
        ]);
    }

    public function register(Request $request, LocaleResolverService $resolver, PaymentGatewayInterface $gateway): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'plan' => ['nullable', 'string', 'exists:plans,slug'],
        ]);

        $locale = $resolver->resolve($request);

        $user = User::create([
            'name' => $validated['name'],
            'email' => strtolower($validated['email']),
            'password' => Hash::make($validated['password']),
            'role' => UserRole::User,
            'status' => 'active',
            'locale' => $locale,
            'theme' => $request->session()->get('theme', 'light'),
        ]);

        $plan = Plan::where('slug', $validated['plan'] ?? 'free')->first()
            ?? Plan::where('slug', 'free')->first();

        if ($plan) {
            $paymentRef = null;

            if ($plan->monthly_price_cents > 0) {
                $charge = $gateway->chargeSubscription($user, $plan);
                $paymentRef = $charge['reference'];
            }

            Subscription::create([
                'user_id' => $user->id,
                'plan_id' => $plan->id,
                'status' => 'active',
                'current_period_start' => now(),
                'current_period_end' => $plan->monthly_price_cents > 0 ? now()->addMonth() : null,
                'payment_reference' => $paymentRef,
            ]);
        }

        event(new Registered($user));

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('drive.index');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
