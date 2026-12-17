<?php

namespace App\Http\Middleware;

use App\Http\Controllers\Member\FeedbackController;
use Illuminate\Cache\RateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Cache;

/** Persist feedback attempts across HTTP requests, independently of the global cache driver. */
final class ThrottleFeedbackSubmissions extends ThrottleRequests
{
    public function __construct()
    {
        $limiter = new RateLimiter(Cache::store('database'));
        $limiter->for('support-create', static function (Request $request): array {
            $id = $request->user()->getAuthIdentifier();
            $denied = static fn (Request $r, array $headers) => app(FeedbackController::class)->throttled($r, $headers);
            return [
                Limit::perMinutes(10, 5)->by('short:'.$id)->response($denied),
                Limit::perDay(20)->by('day:'.$id)->response($denied),
            ];
        });
        parent::__construct($limiter);
    }
}
