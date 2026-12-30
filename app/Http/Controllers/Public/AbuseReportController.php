<?php

namespace App\Http\Controllers\Public;

use App\Enums\AbuseCategory;
use App\Enums\AbuseStatus;
use App\Http\Controllers\Controller;
use App\Models\AbuseReport;
use App\Models\DriveItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AbuseReportController extends Controller
{
    public function create(Request $request): Response
    {
        return Inertia::render('Public/Report', [
            'prefillToken' => $request->query('token'),
            'prefillItemUuid' => $request->query('item'),
            'categories' => array_map(fn (AbuseCategory $c) => $c->value, AbuseCategory::cases()),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'reporter_name' => ['required', 'string', 'max:150'],
            'reporter_email' => ['required', 'email', 'max:180'],
            'category' => ['required', Rule::enum(AbuseCategory::class)],
            'description' => ['required', 'string', 'min:10', 'max:4000'],
            'evidence_url' => ['nullable', 'url', 'max:500'],
            'share_token' => ['nullable', 'string', 'max:64'],
            'item_uuid' => ['nullable', 'string', 'max:64'],
        ]);

        $itemId = null;

        if (! empty($validated['item_uuid'])) {
            $itemId = DriveItem::withTrashed()->where('uuid', $validated['item_uuid'])->value('id');
        }

        AbuseReport::create([
            'drive_item_id' => $itemId,
            'share_token' => $validated['share_token'] ?? null,
            'reporter_user_id' => $request->user()?->id,
            'reporter_name' => $validated['reporter_name'],
            'reporter_email' => $validated['reporter_email'],
            'category' => $validated['category'],
            'description' => $validated['description'],
            'evidence_url' => $validated['evidence_url'] ?? null,
            'status' => AbuseStatus::Open,
        ]);

        return back()->with(
            'success',
            app()->getLocale() === 'pt-BR'
                ? 'Denúncia registrada com sucesso. Nossa equipe de moderação analisará em breve.'
                : 'Report submitted successfully. Our moderation team will review it shortly.'
        );
    }
}
