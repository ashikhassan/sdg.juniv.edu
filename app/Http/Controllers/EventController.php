<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEventRequest;
use App\Http\Requests\UpdateEventRequest;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class EventController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->value();
        $selectedType = $request->string('type')->trim()->value();

        $query = Event::query()->with('user')->latest();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($selectedType !== '' && array_key_exists($selectedType, Event::EVENT_TYPES)) {
            $query->whereJsonContains('event_types', $selectedType);
        }

        $events = $query->paginate(10)->withQueryString();

        $summary = [
            'total' => Event::count(),
            'with_file' => Event::whereNotNull('evidence_file')->count(),
            'with_url' => Event::whereNotNull('evidence_url')->count(),
            'seminars_or_workshops' => Event::whereJsonContains('event_types', 'seminars')
                ->orWhereJsonContains('event_types', 'workshops')
                ->count(),
        ];

        return view('admin.event.event', [
            'events' => $events,
            'summary' => $summary,
            'eventTypes' => Event::EVENT_TYPES,
            'search' => $search,
            'selectedType' => $selectedType,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        return view('admin.event.create', [
            'eventTypes' => Event::EVENT_TYPES,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreEventRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $event = new Event;
        $event->user_id = $request->user()?->id;
        $event->title = $validated['title'];
        $event->description = $validated['description'];
        $event->event_types = $validated['event_types'];
        $event->evidence_url = $validated['evidence_url'] ?? null;

        if ($request->hasFile('evidence_file')) {
            $file = $request->file('evidence_file');
            $mime = (string) $file->getMimeType();
            $event->evidence_file_type = str_contains($mime, 'pdf') ? 'pdf' : 'image';
            $event->evidence_original_name = $file->getClientOriginalName();
            $event->evidence_file = $file->store('events', 'public');
        }

        $event->save();

        return redirect()
            ->route('events.index')
            ->with('success', 'Event created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Event $event): View
    {
        return view('admin.event.show', [
            'event' => $event,
            'eventTypes' => Event::EVENT_TYPES,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Event $event): View
    {
        return view('admin.event.edit', [
            'event' => $event,
            'eventTypes' => Event::EVENT_TYPES,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateEventRequest $request, Event $event): RedirectResponse
    {
        $validated = $request->validated();

        $event->title = $validated['title'];
        $event->description = $validated['description'];
        $event->event_types = $validated['event_types'];
        $event->evidence_url = $validated['evidence_url'] ?? null;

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
        }

        $event->save();

        return redirect()
            ->route('events.index')
            ->with('success', 'Event updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Event $event): RedirectResponse
    {
        if ($event->evidence_file && Storage::disk('public')->exists($event->evidence_file)) {
            Storage::disk('public')->delete($event->evidence_file);
        }

        $event->delete();

        return redirect()
            ->route('events.index')
            ->with('success', 'Event deleted successfully.');
    }
}
