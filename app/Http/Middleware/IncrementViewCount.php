<?php

namespace App\Http\Middleware;

use App\Models\Simulation;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class IncrementViewCount
{
    /**
     * Handle an incoming request.
     *
     * Increments view_count when a simulation show page is accessed.
     * Deduplication prevents double-counting: 5-minute cooldown per user/guest.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $slug = $request->route('slug');

        $simulation = Simulation::published()
            ->where('slug', $slug)
            ->first();

        if ($simulation) {
            // Deduplication: only count 1 view per 5 minutes
            // - Logged-in users: keyed by user ID (survives session expiry)
            // - Guests: keyed by IP hash
            $cooldownMinutes = 5;
            if (Auth::check()) {
                $viewedKey = 'sim_viewed_user_'.Auth::id().'_'.$simulation->id;
            } else {
                $viewedKey = 'sim_viewed_ip_'.md5($request->ip()).'_'.$simulation->id;
            }

            $lastViewed = session($viewedKey);
            if (! $lastViewed || now()->diffInMinutes($lastViewed) > $cooldownMinutes) {
                $simulation->increment('view_count');
                session()->put($viewedKey, now());

                // Track traffic source
                $source = $this->detectTrafficSource($request);
                $this->trackTrafficSource($simulation->id, $source, 'view');

                // Update daily analytics
                $this->incrementDailyAnalytics($simulation->id);
            }
        }

        return $next($request);
    }

    /**
     * Detect the traffic source from the request referer.
     */
    private function detectTrafficSource(Request $request): string
    {
        $referer = $request->headers->get('referer', '');

        if (preg_match('/google\.|bing\.|yahoo\.|duckduckgo\./i', $referer)) {
            return 'search';
        }

        if (preg_match('/facebook\.|twitter\.|x\.com|instagram\.|linkedin\.|reddit\.|t\.me|wa\.me|web\.whatsapp/i', $referer)) {
            return 'social';
        }

        if (! empty($referer) && ! str_contains($referer, $request->getHost())) {
            return 'referral';
        }

        return 'direct';
    }

    /**
     * Track a traffic source event.
     */
    private function trackTrafficSource(int $simulationId, string $source, string $metricType): void
    {
        DB::table('traffic_sources')->updateOrInsert(
            [
                'simulation_id' => $simulationId,
                'source' => $source,
                'metric_type' => $metricType,
                'date' => now()->toDateString(),
            ],
            [
                'count' => DB::raw('COALESCE(`count`, 0) + 1'),
            ]
        );
    }

    /**
     * Increment daily analytics view count.
     */
    private function incrementDailyAnalytics(int $simulationId): void
    {
        DB::table('simulation_analytics')->updateOrInsert(
            [
                'simulation_id' => $simulationId,
                'date' => now()->toDateString(),
            ],
            [
                'views' => DB::raw('views + 1'),
                'updated_at' => now(),
            ]
        );
    }
}
