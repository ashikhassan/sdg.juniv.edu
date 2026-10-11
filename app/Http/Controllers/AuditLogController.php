<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    /**
     * Display a listing of system audit trail logs.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        // Only admins and moderators can view the audit trail
        abort_unless($user->canModerate() || $user->can('manage users'), 403, 'Unauthorized access to audit trail.');

        $search = $request->string('search')->trim()->value();
        $selectedAction = $request->string('action')->trim()->value();
        $selectedUser = $request->string('user_id')->trim()->value();

        $query = AuditLog::query()->with('user')->latest();

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('description', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search): void {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        if ($selectedAction !== '') {
            $query->where('action', $selectedAction);
        }

        if ($selectedUser !== '') {
            $query->where('user_id', $selectedUser);
        }

        $logs = $query->paginate(20)->withQueryString();

        $actions = AuditLog::distinct()->pluck('action')->filter()->values()->all();
        $users = User::select('id', 'name', 'email')->orderBy('name')->get();

        $activitiesCount = AuditLog::where(function ($q) {
            $q->where('action', 'like', 'activity_%')
                ->orWhere('action', 'like', 'event_%');
        })->count();

        $summary = [
            'total' => AuditLog::count(),
            'activities' => $activitiesCount,
            'events' => $activitiesCount,
            'users' => AuditLog::where('action', 'like', 'user_%')->count(),
            'logins' => AuditLog::whereIn('action', ['login', 'logout'])->count(),
        ];

        return view('admin.audit.index', [
            'logs' => $logs,
            'actions' => $actions,
            'users' => $users,
            'search' => $search,
            'selectedAction' => $selectedAction,
            'selectedUser' => $selectedUser,
            'summary' => $summary,
        ]);
    }
}
