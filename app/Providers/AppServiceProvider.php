<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use App\Models\ClassPractice;
use App\Policies\ClassPracticePolicy;
use App\Models\QuickQuiz;
use App\Policies\QuickQuizPolicy;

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
        // Route names are associative keys; do not unpack them into PHP named arguments.
        $parameters = [];
        foreach (\App\Support\PublicReference::ROUTES as $mapping) {
            foreach (array_keys($mapping) as $parameter) {
                $parameters[$parameter] = true;
            }
        }
        foreach (array_keys($parameters) as $parameter) {
            \Illuminate\Support\Facades\Route::bind($parameter, fn($value,$route)=>\App\Support\PublicReference::bind($parameter,$value,$route));
        }
        RateLimiter::for('support-read', static fn(Request $r) => Limit::perMinute(60)->by((string)$r->user()->id));
        RateLimiter::for('support-mutate', static fn(Request $r) => Limit::perMinute(20)->by((string)$r->user()->id));
        RateLimiter::for('f8-staff-management', static fn(Request $r) => Limit::perMinute(10)->by('user:'.($r->user()?->getAuthIdentifier() ?? $r->ip())));
        RateLimiter::for('f8-staff-activate', static fn(Request $r) => Limit::perMinute(5)->by($r->ip()));
        RateLimiter::for('f8-staff-invite-view', static fn(Request $r) => Limit::perMinute(10)->by($r->ip()));
        Gate::policy(ClassPractice::class, ClassPracticePolicy::class);
        Gate::policy(QuickQuiz::class, QuickQuizPolicy::class);

        // Pilot consent must not share a throttle bucket with QQ start/answer,
        // password/profile operations, or other numeric "throttle:5,1" routes.
        // Preserve the five-per-minute ceiling; isolate its per-user key.
        RateLimiter::for('pilot-legal-consent', static function (Request $request): Limit {
            $actor = $request->user();
            $scope = $actor ? 'user:'.$actor->getAuthIdentifier() : 'ip:'.$request->ip();
            return Limit::perMinute(5)->by($scope);
        });
    }
}
