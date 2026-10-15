<?php

namespace App\Http\Controllers;

use App\Mail\SubscriptionConfirmation;
use App\Models\AuditLog;
use App\Models\NewsletterSubscriber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubscriberController extends Controller
{
    /**
     * List and filter newsletter subscribers.
     */
    public function index(Request $request): View
    {
        $this->authorizeManage($request);

        $filters = $this->filters($request);

        return view('admin.subscribers.index', [
            'subscribers' => $this->filteredQuery($filters)->latest('id')->paginate(25)->withQueryString(),
            'filters' => $filters,
            'statuses' => NewsletterSubscriber::STATUSES,
            'summary' => [
                'subscribed' => NewsletterSubscriber::subscribed()->count(),
                'pending' => NewsletterSubscriber::where('status', NewsletterSubscriber::STATUS_PENDING)->count(),
                'unsubscribed' => NewsletterSubscriber::where('status', NewsletterSubscriber::STATUS_UNSUBSCRIBED)->count(),
                'new_this_month' => NewsletterSubscriber::subscribed()->where('confirmed_at', '>=', now()->startOfMonth())->count(),
            ],
            'topReasons' => NewsletterSubscriber::query()
                ->whereNotNull('unsubscribe_reason')
                ->selectRaw('unsubscribe_reason, COUNT(*) as aggregate')
                ->groupBy('unsubscribe_reason')
                ->orderByDesc('aggregate')
                ->pluck('aggregate', 'unsubscribe_reason'),
        ]);
    }

    /**
     * Add a subscriber on someone's behalf. They still have to confirm by email.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorizeManage($request);

        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        $validated = $request->validateWithBag('addSubscriber', [
            'email' => ['required', 'email', 'max:255', Rule::unique(NewsletterSubscriber::class, 'email')],
            'name' => ['nullable', 'string', 'max:120'],
        ], [
            'email.unique' => 'This address is already on the list. Use the actions in the table instead.',
        ]);

        $subscriber = NewsletterSubscriber::create([
            'email' => $validated['email'],
            'name' => $validated['name'] ?? null,
            'status' => NewsletterSubscriber::STATUS_PENDING,
            'source' => 'admin',
        ]);
        $this->sendConfirmation($subscriber);

        $this->audit($request, 'subscriber_added', "Added newsletter subscriber {$subscriber->email} (confirmation email sent)", $subscriber);

        return back()->with('success', "Confirmation email sent to {$subscriber->email}. They will be subscribed once they click the link.");
    }

    /**
     * Unsubscribe, or restore someone who had confirmed before.
     */
    public function updateStatus(Request $request, NewsletterSubscriber $subscriber): RedirectResponse
    {
        $this->authorizeManage($request);

        $validated = $request->validate([
            'status' => ['required', Rule::in([NewsletterSubscriber::STATUS_SUBSCRIBED, NewsletterSubscriber::STATUS_UNSUBSCRIBED])],
        ]);

        if ($validated['status'] === NewsletterSubscriber::STATUS_SUBSCRIBED) {
            if (! $subscriber->confirmed_at) {
                return back()->with('error', "{$subscriber->email} never confirmed their address. Resend the confirmation email instead.");
            }
            $subscriber->confirm();
            $this->audit($request, 'subscriber_restored', "Restored newsletter subscription for {$subscriber->email}", $subscriber);
        } else {
            $subscriber->unsubscribe('Removed by an administrator');
            $this->audit($request, 'subscriber_unsubscribed', "Unsubscribed {$subscriber->email} from the newsletter", $subscriber);
        }

        return back()->with('success', "{$subscriber->email} is now ".mb_strtolower(NewsletterSubscriber::STATUSES[$subscriber->status]).'.');
    }

    /**
     * Resend the confirmation email to a pending subscriber.
     */
    public function resend(Request $request, NewsletterSubscriber $subscriber): RedirectResponse
    {
        $this->authorizeManage($request);

        if ($subscriber->status !== NewsletterSubscriber::STATUS_PENDING) {
            return back()->with('error', "{$subscriber->email} is not awaiting confirmation.");
        }

        $subscriber->token = NewsletterSubscriber::newToken();
        $subscriber->save();
        $this->sendConfirmation($subscriber);
        $this->audit($request, 'subscriber_confirmation_resent', "Resent newsletter confirmation to {$subscriber->email}", $subscriber);

        return back()->with('success', "Confirmation email resent to {$subscriber->email}.");
    }

    /**
     * Permanently delete a subscriber (e.g. an erasure request).
     */
    public function destroy(Request $request, NewsletterSubscriber $subscriber): RedirectResponse
    {
        $this->authorizeManage($request);

        $this->audit($request, 'subscriber_deleted', "Deleted newsletter subscriber {$subscriber->email}", $subscriber);
        $email = $subscriber->email;
        $subscriber->delete();

        return back()->with('success', "{$email} and their subscription history were deleted.");
    }

    /**
     * Download the filtered subscriber list as CSV.
     */
    public function export(Request $request): StreamedResponse
    {
        $this->authorizeManage($request);

        $filters = $this->filters($request);
        $this->audit($request, 'subscriber_exported', 'Exported newsletter subscriber list', null, ['filters' => array_filter($filters)]);

        return response()->streamDownload(function () use ($filters): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Email', 'Name', 'Status', 'Source', 'Subscribed', 'Confirmed', 'Unsubscribed', 'Unsubscribe reason']);

            $this->filteredQuery($filters)->orderBy('email')->chunk(500, function ($subscribers) use ($handle): void {
                foreach ($subscribers as $subscriber) {
                    fputcsv($handle, array_map(fn (mixed $value): string => $this->csvSafe($value), [
                        $subscriber->email,
                        $subscriber->name,
                        $subscriber->status,
                        $subscriber->source,
                        $subscriber->created_at?->toDateTimeString(),
                        $subscriber->confirmed_at?->toDateTimeString(),
                        $subscriber->unsubscribed_at?->toDateTimeString(),
                        $subscriber->unsubscribe_reason,
                    ]));
                }
            });

            fclose($handle);
        }, 'newsletter-subscribers-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }

    /**
     * @return array{search: string, status: string}
     */
    protected function filters(Request $request): array
    {
        $status = $request->string('status')->value();

        return [
            'search' => $request->string('search')->trim()->limit(100, '')->value(),
            'status' => array_key_exists($status, NewsletterSubscriber::STATUSES) ? $status : '',
        ];
    }

    /**
     * @param  array{search: string, status: string}  $filters
     */
    protected function filteredQuery(array $filters): Builder
    {
        return NewsletterSubscriber::query()
            ->when($filters['status'], fn (Builder $q, string $status) => $q->where('status', $status))
            ->when($filters['search'], fn (Builder $q, string $search) => $q->where(fn (Builder $inner) => $inner
                ->where('email', 'like', "%{$search}%")
                ->orWhere('name', 'like', "%{$search}%")));
    }

    /**
     * Send the double opt-in confirmation email.
     */
    protected function sendConfirmation(NewsletterSubscriber $subscriber): void
    {
        Mail::to($subscriber->email)->send(new SubscriptionConfirmation($subscriber));
        $subscriber->forceFill(['confirmation_sent_at' => now()])->save();
    }

    /**
     * @param  array<string, mixed>  $properties
     */
    protected function audit(Request $request, string $action, string $description, ?NewsletterSubscriber $subscriber, array $properties = []): void
    {
        AuditLog::record(
            action: $action,
            description: $description,
            subject: $subscriber,
            properties: $properties ?: ($subscriber ? ['email' => $subscriber->email, 'status' => $subscriber->status] : []),
            user: $request->user(),
        );
    }

    /**
     * Neutralise spreadsheet formula injection.
     */
    protected function csvSafe(mixed $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }

    /**
     * Admins and moderators manage the subscriber list.
     */
    protected function authorizeManage(Request $request): void
    {
        abort_unless($request->user()->canModerate(), 403);
    }
}
