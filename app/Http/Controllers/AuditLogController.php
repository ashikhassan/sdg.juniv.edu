<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditLogController extends Controller
{
    /**
     * Display a listing of system audit trail logs.
     */
    public function index(Request $request): View
    {
        $this->authorizeView($request);

        $filters = $this->filters($request);

        $logs = AuditLog::query()
            ->with('user')
            ->filter($filters)
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.audit.index', [
            'logs' => $logs,
            'existingSubjects' => $this->existingSubjects($logs),
            'filters' => $filters,
            'hasFilters' => array_filter($filters) !== [],
            'actions' => AuditLog::distinct()->orderBy('action')->pluck('action')->filter()->values()->all(),
            'categories' => AuditLog::CATEGORIES,
            'users' => User::select('id', 'name', 'email')->orderBy('name')->get(),
            'summary' => [
                'total' => AuditLog::count(),
                'today' => AuditLog::where('created_at', '>=', now()->startOfDay())->count(),
                'week' => AuditLog::where('created_at', '>=', now()->subDays(7))->count(),
                'actors' => AuditLog::where('created_at', '>=', now()->subDays(7))->whereNotNull('user_id')->distinct()->count('user_id'),
            ],
        ]);
    }

    /**
     * Download the filtered audit trail as CSV.
     */
    public function export(Request $request): StreamedResponse
    {
        $this->authorizeView($request);

        $filters = $this->filters($request);

        AuditLog::record(
            action: 'audit_exported',
            description: 'Exported audit trail to CSV',
            properties: ['filters' => array_filter($filters)],
            user: $request->user(),
        );

        return response()->streamDownload(function () use ($filters): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['ID', 'Date', 'User', 'Email', 'Action', 'Description', 'Subject', 'IP address', 'Properties']);

            AuditLog::query()->with('user')->filter($filters)->latest('id')->chunk(500, function ($logs) use ($handle): void {
                foreach ($logs as $log) {
                    fputcsv($handle, array_map(fn (mixed $value): string => $this->csvSafe($value), [
                        $log->id,
                        $log->created_at->toDateTimeString(),
                        $log->user?->name ?? 'System',
                        $log->user?->email ?? '',
                        $log->action,
                        $log->description,
                        $log->subject_type ? class_basename($log->subject_type).' #'.$log->subject_id : '',
                        $log->ip_address,
                        $log->properties ? json_encode($log->properties) : '',
                    ]));
                }
            });

            fclose($handle);
        }, 'audit-trail-'.now()->format('Y-m-d-His').'.csv', ['Content-Type' => 'text/csv']);
    }

    /**
     * Neutralise spreadsheet formula injection (=, +, -, @ at the start of a cell).
     */
    protected function csvSafe(mixed $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }

    /**
     * Collect and sanitise filter input.
     *
     * @return array{search: string, action: string, category: string, user_id: string, from: string, to: string}
     */
    protected function filters(Request $request): array
    {
        $date = fn (string $key): string => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->input($key)) ? $request->input($key) : '';

        return [
            'search' => $request->string('search')->trim()->value(),
            'action' => $request->string('action')->trim()->value(),
            'category' => $request->string('category')->trim()->value(),
            'user_id' => $request->string('user_id')->trim()->value(),
            'from' => $date('from'),
            'to' => $date('to'),
        ];
    }

    /**
     * Ids of linked subjects that still exist, fetched in one query per subject type.
     *
     * @return array<class-string, array<string, true>>
     */
    protected function existingSubjects(LengthAwarePaginator $logs): array
    {
        return $logs->getCollection()
            ->filter(fn (AuditLog $log): bool => isset(AuditLog::SUBJECT_ROUTES[$log->subject_type]))
            ->groupBy('subject_type')
            ->map(fn ($group, string $type): array => $type::query()
                ->whereKey($group->pluck('subject_id')->unique()->all())
                ->pluck((new $type)->getKeyName())
                ->mapWithKeys(fn ($id): array => [(string) $id => true])
                ->all())
            ->all();
    }

    /**
     * Only admins and moderators can view the audit trail.
     */
    protected function authorizeView(Request $request): void
    {
        abort_unless($request->user()->canModerate() || $request->user()->can('manage users'), 403, 'Unauthorized access to audit trail.');
    }
}
