<?php

namespace App\Providers;

use App\Models\Activity;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use App\Services\TurnstileService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer(['admin.login', 'admin.register', 'admin.auth.*'], function (\Illuminate\View\View $view): void {
            $turnstile = app(TurnstileService::class);

            $view->with([
                'turnstileEnabled' => $turnstile->isEnabled() && filled($turnstile->getSiteKey()),
                'turnstileSiteKey' => $turnstile->getSiteKey(),
                'authStats' => Cache::remember('auth-page-stats', now()->addMinutes(10), fn (): array => [
                    'published' => Activity::where('status', Activity::STATUS_PUBLISH)->count(),
                    'goals' => Activity::where('status', Activity::STATUS_PUBLISH)
                        ->pluck('sdg_goals')
                        ->flatten()
                        ->filter()
                        ->unique()
                        ->count(),
                ]),
            ]);
        });

        View::composer('admin.aside', function (\Illuminate\View\View $view): void {
            $user = auth()->user();

            $view->with('sidebarCounts', $user ? [
                'review' => $user->canModerate()
                    ? Activity::whereIn('status', [Activity::STATUS_PENDING, Activity::STATUS_UNDER_REVIEW])->count()
                    : 0,
                'needsRevision' => Activity::where('user_id', $user->id)
                    ->whereIn('status', [Activity::STATUS_NEED_CONNECTION, Activity::STATUS_REJECT])
                    ->count(),
                'pendingUsers' => $user->isAdmin() ? User::where('status', User::STATUS_PENDING)->count() : 0,
                'subscribers' => $user->canModerate() ? NewsletterSubscriber::subscribed()->count() : 0,
            ] : ['review' => 0, 'needsRevision' => 0, 'pendingUsers' => 0, 'subscribers' => 0]);
        });
    }
}
