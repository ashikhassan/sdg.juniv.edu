<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEventRequest;
use App\Http\Requests\UpdateEventRequest;
use App\Models\AuditLog;
use App\Models\Event;
use App\Models\EventAttachment;
use App\Services\AiService;
use App\Support\SdgGoals;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EventController extends Controller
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

        $query = Event::query()->with(['user', 'reviewer', 'attachments', 'moderationHistories.user'])->latest('id');

        // If regular user, only view published events or their own created events
        if (! $user->canModerate()) {
            $query->where(function ($q) use ($user): void {
                $q->where('status', Event::STATUS_PUBLISH)
                    ->orWhere('user_id', $user->id);
            });
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('id', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search): void {
                        $uq->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if ($selectedType !== '' && array_key_exists($selectedType, Event::EVENT_TYPES)) {
            $query->whereJsonContains('event_types', $selectedType);
        }

        if ($selectedStatus !== '' && array_key_exists($selectedStatus, Event::STATUSES)) {
            $query->where('status', $selectedStatus);
        }

        if ($selectedSdg > 0 && SdgGoals::find($selectedSdg)) {
            $query->whereJsonContains('sdg_goals', $selectedSdg);
        }

        $events = $query->paginate(10)->withQueryString();

        $summary = [
            'total' => Event::count(),
            'published' => Event::where('status', Event::STATUS_PUBLISH)->count(),
            'pending' => Event::whereIn('status', [Event::STATUS_PENDING, Event::STATUS_UNDER_REVIEW])->count(),
            'needs_action' => Event::whereIn('status', [Event::STATUS_NEED_CONNECTION, Event::STATUS_REJECT])->count(),
        ];

        return view('admin.event.event', [
            'events' => $events,
            'summary' => $summary,
            'eventTypes' => Event::EVENT_TYPES,
            'statuses' => Event::STATUSES,
            'allSdgs' => SdgGoals::all(),
            'search' => $search,
            'selectedType' => $selectedType,
            'selectedStatus' => $selectedStatus,
            'selectedSdg' => $selectedSdg > 0 ? $selectedSdg : null,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        return view('admin.event.create', [
            'eventTypes' => Event::EVENT_TYPES,
            'statuses' => Event::STATUSES,
            'allSdgs' => SdgGoals::all(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreEventRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $user = $request->user();

        $event = new Event;
        $event->user_id = $user?->id;
        $event->title = $validated['title'];
        $event->description = $validated['description'];
        $event->event_types = $validated['event_types'];
        $event->sdg_goals = ! empty($validated['sdg_goals']) ? array_values(array_map('intval', $validated['sdg_goals'])) : null;
        $event->evidence_url = $validated['evidence_url'] ?? null;

        // Regular users' events start as pending. Moderators/Admins can choose status or publish.
        if ($user && $user->canModerate() && $request->filled('status')) {
            $event->status = $request->string('status')->value();
            if ($event->status === Event::STATUS_PUBLISH) {
                $event->reviewed_by = $user->id;
                $event->reviewed_at = now();
            }
        } else {
            $event->status = Event::STATUS_PENDING;
        }

        if ($request->hasFile('evidence_file')) {
            $file = $request->file('evidence_file');
            $mime = (string) $file->getMimeType();
            $event->evidence_file_type = str_contains($mime, 'pdf') ? 'pdf' : 'image';
            $event->evidence_original_name = $file->getClientOriginalName();
            $event->evidence_file = $file->store('events', 'public');
        }

        $event->save();

        // Create attachments in event_attachments table
        if ($request->hasFile('evidence_file')) {
            $this->attachUploadedFile($event, $request->file('evidence_file'));
        }

        if (! empty($validated['evidence_url'])) {
            $this->attachLink($event, $validated['evidence_url']);
        }

        if ($request->hasFile('attachment_files')) {
            foreach ($request->file('attachment_files') as $attachmentFile) {
                if ($attachmentFile) {
                    $this->attachUploadedFile($event, $attachmentFile);
                }
            }
        }

        if ($request->filled('attachment_urls')) {
            foreach ((array) $request->input('attachment_urls') as $attachmentUrl) {
                if ($attachmentUrl) {
                    $this->attachLink($event, $attachmentUrl);
                }
            }
        }

        // Record initial status in moderation note history
        $event->moderationHistories()->create([
            'user_id' => $user?->id,
            'status' => $event->status,
            'comment' => $event->status === Event::STATUS_PUBLISH
                ? 'Initial activity approved and published directly.'
                : 'Activity submitted and awaiting review.',
            'action' => $event->status === Event::STATUS_PUBLISH ? 'published' : 'submitted',
        ]);

        // Record in audit log
        AuditLog::record(
            action: 'event_created',
            description: "Created activity '{$event->title}'",
            subject: $event,
            properties: [
                'title' => $event->title,
                'status' => $event->status,
                'event_types' => $event->event_types,
            ],
            user: $user,
        );

        $message = $event->status === Event::STATUS_PUBLISH
            ? 'Activity created and published successfully.'
            : 'Activity submitted successfully and is awaiting moderator approval.';

        return redirect()
            ->route('events.index')
            ->with('success', $message);
    }

    /**
     * Display the specified resource.
     */
    public function show(Event $event): View
    {
        $event->load(['user', 'reviewer', 'attachments', 'moderationHistories.user']);

        return view('admin.event.show', [
            'event' => $event,
            'eventTypes' => Event::EVENT_TYPES,
            'statuses' => Event::STATUSES,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Request $request, Event $event): View
    {
        $user = $request->user();

        // Ensure owner or moderator can edit
        if (! $user->canModerate() && $event->user_id !== $user->id) {
            abort(403, 'Unauthorized access to edit this activity.');
        }

        $event->load('attachments');

        return view('admin.event.edit', [
            'event' => $event,
            'eventTypes' => Event::EVENT_TYPES,
            'statuses' => Event::STATUSES,
            'allSdgs' => SdgGoals::all(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateEventRequest $request, Event $event): RedirectResponse
    {
        $user = $request->user();

        if (! $user->canModerate() && $event->user_id !== $user->id) {
            abort(403, 'Unauthorized access to edit this activity.');
        }

        $validated = $request->validated();
        $originalStatus = $event->status;

        $event->title = $validated['title'];
        $event->description = $validated['description'];
        $event->event_types = $validated['event_types'];
        $event->sdg_goals = ! empty($validated['sdg_goals']) ? array_values(array_map('intval', $validated['sdg_goals'])) : null;
        $event->evidence_url = $validated['evidence_url'] ?? null;

        // If regular user edited an event that was in need connection or rejected, re-submit as pending
        if (! $user->canModerate()) {
            if (in_array($event->status, [Event::STATUS_NEED_CONNECTION, Event::STATUS_REJECT, Event::STATUS_PUBLISH])) {
                $event->status = Event::STATUS_PENDING;
            }
        } elseif ($request->filled('status')) {
            $event->status = $request->string('status')->value();
            if ($request->filled('moderation_comment')) {
                $event->moderation_comment = $request->string('moderation_comment')->value();
            }
            $event->reviewed_by = $user->id;
            $event->reviewed_at = now();
        }

        if ($request->boolean('clear_evidence_file')) {
            if ($event->evidence_file && Storage::disk('public')->exists($event->evidence_file)) {
                Storage::disk('public')->delete($event->evidence_file);
            }
            $event->evidence_file = null;
            $event->evidence_file_type = null;
            $event->evidence_original_name = null;
        }

        if ($request->hasFile('evidence_file')) {
            if ($event->evidence_file && Storage::disk('public')->exists($event->evidence_file)) {
                Storage::disk('public')->delete($event->evidence_file);
            }

            $file = $request->file('evidence_file');
            $mime = (string) $file->getMimeType();
            $event->evidence_file_type = str_contains($mime, 'pdf') ? 'pdf' : 'image';
            $event->evidence_original_name = $file->getClientOriginalName();
            $event->evidence_file = $file->store('events', 'public');

            $this->attachUploadedFile($event, $file);
        }

        $event->save();

        // Handle deleting specific attachments if requested
        if ($request->filled('delete_attachment_ids')) {
            $attachmentsToDelete = $event->attachments()->whereIn('id', (array) $request->input('delete_attachment_ids'))->get();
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
                    $this->attachUploadedFile($event, $attachmentFile);
                }
            }
        }

        if ($request->filled('attachment_urls')) {
            foreach ((array) $request->input('attachment_urls') as $attachmentUrl) {
                if ($attachmentUrl) {
                    $this->attachLink($event, $attachmentUrl);
                }
            }
        }

        $statusChanged = $originalStatus !== $event->status;
        if ($statusChanged || $request->filled('moderation_comment')) {
            $event->moderationHistories()->create([
                'user_id' => $user?->id,
                'status' => $event->status,
                'comment' => $event->moderation_comment ?? ($statusChanged ? "Status changed to {$event->status}." : 'Activity details updated.'),
                'action' => ! $user->canModerate() ? 'resubmitted' : 'updated',
            ]);
        }

        AuditLog::record(
            action: 'event_updated',
            description: "Updated activity '{$event->title}'",
            subject: $event,
            properties: [
                'title' => $event->title,
                'status' => $event->status,
                'status_changed' => $statusChanged,
            ],
            user: $user,
        );

        return redirect()
            ->route('events.index')
            ->with('success', 'Activity updated successfully.');
    }

    /**
     * Moderate an event (approve, under review, reject, step back with comment).
     */
    public function moderate(Request $request, Event $event): RedirectResponse
    {
        abort_unless($request->user()->canModerate(), 403, 'Only admins and moderators can review activities.');

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(array_keys(Event::STATUSES))],
            'moderation_comment' => ['nullable', 'string', 'max:2000'],
        ]);

        $event->status = $validated['status'];
        $event->moderation_comment = $validated['moderation_comment'] ?? null;
        $event->reviewed_by = $request->user()->id;
        $event->reviewed_at = now();
        $event->save();

        $actionName = match ($event->status) {
            Event::STATUS_PUBLISH => 'approved',
            Event::STATUS_NEED_CONNECTION => 'stepped_back',
            Event::STATUS_REJECT => 'rejected',
            default => 'reviewed',
        };

        // Record in moderation notes history
        $event->moderationHistories()->create([
            'user_id' => $request->user()->id,
            'status' => $event->status,
            'comment' => $event->moderation_comment,
            'action' => $actionName,
        ]);

        // Record in audit log
        AuditLog::record(
            action: 'event_moderated',
            description: "Moderated activity '{$event->title}' to '{$event->status}'",
            subject: $event,
            properties: [
                'status' => $event->status,
                'moderation_comment' => $event->moderation_comment,
            ],
            user: $request->user(),
        );

        $statusLabel = Event::STATUSES[$event->status] ?? $event->status;

        return redirect()
            ->back()
            ->with('success', "Activity moderation status updated to '{$statusLabel}'.");
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Event $event): RedirectResponse
    {
        $user = $request->user();

        if (! $user->canModerate() && $event->user_id !== $user->id) {
            abort(403, 'Unauthorized access to delete this activity.');
        }

        AuditLog::record(
            action: 'event_deleted',
            description: "Deleted activity '{$event->title}'",
            subject: $event,
            properties: [
                'title' => $event->title,
                'event_id' => $event->id,
            ],
            user: $user,
        );

        if ($event->evidence_file && Storage::disk('public')->exists($event->evidence_file)) {
            Storage::disk('public')->delete($event->evidence_file);
        }

        foreach ($event->attachments as $attachment) {
            if ($attachment->file_path && Storage::disk('public')->exists($attachment->file_path)) {
                Storage::disk('public')->delete($attachment->file_path);
            }
        }

        $event->delete();

        return redirect()
            ->route('events.index')
            ->with('success', 'Activity deleted successfully.');
    }

    /**
     * Attach an uploaded file to the event.
     */
    protected function attachUploadedFile(Event $event, UploadedFile $file, ?string $title = null): EventAttachment
    {
        $mime = (string) $file->getMimeType();
        $extension = strtolower((string) $file->getClientOriginalExtension());

        $type = EventAttachment::TYPE_DOC;
        if (str_contains($mime, 'pdf') || $extension === 'pdf') {
            $type = EventAttachment::TYPE_PDF;
        } elseif (str_starts_with($mime, 'image/') || in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'gif'])) {
            $type = EventAttachment::TYPE_IMAGE;
        } elseif (in_array($extension, ['doc', 'docx']) || str_contains($mime, 'word') || str_contains($mime, 'officedocument')) {
            $type = EventAttachment::TYPE_DOC;
        }

        $path = $file->store('events/attachments', 'public');

        return $event->attachments()->create([
            'type' => $type,
            'title' => $title ?? $file->getClientOriginalName(),
            'file_path' => $path,
            'file_name' => $file->getClientOriginalName(),
            'file_size' => $file->getSize(),
            'mime_type' => $mime,
        ]);
    }

    /**
     * Attach a web URL to the event.
     */
    protected function attachLink(Event $event, string $url, ?string $title = null): ?EventAttachment
    {
        $url = trim($url);
        if ($url === '') {
            return null;
        }

        return $event->attachments()->create([
            'type' => EventAttachment::TYPE_LINK,
            'title' => $title ?? $url,
            'url' => $url,
        ]);
    }

    /**
     * AI-assisted suggestion of SDG goals for an event.
     */
    public function suggestSdgs(Request $request, AiService $aiService): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);

        $result = $aiService->suggestSdgGoals(
            $validated['title'],
            $validated['description'] ?? ''
        );

        return response()->json($result);
    }
}
