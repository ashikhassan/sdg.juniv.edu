<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreActivityRequest;
use App\Http\Requests\UpdateActivityRequest;
use App\Models\Activity;
use App\Models\ActivityAttachment;
use App\Models\AuditLog;
use App\Models\Tag;
use App\Services\AiService;
use App\Services\DocumentContentExtractor;
use App\Support\SdgGoals;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ActivityController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $search = $request->string('search')->trim()->value();
        $selectedType = $request->string('type')->trim()->value();
        $selectedStatus = $request->string('status')->trim()->value();
        $selectedSdg = $request->integer('sdg');
        $onlyMine = $request->boolean('mine');

        // Regular users only see published activities and their own submissions.
        $visible = fn () => Activity::query()
            ->when(! $user->canModerate(), fn ($query) => $query->where(function ($q) use ($user): void {
                $q->where('status', Activity::STATUS_PUBLISH)->orWhere('user_id', $user->id);
            }))
            ->when($onlyMine, fn ($query) => $query->where('user_id', $user->id));

        $query = $visible()
            ->with(['user', 'reviewer', 'attachments', 'tags', 'moderationHistories.user'])
            ->latest();

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('intro', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('id', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('tags', fn ($tq) => $tq->where('name', 'like', "%{$search}%"));
            });
        }

        if ($selectedType !== '' && array_key_exists($selectedType, Activity::ACTIVITY_TYPES)) {
            $query->whereJsonContains('activity_types', $selectedType);
        }

        if ($selectedStatus !== '' && array_key_exists($selectedStatus, Activity::STATUSES)) {
            $query->where('status', $selectedStatus);
        }

        if ($selectedSdg > 0 && SdgGoals::find($selectedSdg)) {
            $query->whereJsonContains('sdg_goals', $selectedSdg);
        }

        $activities = $query->paginate(12)->withQueryString();

        $statusCounts = $visible()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return view('admin.activity.index', [
            'activities' => $activities,
            'statusCounts' => $statusCounts,
            'totalCount' => $statusCounts->sum(),
            'activityTypes' => Activity::ACTIVITY_TYPES,
            'statuses' => Activity::STATUSES,
            'allSdgs' => SdgGoals::all(),
            'search' => $search,
            'selectedType' => $selectedType,
            'selectedStatus' => $selectedStatus,
            'selectedSdg' => $selectedSdg > 0 ? $selectedSdg : null,
            'onlyMine' => $onlyMine,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        Tag::ensurePredefined();

        return view('admin.activity.create', [
            'activity' => new Activity,
            'activityTypes' => Activity::ACTIVITY_TYPES,
            'predefinedTags' => Tag::PREDEFINED_TAGS,
            'allTags' => Tag::pluck('name')->all(),
            'statuses' => Activity::STATUSES,
            'allSdgs' => SdgGoals::all(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreActivityRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $user = $request->user();

        $activity = new Activity;
        $activity->user_id = $user?->id;
        $activity->title = $validated['title'];
        $activity->intro = $validated['intro'] ?? null;
        $activity->description = $validated['description'];
        $activity->activity_types = $validated['activity_types'];
        $activity->sdg_goals = ! empty($validated['sdg_goals']) ? array_values(array_map('intval', $validated['sdg_goals'])) : null;
        $activity->evidence_url = $validated['evidence_url'] ?? null;

        // Regular users' activities start as pending. Moderators/Admins can choose status or publish.
        if ($user && $user->canModerate() && $request->filled('status')) {
            $activity->status = $request->string('status')->value();
            if ($activity->status === Activity::STATUS_PUBLISH) {
                $activity->reviewed_by = $user->id;
                $activity->reviewed_at = now();
            }
        } else {
            $activity->status = Activity::STATUS_PENDING;
        }

        if ($request->hasFile('evidence_file')) {
            $file = $request->file('evidence_file');
            $mime = (string) $file->getMimeType();
            $activity->evidence_file_type = str_contains($mime, 'pdf') ? 'pdf' : 'image';
            $activity->evidence_original_name = $file->getClientOriginalName();
            $activity->evidence_file = $file->store('activities', 'public');
        }

        $activity->save();

        // Sync tags with separate tags table
        if (! empty($validated['tags'])) {
            $activity->syncTags($validated['tags']);
        }

        // Create attachments in activity_attachments table
        if ($request->hasFile('evidence_file')) {
            $this->attachUploadedFile($activity, $request->file('evidence_file'));
        }

        if (! empty($validated['evidence_url'])) {
            $this->attachLink($activity, $validated['evidence_url']);
        }

        if ($request->hasFile('attachment_files')) {
            foreach ($request->file('attachment_files') as $attachmentFile) {
                if ($attachmentFile) {
                    $this->attachUploadedFile($activity, $attachmentFile);
                }
            }
        }

        if ($request->filled('attachment_urls')) {
            foreach ((array) $request->input('attachment_urls') as $attachmentUrl) {
                if ($attachmentUrl) {
                    $this->attachLink($activity, $attachmentUrl);
                }
            }
        }

        // Process dynamic attachments repeater
        if ($request->has('attachments') && is_array($request->input('attachments'))) {
            foreach ($request->input('attachments') as $index => $attData) {
                $type = $attData['type'] ?? ActivityAttachment::TYPE_OTHER;
                $title = ! empty($attData['title']) ? trim((string) $attData['title']) : null;
                $url = ! empty($attData['url']) ? trim((string) $attData['url']) : null;
                $file = $request->file("attachments.{$index}.file");

                if ($file instanceof UploadedFile) {
                    $this->attachUploadedFile($activity, $file, $title, $type);
                } elseif (! empty($url)) {
                    $this->attachLink($activity, $url, $title, $type === 'link' ? ActivityAttachment::TYPE_LINK : $type);
                }
            }
        }

        // Record initial status in moderation note history
        $activity->moderationHistories()->create([
            'user_id' => $user?->id,
            'status' => $activity->status,
            'comment' => $activity->status === Activity::STATUS_PUBLISH
                ? 'Initial activity approved and published directly.'
                : 'Activity submitted and awaiting review.',
            'action' => $activity->status === Activity::STATUS_PUBLISH ? 'published' : 'submitted',
        ]);

        // Record in audit log
        AuditLog::record(
            action: 'activity_created',
            description: "Created activity '{$activity->title}'",
            subject: $activity,
            properties: [
                'title' => $activity->title,
                'status' => $activity->status,
                'activity_types' => $activity->activity_types,
            ],
            user: $user,
        );

        $message = $activity->status === Activity::STATUS_PUBLISH
            ? 'Activity created and published successfully.'
            : 'Activity submitted successfully and is awaiting moderator approval.';

        return redirect()
            ->route('activities.index')
            ->with('success', $message);
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, Activity $activity): View
    {
        abort_unless($activity->isVisibleTo($request->user()), 403, 'This activity is not published yet.');

        $activity->load(['user', 'reviewer', 'attachments', 'tags', 'moderationHistories.user']);

        return view('admin.activity.show', [
            'activity' => $activity,
            'activityTypes' => Activity::ACTIVITY_TYPES,
            'statuses' => Activity::STATUSES,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Request $request, Activity $activity): View
    {
        $user = $request->user();

        abort_unless($activity->isEditableBy($user), 403, 'Unauthorized access to edit this activity.');

        Tag::ensurePredefined();
        $activity->load(['attachments', 'tags']);

        return view('admin.activity.edit', [
            'activity' => $activity,
            'activityTypes' => Activity::ACTIVITY_TYPES,
            'predefinedTags' => Tag::PREDEFINED_TAGS,
            'allTags' => Tag::pluck('name')->all(),
            'statuses' => Activity::STATUSES,
            'allSdgs' => SdgGoals::all(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateActivityRequest $request, Activity $activity): RedirectResponse
    {
        $user = $request->user();

        abort_unless($activity->isEditableBy($user), 403, 'Unauthorized access to edit this activity.');

        $validated = $request->validated();
        $originalStatus = $activity->status;

        $activity->title = $validated['title'];
        $activity->intro = $validated['intro'] ?? null;
        $activity->description = $validated['description'];
        $activity->activity_types = $validated['activity_types'];
        $activity->sdg_goals = ! empty($validated['sdg_goals']) ? array_values(array_map('intval', $validated['sdg_goals'])) : null;
        $activity->evidence_url = $validated['evidence_url'] ?? null;

        // If regular user edited an activity that was in need connection or rejected, re-submit as pending
        if (! $user->canModerate()) {
            if (in_array($activity->status, [Activity::STATUS_NEED_CONNECTION, Activity::STATUS_REJECT, Activity::STATUS_PUBLISH])) {
                $activity->status = Activity::STATUS_PENDING;
            }
        } elseif ($request->filled('status')) {
            $activity->status = $request->string('status')->value();
            if ($request->filled('moderation_comment')) {
                $activity->moderation_comment = $request->string('moderation_comment')->value();
            }
            $activity->reviewed_by = $user->id;
            $activity->reviewed_at = now();
        }

        if ($request->boolean('clear_evidence_file')) {
            if ($activity->evidence_file && Storage::disk('public')->exists($activity->evidence_file)) {
                Storage::disk('public')->delete($activity->evidence_file);
            }
            $activity->evidence_file = null;
            $activity->evidence_file_type = null;
            $activity->evidence_original_name = null;
        }

        if ($request->hasFile('evidence_file')) {
            if ($activity->evidence_file && Storage::disk('public')->exists($activity->evidence_file)) {
                Storage::disk('public')->delete($activity->evidence_file);
            }

            $file = $request->file('evidence_file');
            $mime = (string) $file->getMimeType();
            $activity->evidence_file_type = str_contains($mime, 'pdf') ? 'pdf' : 'image';
            $activity->evidence_original_name = $file->getClientOriginalName();
            $activity->evidence_file = $file->store('activities', 'public');

            $this->attachUploadedFile($activity, $file);
        }

        $activity->save();

        // Sync tags with separate tags table
        if (isset($validated['tags'])) {
            $activity->syncTags($validated['tags']);
        } else {
            $activity->tags()->detach();
        }

        // Handle deleting specific attachments if requested
        if ($request->filled('delete_attachment_ids')) {
            $attachmentsToDelete = $activity->attachments()->whereIn('id', (array) $request->input('delete_attachment_ids'))->get();
            foreach ($attachmentsToDelete as $att) {
                if ($att->file_path && Storage::disk('public')->exists($att->file_path)) {
                    Storage::disk('public')->delete($att->file_path);
                }
                $att->delete();
            }
        }

        // Add any newly uploaded multiple attachments
        if ($request->hasFile('attachment_files')) {
            foreach ($request->file('attachment_files') as $attachmentFile) {
                if ($attachmentFile) {
                    $this->attachUploadedFile($activity, $attachmentFile);
                }
            }
        }

        if ($request->filled('attachment_urls')) {
            foreach ((array) $request->input('attachment_urls') as $attachmentUrl) {
                if ($attachmentUrl) {
                    $this->attachLink($activity, $attachmentUrl);
                }
            }
        }

        // Process dynamic attachments repeater
        if ($request->has('attachments') && is_array($request->input('attachments'))) {
            foreach ($request->input('attachments') as $index => $attData) {
                $type = $attData['type'] ?? ActivityAttachment::TYPE_OTHER;
                $title = ! empty($attData['title']) ? trim((string) $attData['title']) : null;
                $url = ! empty($attData['url']) ? trim((string) $attData['url']) : null;
                $file = $request->file("attachments.{$index}.file");

                if ($file instanceof UploadedFile) {
                    $this->attachUploadedFile($activity, $file, $title, $type);
                } elseif (! empty($url)) {
                    $this->attachLink($activity, $url, $title, $type === 'link' ? ActivityAttachment::TYPE_LINK : $type);
                }
            }
        }

        $statusChanged = $originalStatus !== $activity->status;
        if ($statusChanged || $request->filled('moderation_comment')) {
            $activity->moderationHistories()->create([
                'user_id' => $user?->id,
                'status' => $activity->status,
                'comment' => $activity->moderation_comment ?? ($statusChanged ? "Status changed to {$activity->status}." : 'Activity details updated.'),
                'action' => ! $user->canModerate() ? 'resubmitted' : 'updated',
            ]);
        }

        AuditLog::record(
            action: 'activity_updated',
            description: "Updated activity '{$activity->title}'",
            subject: $activity,
            properties: [
                'title' => $activity->title,
                'status' => $activity->status,
                'status_changed' => $statusChanged,
            ],
            user: $user,
        );

        return redirect()
            ->route('activities.index')
            ->with('success', 'Activity updated successfully.');
    }

    /**
     * Moderate an activity (approve, under review, reject, step back with comment).
     */
    public function moderate(Request $request, Activity $activity): RedirectResponse
    {
        abort_unless($request->user()->canModerate(), 403, 'Only admins and moderators can review activities.');

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(array_keys(Activity::STATUSES))],
            'moderation_comment' => ['nullable', 'string', 'max:2000'],
        ]);

        $activity->status = $validated['status'];
        $activity->moderation_comment = $validated['moderation_comment'] ?? null;
        $activity->reviewed_by = $request->user()->id;
        $activity->reviewed_at = now();
        $activity->save();

        $actionName = match ($activity->status) {
            Activity::STATUS_PUBLISH => 'approved',
            Activity::STATUS_NEED_CONNECTION => 'stepped_back',
            Activity::STATUS_REJECT => 'rejected',
            default => 'reviewed',
        };

        // Record in moderation notes history
        $activity->moderationHistories()->create([
            'user_id' => $request->user()->id,
            'status' => $activity->status,
            'comment' => $activity->moderation_comment,
            'action' => $actionName,
        ]);

        // Record in audit log
        AuditLog::record(
            action: 'activity_moderated',
            description: "Moderated activity '{$activity->title}' to '{$activity->status}'",
            subject: $activity,
            properties: [
                'status' => $activity->status,
                'moderation_comment' => $activity->moderation_comment,
            ],
            user: $request->user(),
        );

        $statusLabel = Activity::STATUSES[$activity->status] ?? $activity->status;

        return redirect()
            ->back()
            ->with('success', "Activity moderation status updated to '{$statusLabel}'.");
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Activity $activity): RedirectResponse
    {
        $user = $request->user();

        abort_unless($activity->isDeletableBy($user), 403, 'Unauthorized access to delete this activity.');

        AuditLog::record(
            action: 'activity_deleted',
            description: "Deleted activity '{$activity->title}'",
            subject: $activity,
            properties: [
                'title' => $activity->title,
                'activity_id' => $activity->id,
            ],
            user: $user,
        );

        if ($activity->evidence_file && Storage::disk('public')->exists($activity->evidence_file)) {
            Storage::disk('public')->delete($activity->evidence_file);
        }

        foreach ($activity->attachments as $attachment) {
            if ($attachment->file_path && Storage::disk('public')->exists($attachment->file_path)) {
                Storage::disk('public')->delete($attachment->file_path);
            }
        }

        $activity->delete();

        return redirect()
            ->route('activities.index')
            ->with('success', 'Activity deleted successfully.');
    }

    /**
     * Attach an uploaded file to the activity.
     */
    protected function attachUploadedFile(Activity $activity, UploadedFile $file, ?string $title = null, ?string $customType = null): ActivityAttachment
    {
        $mime = (string) $file->getMimeType();
        $extension = strtolower((string) $file->getClientOriginalExtension());

        $type = $customType;
        if (empty($type)) {
            $type = ActivityAttachment::TYPE_DOC;
            if (str_contains($mime, 'pdf') || $extension === 'pdf') {
                $type = ActivityAttachment::TYPE_PDF;
            } elseif (str_contains($mime, 'image') || in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'gif'])) {
                $type = ActivityAttachment::TYPE_IMAGE;
            }
        }

        $path = $file->store('activities/attachments', 'public');

        return $activity->attachments()->create([
            'type' => $type,
            'title' => $title ?: $file->getClientOriginalName(),
            'file_path' => $path,
            'file_name' => $file->getClientOriginalName(),
            'file_size' => $file->getSize(),
            'mime_type' => $mime,
        ]);
    }

    /**
     * Attach a URL link to the activity.
     */
    protected function attachLink(Activity $activity, string $url, ?string $title = null, ?string $customType = null): ?ActivityAttachment
    {
        if (blank($url)) {
            return null;
        }

        return $activity->attachments()->create([
            'type' => $customType ?: ActivityAttachment::TYPE_LINK,
            'title' => $title ?: parse_url($url, PHP_URL_HOST) ?: 'External Evidence Link',
            'url' => $url,
        ]);
    }

    /**
     * Endpoint to suggest SDG goals via AI model.
     */
    public function suggestSdgs(Request $request, AiService $aiService): JsonResponse
    {
        $title = $request->string('title')->trim()->value();
        $description = $request->string('description')->trim()->value();

        if ($title === '' && $description === '') {
            return response()->json([
                'success' => false,
                'message' => 'Please provide a title or description for AI analysis.',
            ], 422);
        }

        $result = $aiService->suggestSdgGoals($title, $description);

        return response()->json($result);
    }

    /**
     * Endpoint to generate activity title, description, SDGs, and activity types from uploaded file, image, or link.
     */
    public function aiGenerate(
        Request $request,
        AiService $aiService,
        DocumentContentExtractor $extractor
    ): JsonResponse {
        $request->validate([
            'file' => ['nullable', 'file', 'max:25600'], // 25MB max
            'url' => ['nullable', 'string', 'max:1000'],
            'raw_text' => ['nullable', 'string', 'max:50000'],
            'hint_title' => ['nullable', 'string', 'max:255'],
        ]);

        $extractedText = null;
        $sourceUrl = null;
        $mediaFile = null;
        $hintTitle = $request->string('hint_title')->trim()->value() ?: null;
        $sourceSummary = null;

        if ($request->hasFile('file')) {
            $extracted = $extractor->extractFromFile($request->file('file'));
            $extractedText = $extracted['extracted_text'];
            $hintTitle = $hintTitle ?: $extracted['title'];
            $sourceSummary = "Analyzed document: {$extracted['filename']}";

            if (! empty($extracted['base64'])) {
                $mediaFile = [
                    'mime' => $extracted['mime'],
                    'base64' => $extracted['base64'],
                    'filename' => $extracted['filename'],
                ];
            }
        } elseif ($request->filled('url')) {
            $url = $request->string('url')->trim()->value();
            $extracted = $extractor->extractFromUrl($url);
            $extractedText = $extracted['extracted_text'];
            $hintTitle = $hintTitle ?: $extracted['title'];
            $sourceUrl = $extracted['url'];
            $sourceSummary = "Analyzed web link: {$extracted['url']}";
        } elseif ($request->filled('raw_text')) {
            $extractedText = $request->string('raw_text')->trim()->value();
            $sourceSummary = 'Analyzed provided text';
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Please upload a file (PDF, Word, Image) or provide a web link/text.',
            ], 422);
        }

        $result = $aiService->generateActivityFromSource(
            extractedText: $extractedText,
            sourceUrl: $sourceUrl,
            mediaFile: $mediaFile,
            hintTitle: $hintTitle,
        );

        $result['source_summary'] = $sourceSummary;
        if ($sourceUrl) {
            $result['evidence_url'] = $sourceUrl;
        }

        return response()->json($result);
    }
}
