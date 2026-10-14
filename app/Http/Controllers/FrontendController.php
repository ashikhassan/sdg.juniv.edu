<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\ActivityAttachment;
use App\Models\Tag;
use App\Support\SdgGoals;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class FrontendController extends Controller
{
    /**
     * Activity types grouped into the public sections shown on goal pages.
     *
     * @var array<string, list<string>>
     */
    protected const SECTIONS = [
        'programs' => ['community engagement', 'training programs', 'workshops'],
        'research' => ['research activities'],
        'events' => ['symposiums', 'seminars', 'conferences', 'fairs'],
    ];

    /**
     * Sort options for the activity explorer.
     *
     * @var array<string, string>
     */
    protected const SORTS = [
        'newest' => 'Newest first',
        'oldest' => 'Oldest first',
        'title' => 'Title A–Z',
    ];

    /**
     * Public homepage.
     */
    public function index(): View
    {
        $rows = $this->publishedRows();

        return view('frontend.index', [
            'allSdgs' => SdgGoals::all(),
            'pillars' => SdgGoals::PILLARS,
            'sdgCounts' => $this->countBySdg($rows),
            'stats' => [
                'published' => $rows->count(),
                'goals' => collect($this->countBySdg($rows))->filter()->count(),
                'research' => $this->countByType($rows)['research activities'] ?? 0,
                'community' => $this->countByType($rows)['community engagement'] ?? 0,
                'evidence' => ActivityAttachment::whereIn('activity_id', $rows->pluck('id'))->count(),
                'contributors' => $rows->pluck('user_id')->filter()->unique()->count(),
            ],
            'featured' => Activity::query()->published()->with(['attachments', 'tags'])->latest()->take(6)->get(),
            'research' => Activity::query()->published()
                ->whereJsonContains('activity_types', 'research activities')
                ->with(['attachments', 'tags'])
                ->latest()
                ->take(3)
                ->get(),
            'popularTags' => $this->popularTags(10),
            'activityTypes' => Activity::ACTIVITY_TYPES,
        ]);
    }

    /**
     * Public page for one SDG goal.
     */
    public function goal(int $id): View
    {
        $goal = SdgGoals::find($id) ?? abort(404, 'SDG Goal not found.');

        $goalActivities = Activity::query()
            ->published()
            ->whereJsonContains('sdg_goals', $id)
            ->with(['attachments', 'tags'])
            ->latest()
            ->get();

        $inSection = fn (string $section) => $goalActivities->filter(
            fn (Activity $activity): bool => array_intersect((array) $activity->activity_types, self::SECTIONS[$section]) !== []
        );

        // Goals that most often appear on the same activities as this one.
        $pairedGoals = $goalActivities
            ->flatMap(fn (Activity $activity) => (array) $activity->sdg_goals)
            ->reject(fn ($goalId): bool => (int) $goalId === $id)
            ->countBy()
            ->sortDesc()
            ->take(5);

        $allSdgs = SdgGoals::all();

        return view('frontend.goal', [
            'goal' => $goal,
            'allSdgs' => $allSdgs,
            'goalActivities' => $goalActivities,
            'programs' => $inSection('programs'),
            'papers' => $inSection('research'),
            'events' => $inSection('events'),
            'pairedGoals' => $pairedGoals,
            'evidenceCount' => $goalActivities->sum(fn (Activity $activity): int => $activity->attachments->count()),
            'previousGoal' => $allSdgs[$id - 1] ?? null,
            'nextGoal' => $allSdgs[$id + 1] ?? null,
            'activityTypes' => Activity::ACTIVITY_TYPES,
        ]);
    }

    /**
     * Activity explorer with SDG, tag, type and keyword filters.
     */
    public function activities(Request $request): View
    {
        $allSdgs = SdgGoals::all();
        $activityTypes = Activity::ACTIVITY_TYPES;

        $selectedSdg = isset($allSdgs[$request->integer('sdg')]) ? $request->integer('sdg') : null;
        $selectedType = array_key_exists($request->string('type')->value(), $activityTypes) ? $request->string('type')->value() : null;
        $selectedTag = $request->string('tag')->trim()->limit(50, '')->value() ?: null;
        $search = $request->string('search')->trim()->limit(100, '')->value() ?: null;
        $sort = array_key_exists($request->string('sort')->value(), self::SORTS) ? $request->string('sort')->value() : 'newest';

        $activities = Activity::query()
            ->published()
            ->with(['attachments', 'tags'])
            ->when($selectedSdg, fn (Builder $q) => $q->whereJsonContains('sdg_goals', $selectedSdg))
            ->when($selectedType, fn (Builder $q) => $q->whereJsonContains('activity_types', $selectedType))
            ->when($selectedTag, fn (Builder $q) => $q->whereHas('tags', fn (Builder $tq) => $tq->where('name', $selectedTag)->orWhere('slug', $selectedTag)))
            ->when($search, fn (Builder $q) => $q->where(function (Builder $inner) use ($search): void {
                $inner->where('title', 'like', "%{$search}%")
                    ->orWhere('intro', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('tags', fn (Builder $tq) => $tq->where('name', 'like', "%{$search}%"));
            }))
            ->when($sort === 'newest', fn (Builder $q) => $q->orderByRaw(Activity::PUBLISHED_AT_SQL.' DESC'))
            ->when($sort === 'oldest', fn (Builder $q) => $q->orderByRaw(Activity::PUBLISHED_AT_SQL.' ASC'))
            ->when($sort === 'title', fn (Builder $q) => $q->orderBy('title'))
            ->paginate(12)
            ->withQueryString();

        $rows = $this->publishedRows();

        return view('frontend.activities', [
            'activities' => $activities,
            'allSdgs' => $allSdgs,
            'allTags' => $this->popularTags(),
            'activityTypes' => $activityTypes,
            'sorts' => self::SORTS,
            'selectedSdg' => $selectedSdg,
            'selectedTag' => $selectedTag,
            'selectedType' => $selectedType,
            'search' => $search,
            'sort' => $sort,
            'hasFilters' => (bool) ($selectedSdg || $selectedTag || $selectedType || $search),
            'sdgCounts' => $this->countBySdg($rows),
            'typeCounts' => $this->countByType($rows),
            'totalCount' => $rows->count(),
        ]);
    }

    /**
     * Public page for a single published activity.
     */
    public function activityShow(Activity $activity): View
    {
        abort_unless($activity->isPublished(), 404, 'Activity is not publicly published.');

        $activity->load(['attachments', 'tags', 'user']);

        return view('frontend.activity-show', [
            'activity' => $activity,
            'cover' => $activity->coverImage(),
            'relatedActivities' => $this->relatedTo($activity),
            'activityTypes' => Activity::ACTIVITY_TYPES,
        ]);
    }

    /**
     * Lightweight columns of every published activity, used for counters.
     *
     * @return Collection<int, Activity>
     */
    protected function publishedRows(): Collection
    {
        return Activity::query()->published()->get(['id', 'user_id', 'sdg_goals', 'activity_types']);
    }

    /**
     * Published activity count per SDG id (1–17).
     *
     * @param  Collection<int, Activity>  $rows
     * @return array<int, int>
     */
    protected function countBySdg(Collection $rows): array
    {
        $counts = array_fill_keys(array_keys(SdgGoals::all()), 0);

        foreach ($rows as $row) {
            foreach (array_unique((array) $row->sdg_goals) as $goalId) {
                if (isset($counts[$goalId])) {
                    $counts[$goalId]++;
                }
            }
        }

        return $counts;
    }

    /**
     * Published activity count per activity type key.
     *
     * @param  Collection<int, Activity>  $rows
     * @return array<string, int>
     */
    protected function countByType(Collection $rows): array
    {
        return $rows->flatMap(fn (Activity $row) => array_unique((array) $row->activity_types))->countBy()->all();
    }

    /**
     * Tags used on published activities, most used first.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, Tag>
     */
    protected function popularTags(?int $limit = null): \Illuminate\Database\Eloquent\Collection
    {
        return Tag::query()
            ->withCount(['activities' => fn (Builder $q) => $q->published()])
            ->get()
            ->where('activities_count', '>', 0)
            ->sortByDesc('activities_count')
            ->when($limit, fn ($tags) => $tags->take($limit))
            ->values();
    }

    /**
     * Up to three published activities sharing the most goals and tags with the given one.
     *
     * @return Collection<int, Activity>
     */
    protected function relatedTo(Activity $activity): Collection
    {
        $goals = array_map('intval', (array) $activity->sdg_goals);
        $tagIds = $activity->tags->pluck('id')->all();

        $candidates = Activity::query()
            ->published()
            ->whereKeyNot($activity->getKey())
            ->where(function (Builder $q) use ($goals, $tagIds): void {
                foreach ($goals as $goalId) {
                    $q->orWhereJsonContains('sdg_goals', $goalId);
                }
                if ($tagIds) {
                    $q->orWhereHas('tags', fn (Builder $tq) => $tq->whereKey($tagIds));
                }
            })
            ->with(['attachments', 'tags'])
            ->latest()
            ->take(30)
            ->get();

        $related = $candidates
            ->sortByDesc(fn (Activity $candidate): int => count(array_intersect($goals, array_map('intval', (array) $candidate->sdg_goals))) * 2
                + $candidate->tags->pluck('id')->intersect($tagIds)->count())
            ->take(3)
            ->values();

        if ($related->count() < 3) {
            $related = $related->concat(
                Activity::query()->published()
                    ->whereKeyNot([$activity->getKey(), ...$related->modelKeys()])
                    ->with(['attachments', 'tags'])
                    ->latest()
                    ->take(3 - $related->count())
                    ->get()
            );
        }

        return $related;
    }
}
