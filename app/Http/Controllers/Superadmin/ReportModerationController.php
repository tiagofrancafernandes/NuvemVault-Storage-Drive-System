<?php

namespace App\Http\Controllers\Superadmin;

use App\Enums\AbuseStatus;
use App\Http\Controllers\Controller;
use App\Models\AbuseReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ReportModerationController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->query('status', 'all');
        $category = $request->query('category', 'all');

        $query = AbuseReport::with(['driveItem.owner:id,name,email', 'resolvedBy:id,name']);

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($category !== 'all') {
            $query->where('category', $category);
        }

        return Inertia::render('Admin/Reports', [
            'reports' => $query->latest()->paginate(20),
            'filters' => [
                'status' => $status,
                'category' => $category,
            ],
        ]);
    }

    public function update(Request $request, AbuseReport $report): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(AbuseStatus::class)],
            'resolution_notes' => ['nullable', 'string', 'max:2000'],
            'quarantine_item' => ['boolean'],
        ]);

        $status = AbuseStatus::from($validated['status']);

        $report->update([
            'status' => $status,
            'resolution_notes' => $validated['resolution_notes'] ?? null,
            'resolved_by_id' => $request->user()->id,
            'resolved_at' => in_array($status, [AbuseStatus::Resolved, AbuseStatus::Dismissed], true) ? now() : null,
        ]);

        if (! empty($validated['quarantine_item']) && $report->driveItem) {
            $report->driveItem->update(['is_quarantined' => true]);
        }

        return back()->with('success', 'Denúncia atualizada.');
    }
}
