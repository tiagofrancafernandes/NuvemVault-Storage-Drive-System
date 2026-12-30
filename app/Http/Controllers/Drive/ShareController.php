<?php

namespace App\Http\Controllers\Drive;

use App\Enums\SharePermission;
use App\Enums\ShareType;
use App\Http\Controllers\Controller;
use App\Models\DriveItem;
use App\Models\DriveShare;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ShareController extends Controller
{
    public function index(DriveItem $item): JsonResponse
    {
        $this->authorize('share', $item);

        $shares = $item->shares()
            ->with(['granteeUser:id,name,email', 'team:id,name'])
            ->latest()
            ->get()
            ->map(fn (DriveShare $s) => [
                'id' => $s->id,
                'share_type' => $s->share_type->value,
                'permission' => $s->permission->value,
                'token' => $s->token,
                'public_url' => $s->token ? route('share.show', ['token' => $s->token]) : null,
                'expires_at' => $s->expires_at?->toIso8601String(),
                'grantee_email' => $s->granteeUser?->email ?? $s->grantee_email,
                'grantee_name' => $s->granteeUser?->name,
                'team_id' => $s->team_id,
                'team_name' => $s->team?->name,
            ]);

        return response()->json(['shares' => $shares]);
    }

    public function store(Request $request, DriveItem $item): JsonResponse
    {
        $this->authorize('share', $item);

        $validated = $request->validate([
            'share_type' => ['required', Rule::enum(ShareType::class)],
            'permission' => ['required', Rule::in(['viewer', 'commenter', 'editor'])],
            'email' => ['required_if:share_type,user', 'nullable', 'email', 'max:180'],
            'team_id' => ['required_if:share_type,team', 'nullable', 'integer', 'exists:teams,id'],
            'expires_at' => ['nullable', 'date', 'after:now'],
        ]);

        $type = ShareType::from($validated['share_type']);
        $permission = SharePermission::from($validated['permission']);

        if ($type === ShareType::PublicLink) {
            $share = DriveShare::updateOrCreate(
                [
                    'drive_item_id' => $item->id,
                    'share_type' => ShareType::PublicLink,
                    'revoked_at' => null,
                ],
                [
                    'permission' => $permission,
                    'token' => Str::random(40),
                    'expires_at' => $validated['expires_at'] ?? null,
                    'created_by_id' => $request->user()->id,
                ]
            );
        } elseif ($type === ShareType::Team) {
            $team = Team::findOrFail($validated['team_id']);
            $this->authorize('view', $team);

            $share = DriveShare::updateOrCreate(
                [
                    'drive_item_id' => $item->id,
                    'share_type' => ShareType::Team,
                    'team_id' => $team->id,
                    'revoked_at' => null,
                ],
                [
                    'permission' => $permission,
                    'expires_at' => $validated['expires_at'] ?? null,
                    'created_by_id' => $request->user()->id,
                ]
            );
        } else {
            $email = strtolower($validated['email']);
            $grantee = User::whereRaw('LOWER(email) = ?', [$email])->first();

            $share = DriveShare::updateOrCreate(
                [
                    'drive_item_id' => $item->id,
                    'share_type' => ShareType::User,
                    'grantee_email' => $email,
                    'revoked_at' => null,
                ],
                [
                    'grantee_user_id' => $grantee?->id,
                    'permission' => $permission,
                    'expires_at' => $validated['expires_at'] ?? null,
                    'created_by_id' => $request->user()->id,
                ]
            );
        }

        return response()->json([
            'share' => [
                'id' => $share->id,
                'share_type' => $share->share_type->value,
                'permission' => $share->permission->value,
                'token' => $share->token,
                'public_url' => $share->token ? route('share.show', ['token' => $share->token]) : null,
                'expires_at' => $share->expires_at?->toIso8601String(),
                'grantee_email' => $share->grantee_email,
                'team_id' => $share->team_id,
            ],
        ], 201);
    }

    public function update(Request $request, DriveItem $item, DriveShare $share): JsonResponse
    {
        $this->authorize('share', $item);
        abort_unless($share->drive_item_id === $item->id, 404);

        $validated = $request->validate([
            'permission' => ['required', Rule::in(['viewer', 'commenter', 'editor'])],
            'expires_at' => ['nullable', 'date'],
        ]);

        $share->update($validated);

        return response()->json(['share' => $share]);
    }

    public function destroy(DriveItem $item, DriveShare $share): RedirectResponse|JsonResponse
    {
        $this->authorize('share', $item);
        abort_unless($share->drive_item_id === $item->id, 404);

        $share->update(['revoked_at' => now()]);

        if (request()->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('success', app()->getLocale() === 'pt-BR' ? 'Compartilhamento revogado.' : 'Share revoked.');
    }
}
