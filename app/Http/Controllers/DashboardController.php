<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Event;
use App\Models\EventAttachment;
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
        $totalEvents = Event::count();
        $publishedEvents = Event::where('status', Event::STATUS_PUBLISH)->count();
        $pendingEvents = Event::whereIn('status', [Event::STATUS_PENDING, Event::STATUS_UNDER_REVIEW])->count();
        $actionNeededEvents = Event::whereIn('status', [Event::STATUS_NEED_CONNECTION, Event::STATUS_REJECT])->count();

        $totalUsers = User::count();
        $activeUsers = User::where('status', User::STATUS_ACTIVE)->count();
        $pendingUsers = User::where('status', User::STATUS_PENDING)->count();
        $totalAttachments = EventAttachment::count();

        // 2. SDG Breakdown Analysis
        $sdgBreakdown = [];
        $chartLabels = [];
        $chartData = [];
        $chartColors = [];

        foreach (SdgGoals::all() as $id => $goal) {
            $count = Event::whereJsonContains('sdg_goals', $id)->count();
            $publishedCount = Event::where('status', Event::STATUS_PUBLISH)
                ->whereJsonContains('sdg_goals', $id)
                ->count();

            $sdgBreakdown[$id] = array_merge($goal, [
                'total_events' => $count,
                'published_events' => $publishedCount,
            ]);

            $chartLabels[] = "SDG {$id}";
            $chartData[] = $count;
            $chartColors[] = $goal['color'];
        }

        // 3. Recent Events
        $recentEvents = Event::with(['user', 'reviewer', 'attachments'])
            ->latest('id')
            ->take(6)
            ->get();

        // 4. Recent Audit Logs
        $recentActivities = AuditLog::with('user')
            ->latest('id')
            ->take(6)
            ->get();

        return view('admin.dashboard', [
            'totalEvents' => $totalEvents,
            'publishedEvents' => $publishedEvents,
            'pendingEvents' => $pendingEvents,
            'actionNeededEvents' => $actionNeededEvents,
            'totalUsers' => $totalUsers,
            'activeUsers' => $activeUsers,
            'pendingUsers' => $pendingUsers,
            'totalAttachments' => $totalAttachments,
            'sdgBreakdown' => $sdgBreakdown,
            'chartLabels' => $chartLabels,
            'chartData' => $chartData,
            'chartColors' => $chartColors,
            'recentEvents' => $recentEvents,
            'recentActivities' => $recentActivities,
            'eventTypes' => Event::EVENT_TYPES,
            'statuses' => Event::STATUSES,
        ]);
    }
}
