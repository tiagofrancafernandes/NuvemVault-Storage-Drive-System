<?php

namespace App\Http\Controllers\Superadmin;

use App\Enums\AbuseStatus;
use App\Enums\DriveItemType;
use App\Http\Controllers\Controller;
use App\Models\AbuseReport;
use App\Models\DriveItem;
use App\Models\Subscription;
use App\Models\User;
use App\Models\VirusScan;
use App\Services\ClamAvScannerService;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(ClamAvScannerService $scanner): Response
    {
        $totalUsers = User::count();
        $suspendedUsers = User::where('status', 'suspended')->count();
        $activeSubscriptions = Subscription::where('status', 'active')->count();
        $totalFiles = DriveItem::withTrashed()->where('type', DriveItemType::File)->count();
        $totalUsedBytes = (int) DriveItem::withTrashed()->where('type', DriveItemType::File)->sum('size_bytes');
        $openReports = AbuseReport::whereIn('status', [AbuseStatus::Open, AbuseStatus::Reviewing])->count();
        $infectedCount = DriveItem::withTrashed()->where('is_quarantined', true)->count();

        $recentScans = VirusScan::with(['driveItem:id,uuid,name,type', 'requestedBy:id,name'])
            ->latest()
            ->limit(8)
            ->get();

        $recentReports = AbuseReport::with(['driveItem:id,uuid,name'])
            ->latest()
            ->limit(6)
            ->get();

        return Inertia::render('Admin/Dashboard', [
            'metrics' => [
                'total_users' => $totalUsers,
                'suspended_users' => $suspendedUsers,
                'active_subscriptions' => $activeSubscriptions,
                'total_files' => $totalFiles,
                'total_used_bytes' => $totalUsedBytes,
                'open_reports' => $openReports,
                'infected_count' => $infectedCount,
                'clamav_available' => $scanner->isAvailable(),
            ],
            'recentScans' => $recentScans,
            'recentReports' => $recentReports,
        ]);
    }
}
