<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\ActivityAttachment;
use App\Models\AuditLog;
use App\Models\Newsletter;
use App\Models\Tag;
use App\Models\User;
use App\Support\SdgGoals;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Number of months shown in the submissions trend chart.
     */
    protected const TREND_MONTHS = 12;

    /**
     * Display the analytics and overview dashboard.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $canModerate = $user->canModerate();

        $visibleActivities = fn (): Builder => Activity::query()
            ->when(! $canModerate, fn (Builder $query) => $query->where(function (Builder $scoped) use ($user): void {
                $scoped->where('status', Activity::STATUS_PUBLISH)->orWhere('user_id', $user->id);
            }));

        // One lightweight pass over the visible activities feeds every counter and chart.
        $rows = $visibleActivities()->get(['id', 'status', 'sdg_goals', 'created_at', 'reviewed_at']);

        $statusCounts = $rows->countBy('status');
        $totalActivities = $rows->count();
        $publishedActivities = $statusCounts->get(Activity::STATUS_PUBLISH, 0);
        $pendingActivities = $statusCounts->get(Activity::STATUS_PENDING, 0) + $statusCounts->get(Activity::STATUS_UNDER_REVIEW, 0);
        $actionNeededActivities = $statusCounts->get(Activity::STATUS_NEED_CONNECTION, 0) + $statusCounts->get(Activity::STATUS_REJECT, 0);

        [$sdgBreakdown, $chartLabels, $chartData, $chartColors] = $this->sdgBreakdown($rows);

        $recentUniversityActivities = $visibleActivities()
            ->with(['user', 'attachments'])
            ->latest()
            ->take(6)
            ->get();

        $moderationQueue = $canModerate
            ? Activity::query()
                ->with('user')
                ->whereIn('status', [Activity::STATUS_PENDING, Activity::STATUS_UNDER_REVIEW])
                ->oldest()
                ->take(5)
                ->get()
            : collect();

        $myActivities = $canModerate ? collect() : Activity::query()
            ->where('user_id', $user->id)
            ->latest()
            ->take(5)
            ->get();

        return view('admin.dashboard', [
            'canModerate' => $canModerate,
            'isAdmin' => $user->isAdmin(),
            'totalActivities' => $totalActivities,
            'publishedActivities' => $publishedActivities,
            'pendingActivities' => $pendingActivities,
            'actionNeededActivities' => $actionNeededActivities,
            'publishedThisMonth' => $rows->filter(fn (Activity $activity): bool => $activity->isPublished()
                && ($activity->reviewed_at ?? $activity->created_at)->isSameMonth(now()))->count(),
            'totalAttachments' => ActivityAttachment::query()->whereIn('activity_id', $rows->pluck('id'))->count(),
            'userStats' => $user->isAdmin() ? [
                'total' => User::count(),
                'active' => User::where('status', User::STATUS_ACTIVE)->count(),
                'pending' => User::where('status', User::STATUS_PENDING)->count(),
            ] : null,
            'latestNewsletter' => $user->isAdmin() ? Newsletter::latest('month')->first() : null,
            'sdgBreakdown' => $sdgBreakdown,
            'sdgCovered' => collect($sdgBreakdown)->where('total_activities', '>', 0)->count(),
            'chartLabels' => $chartLabels,
            'chartData' => $chartData,
            'chartColors' => $chartColors,
            'trend' => $this->monthlyTrend($rows),
            'topTags' => Tag::query()
                ->withCount(['activities' => fn (Builder $query) => $query->where('status', Activity::STATUS_PUBLISH)])
                ->get()
                ->where('activities_count', '>', 0)
                ->sortByDesc('activities_count')
                ->take(8),
            'recentUniversityActivities' => $recentUniversityActivities,
            'moderationQueue' => $moderationQueue,
            'myActivities' => $myActivities,
            'recentActivities' => $canModerate ? AuditLog::with('user')->latest('id')->take(6)->get() : collect(),
            'statuses' => Activity::STATUSES,
        ]);
    }

    /**
     * Count activities per SDG goal.
     *
     * @param  Collection<int, Activity>  $rows
     * @return array{0: array<int, array<string, mixed>>, 1: list<string>, 2: list<int>, 3: list<string>}
     */
    protected function sdgBreakdown($rows): array
    {
        $totals = array_fill_keys(array_keys(SdgGoals::all()), 0);
        $published = $totals;

        foreach ($rows as $activity) {
            foreach (array_unique((array) $activity->sdg_goals) as $goalId) {
                if (isset($totals[$goalId])) {
                    $totals[$goalId]++;
                    $published[$goalId] += $activity->isPublished() ? 1 : 0;
                }
            }
        }

        $breakdown = [];
        $labels = [];
        $data = [];
        $colors = [];

        foreach (SdgGoals::all() as $id => $goal) {
            $breakdown[$id] = array_merge($goal, [
                'total_activities' => $totals[$id],
                'published_activities' => $published[$id],
            ]);
            $labels[] = "SDG {$id}";
            $data[] = $totals[$id];
            $colors[] = $goal['color'];
        }

        return [$breakdown, $labels, $data, $colors];
    }

    /**
     * Submitted vs published counts for each of the last TREND_MONTHS months.
     *
     * @param  Collection<int, Activity>  $rows
     * @return array{labels: list<string>, submitted: list<int>, published: list<int>}
     */
    protected function monthlyTrend($rows): array
    {
        $months = collect(range(self::TREND_MONTHS - 1, 0))
            ->map(fn (int $offset): Carbon => now()->startOfMonth()->subMonths($offset));

        $submitted = $rows->countBy(fn (Activity $activity): string => $activity->created_at->format('Y-m'));
        $published = $rows
            ->filter(fn (Activity $activity): bool => $activity->isPublished())
            ->countBy(fn (Activity $activity): string => ($activity->reviewed_at ?? $activity->created_at)->format('Y-m'));

        return [
            'labels' => $months->map(fn (Carbon $month): string => $month->format('M y'))->all(),
            'submitted' => $months->map(fn (Carbon $month): int => $submitted->get($month->format('Y-m'), 0))->all(),
            'published' => $months->map(fn (Carbon $month): int => $published->get($month->format('Y-m'), 0))->all(),
        ];
    }
}
