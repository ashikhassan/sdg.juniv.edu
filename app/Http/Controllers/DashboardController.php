<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\ActivityAttachment;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\SdgGoals;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the analytics and overview dashboard.
     */
    public function index(): View
    {
        // 1. Metric Counts
        $totalActivities = Activity::count();
        $publishedActivities = Activity::where('status', Activity::STATUS_PUBLISH)->count();
        $pendingActivities = Activity::whereIn('status', [Activity::STATUS_PENDING, Activity::STATUS_UNDER_REVIEW])->count();
        $actionNeededActivities = Activity::whereIn('status', [Activity::STATUS_NEED_CONNECTION, Activity::STATUS_REJECT])->count();

        $totalUsers = User::count();
        $activeUsers = User::where('status', User::STATUS_ACTIVE)->count();
        $pendingUsers = User::where('status', User::STATUS_PENDING)->count();
        $totalAttachments = ActivityAttachment::count();

        // 2. SDG Breakdown Analysis
        $sdgBreakdown = [];
        $chartLabels = [];
        $chartData = [];
        $chartColors = [];

        foreach (SdgGoals::all() as $id => $goal) {
            $count = Activity::whereJsonContains('sdg_goals', $id)->count();
            $publishedCount = Activity::where('status', Activity::STATUS_PUBLISH)
                ->whereJsonContains('sdg_goals', $id)
                ->count();

            $sdgBreakdown[$id] = array_merge($goal, [
                'total_events' => $count,
                'total_activities' => $count,
                'published_events' => $publishedCount,
                'published_activities' => $publishedCount,
            ]);

            $chartLabels[] = "SDG {$id}";
            $chartData[] = $count;
            $chartColors[] = $goal['color'];
        }

        // 3. Recent Activities
        $recentActivitiesList = Activity::with(['user', 'reviewer', 'attachments'])
            ->latest('id')
            ->take(6)
            ->get();

        // 4. Recent Audit Logs
        $recentAuditTrail = AuditLog::with('user')
            ->latest('id')
            ->take(6)
            ->get();

        return view('admin.dashboard', [
            'totalActivities' => $totalActivities,
            'totalEvents' => $totalActivities, // backward compatibility
            'publishedActivities' => $publishedActivities,
            'publishedEvents' => $publishedActivities,
            'pendingActivities' => $pendingActivities,
            'pendingEvents' => $pendingActivities,
            'actionNeededActivities' => $actionNeededActivities,
            'actionNeededEvents' => $actionNeededActivities,
            'totalUsers' => $totalUsers,
            'activeUsers' => $activeUsers,
            'pendingUsers' => $pendingUsers,
            'totalAttachments' => $totalAttachments,
            'sdgBreakdown' => $sdgBreakdown,
            'chartLabels' => $chartLabels,
            'chartData' => $chartData,
            'chartColors' => $chartColors,
            'recentEvents' => $recentActivitiesList,
            'recentUniversityActivities' => $recentActivitiesList,
            'recentActivities' => $recentAuditTrail, // AuditLog records
            'activityTypes' => Activity::ACTIVITY_TYPES,
            'eventTypes' => Activity::ACTIVITY_TYPES,
            'statuses' => Activity::STATUSES,
        ]);
    }
}
