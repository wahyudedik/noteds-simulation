<?php

namespace App\Http\Middleware;

use App\Models\PlayHistory;
use App\Models\Simulation;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class TrackPlayHistory
{
    /**
     * Handle an incoming request.
     *
     * Records play history and increments play_count when a user plays a simulation.
     * Deduplication prevents double-counting on page refresh (30-second cooldown).
     */
    public function handle(Request $request, Closure $next): Response
    {
        $slug = $request->route('slug');

        $simulation = Simulation::published()
            ->where('slug', $slug)
            ->first();

        if ($simulation) {
            // Deduplication: only count 1 play per 30 seconds per session
            $playKey = 'sim_played_'.$simulation->id;
            $lastPlayed = session($playKey);
            $cooldownSeconds = 30;

            if (! $lastPlayed || now()->diffInSeconds($lastPlayed) > $cooldownSeconds) {
                $simulation->increment('play_count');
                session()->put($playKey, now());

                // Track traffic source for play
                $source = $this->detectTrafficSource($request);
                $this->trackTrafficSource($simulation->id, $source, 'play');

                // Update daily analytics
                $this->incrementDailyAnalytics($simulation->id);
            }

            // Record play history for authenticated users
            $user = Auth::user();
            if ($user instanceof User) {
                PlayHistory::updateOrCreate(
                    [
                        'user_id' => $user->id,
                        'simulation_id' => $simulation->id,
                    ],
                    [
                        'duration_seconds' => 0,
                        'completed' => false,
                    ]
                );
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
     * Increment daily analytics play count.
     */
    private function incrementDailyAnalytics(int $simulationId): void
    {
        DB::table('simulation_analytics')->updateOrInsert(
            [
                'simulation_id' => $simulationId,
                'date' => now()->toDateString(),
            ],
            [
                'plays' => DB::raw('plays + 1'),
                'updated_at' => now(),
            ]
        );
    }
}
