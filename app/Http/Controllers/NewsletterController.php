<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreNewsletterRequest;
use App\Http\Requests\UpdateNewsletterRequest;
use App\Models\Activity;
use App\Models\AuditLog;
use App\Models\Newsletter;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class NewsletterController extends Controller
{
    /**
     * List all newsletter issues.
     */
    public function index(Request $request): View
    {
        abort_unless($request->user()->isAdmin(), 403);

        $newsletters = Newsletter::query()
            ->withCount('featuredActivities')
            ->with(['creator', 'featuredActivities.attachments'])
            ->latest('month')
            ->paginate(12);

        $currentMonth = now()->startOfMonth();

        return view('admin.newsletter.index', [
            'newsletters' => $newsletters,
            'otherCounts' => $newsletters->getCollection()
                ->mapWithKeys(fn (Newsletter $newsletter): array => [$newsletter->id => $newsletter->otherActivitiesQuery()->count()]),
            'currentMonthIssue' => Newsletter::whereDate('month', $currentMonth->toDateString())->first(),
            'currentMonthPublished' => Activity::query()->publishedInMonth($currentMonth)->count(),
        ]);
    }

    /**
     * Show the form for creating a newsletter issue.
     */
    public function create(Request $request): View
    {
        abort_unless($request->user()->isAdmin(), 403);

        $month = $this->resolveMonth($request->string('month')->value());

        return view('admin.newsletter.create', [
            'newsletter' => new Newsletter([
                'title' => 'JU SDG Newsletter — '.$month->format('F Y'),
                'month' => $month,
            ]),
            'candidates' => $this->candidateActivities($month),
            'selectedIds' => array_values((array) $request->input('featured', [])),
        ]);
    }

    /**
     * Store a newly created newsletter issue.
     */
    public function store(StoreNewsletterRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $newsletter = DB::transaction(function () use ($validated, $request): Newsletter {
            $newsletter = Newsletter::create([
                'title' => $validated['title'],
                'month' => $validated['month'],
                'intro' => $validated['intro'] ?? null,
                'created_by' => $request->user()->id,
            ]);
            $newsletter->syncFeatured($validated['featured']);

            return $newsletter;
        });

        AuditLog::record(
            action: 'newsletter_created',
            description: "Created newsletter \"{$newsletter->title}\".",
            subject: $newsletter,
            properties: ['month' => $newsletter->month->format('Y-m'), 'featured' => $validated['featured']],
        );

        return redirect()
            ->route('newsletters.index')
            ->with('success', 'Newsletter created successfully.');
    }

    /**
     * Show the form for editing a newsletter issue.
     */
    public function edit(Request $request, Newsletter $newsletter): View
    {
        abort_unless($request->user()->isAdmin(), 403);

        $month = $request->filled('month')
            ? $this->resolveMonth($request->string('month')->value())
            : $newsletter->month;
        $newsletter->month = $month;

        return view('admin.newsletter.edit', [
            'newsletter' => $newsletter,
            'candidates' => $this->candidateActivities($month),
            'selectedIds' => array_values((array) $request->input(
                'featured',
                $newsletter->featuredActivities()->pluck('activities.id')->all()
            )),
        ]);
    }

    /**
     * Update a newsletter issue.
     */
    public function update(UpdateNewsletterRequest $request, Newsletter $newsletter): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($newsletter, $validated): void {
            $newsletter->update([
                'title' => $validated['title'],
                'month' => $validated['month'],
                'intro' => $validated['intro'] ?? null,
            ]);
            $newsletter->syncFeatured($validated['featured']);
        });

        AuditLog::record(
            action: 'newsletter_updated',
            description: "Updated newsletter \"{$newsletter->title}\".",
            subject: $newsletter,
            properties: ['month' => $newsletter->month->format('Y-m'), 'featured' => $validated['featured']],
        );

        return redirect()
            ->route('newsletters.index')
            ->with('success', 'Newsletter updated successfully.');
    }

    /**
     * Delete a newsletter issue.
     */
    public function destroy(Request $request, Newsletter $newsletter): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        AuditLog::record(
            action: 'newsletter_deleted',
            description: "Deleted newsletter \"{$newsletter->title}\".",
            subject: $newsletter,
            properties: ['month' => $newsletter->month->format('Y-m')],
        );

        $newsletter->delete();

        return redirect()
            ->route('newsletters.index')
            ->with('success', 'Newsletter deleted successfully.');
    }

    /**
     * Render the newsletter as a PDF, inline or as a download.
     */
    public function pdf(Request $request, Newsletter $newsletter): Response
    {
        abort_unless($request->user()->isAdmin(), 403);

        $featured = $newsletter->featuredActivities()
            ->where('status', Activity::STATUS_PUBLISH)
            ->with(['attachments', 'tags', 'user'])
            ->get();

        $pdf = Pdf::loadView('admin.newsletter.pdf', [
            'newsletter' => $newsletter,
            'featured' => $featured,
            'coverImages' => $featured->mapWithKeys(fn (Activity $activity): array => [
                $activity->id => $this->imageDataUri($activity),
            ]),
            'others' => $newsletter->otherActivities(),
        ])->setPaper('a4');

        return $request->boolean('download')
            ? $pdf->download($newsletter->pdfFileName())
            : $pdf->stream($newsletter->pdfFileName());
    }

    /**
     * Published activities to choose from: the selected month first, then the rest by recency.
     *
     * @return Collection<int, Activity>
     */
    protected function candidateActivities(Carbon $month): Collection
    {
        return Activity::query()
            ->where('status', Activity::STATUS_PUBLISH)
            ->select('activities.*')
            ->selectRaw(
                'CASE WHEN '.Activity::PUBLISHED_AT_SQL.' BETWEEN ? AND ? THEN 1 ELSE 0 END AS in_month',
                [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()]
            )
            ->with(['tags', 'attachments'])
            ->orderByDesc('in_month')
            ->orderByRaw(Activity::PUBLISHED_AT_SQL.' DESC')
            ->get();
    }

    /**
     * Parse a "YYYY-MM" value, falling back to the current month.
     */
    protected function resolveMonth(?string $value): Carbon
    {
        if ($value && preg_match('/^\d{4}-\d{2}/', $value)) {
            return Carbon::createFromFormat('Y-m-d', substr($value, 0, 7).'-01')->startOfDay();
        }

        return now()->startOfMonth();
    }

    /**
     * Embed the activity cover as a data URI so DomPDF never needs filesystem or remote access.
     */
    protected function imageDataUri(Activity $activity): ?string
    {
        $cover = $activity->coverImage();

        if (! $cover || ! Storage::disk('public')->exists($cover->file_path)) {
            return null;
        }

        $mime = $cover->mime_type ?: Storage::disk('public')->mimeType($cover->file_path);

        if (! in_array($mime, ['image/png', 'image/jpeg', 'image/gif'], true)) {
            return null;
        }

        return 'data:'.$mime.';base64,'.base64_encode(Storage::disk('public')->get($cover->file_path));
    }
}
