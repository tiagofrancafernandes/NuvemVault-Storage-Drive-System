<?php

namespace App\Http\Controllers\Drive;

use App\Http\Controllers\Controller;
use App\Models\Team;
use App\Models\User;
use App\Services\QuotaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TeamController extends Controller
{
    public function index(Request $request, QuotaService $quota): Response
    {
        $user = $request->user();
        $plan = $quota->getActivePlan($user);

        $teams = Team::query()
            ->where('owner_id', $user->id)
            ->orWhereHas('members', fn ($q) => $q->where('users.id', $user->id))
            ->with(['owner:id,name,email', 'members:id,name,email'])
            ->withCount(['shares', 'members'])
            ->orderBy('name')
            ->get()
            ->map(fn (Team $t) => [
                'id' => $t->id,
                'name' => $t->name,
                'slug' => $t->slug,
                'description' => $t->description,
                'is_owner' => $t->owner_id === $user->id,
                'owner_name' => $t->owner?->name,
                'shares_count' => $t->shares_count,
                'members_count' => $t->members_count,
                'members' => $t->members->map(fn (User $m) => [
                    'id' => $m->id,
                    'name' => $m->name,
                    'email' => $m->email,
                    'role' => $m->pivot->role,
                ]),
            ]);

        return Inertia::render('Drive/Teams', [
            'teams' => $teams,
            'maxTeams' => $plan->max_teams,
            'maxTeamMembers' => $plan->max_team_members,
        ]);
    }

    public function store(Request $request, QuotaService $quota): RedirectResponse
    {
        $user = $request->user();
        $plan = $quota->getActivePlan($user);

        if ($plan->max_teams !== null && $user->ownedTeams()->count() >= $plan->max_teams) {
            return back()->with('error', app()->getLocale() === 'pt-BR'
                ? "Seu plano permite até {$plan->max_teams} Team(s). Faça upgrade para criar mais."
                : "Your plan allows up to {$plan->max_teams} Team(s). Upgrade to create more.");
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        Team::create([
            'owner_id' => $user->id,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
        ]);

        return back()->with('success', app()->getLocale() === 'pt-BR' ? 'Team criado.' : 'Team created.');
    }

    public function destroy(Team $team): RedirectResponse
    {
        $this->authorize('delete', $team);

        $team->delete();

        return back()->with('success', app()->getLocale() === 'pt-BR' ? 'Team removido.' : 'Team deleted.');
    }

    public function addMember(Request $request, Team $team): RedirectResponse
    {
        $this->authorize('manage', $team);

        $validated = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
            'role' => ['required', 'in:member,maintainer'],
        ]);

        $member = User::whereRaw('LOWER(email) = ?', [strtolower($validated['email'])])->firstOrFail();

        $team->members()->syncWithoutDetaching([
            $member->id => [
                'role' => $validated['role'],
                'added_by_id' => $request->user()->id,
            ],
        ]);

        return back()->with('success', app()->getLocale() === 'pt-BR' ? 'Membro adicionado ao Team.' : 'Member added to Team.');
    }

    public function removeMember(Team $team, User $user): RedirectResponse
    {
        $this->authorize('manage', $team);

        $team->members()->detach($user->id);

        return back()->with('success', app()->getLocale() === 'pt-BR' ? 'Membro removido do Team.' : 'Member removed from Team.');
    }
}
