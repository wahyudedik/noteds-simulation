<?php

namespace App\Http\Controllers;

use App\Jobs\ExtractSimulationJob;
use App\Jobs\ProcessTagsJob;
use App\Jobs\ResizeThumbnailJob;
use App\Jobs\ScanSimulationJob;
use App\Jobs\SendBroadcastJob;
use App\Models\Bookmark;
use App\Models\Category;
use App\Models\Comment;
use App\Models\CreatorAd;
use App\Models\CreatorReputation;
use App\Models\Follow;
use App\Models\MarketplaceListing;
use App\Models\Notification;
use App\Models\Rating;
use App\Models\Reaction;
use App\Models\Share;
use App\Models\Simulation;
use App\Models\SimulationAnalytic;
use App\Models\SimulationVersion;
use App\Models\TrafficSource;
use App\Models\User;
use App\Services\AdRevenueService;
use App\Services\CreatorReputationService;
use App\Services\PlayRevenueService;
use App\Services\SecurityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StudioController extends Controller
{
    /**
     * Studio Dashboard — creator overview with stats & charts.
     */
    public function dashboard(): View
    {
        /** @var User $user */
        $user = Auth::user();

        $simulations = Simulation::where('user_id', $user->id);
        $publishedCount = (clone $simulations)->published()->count();
        $draftCount = (clone $simulations)->where('is_published', false)->count();
        $totalSimulations = $publishedCount + $draftCount;

        // Aggregate stats from all creator's simulations
        $simIds = Simulation::where('user_id', $user->id)->pluck('id');

        $totalViews = Simulation::whereIn('id', $simIds)->sum('view_count');
        $totalPlays = Simulation::whereIn('id', $simIds)->sum('play_count');
        $totalLikes = Reaction::whereIn('simulation_id', $simIds)->count();
        $totalBookmarks = Bookmark::whereIn('simulation_id', $simIds)->count();
        $totalShares = Share::whereIn('simulation_id', $simIds)->count();
        $totalComments = Comment::whereIn('simulation_id', $simIds)->count();
        $totalFollowers = Follow::where('followable_id', $user->id)
            ->where('followable_type', User::class)
            ->count();

        // Trend data (last 7 days)
        $trendDays = collect();
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i)->format('Y-m-d');
            $dayLabel = now()->subDays($i)->format('D');
            $trendDays->push([
                'date' => $date,
                'label' => $dayLabel,
                'views' => (int) SimulationAnalytic::whereIn('simulation_id', $simIds)
                    ->where('date', $date)->sum('views'),
                'plays' => (int) SimulationAnalytic::whereIn('simulation_id', $simIds)
                    ->where('date', $date)->sum('plays'),
            ]);
        }

        // Top simulations by play count
        $topSimulations = Simulation::where('user_id', $user->id)
            ->orderByDesc('play_count')
            ->limit(5)
            ->get(['id', 'title', 'play_count', 'view_count', 'slug']);

        // Recent comments on creator's simulations
        $recentComments = Comment::whereIn('simulation_id', $simIds)
            ->with('user', 'simulation')
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        // Revenue breakdown for dashboard
        $revenueBreakdown = app(PlayRevenueService::class)->getRevenueBreakdown($user);

        return view('studio.dashboard', compact(
            'totalSimulations',
            'publishedCount',
            'draftCount',
            'totalViews',
            'totalPlays',
            'totalLikes',
            'totalBookmarks',
            'totalShares',
            'totalComments',
            'totalFollowers',
            'trendDays',
            'topSimulations',
            'recentComments',
            'revenueBreakdown',
        ));
    }

    /**
     * List all simulations owned by the creator.
     */
    public function simulations(Request $request): View
    {
        /** @var User $user */
        $user = Auth::user();
        $status = $request->input('status', 'all');

        $query = Simulation::where('user_id', $user->id)->with('tagModels');

        if ($status === 'published') {
            $query->published();
        } elseif ($status === 'draft') {
            $query->where('is_published', false);
        }

        $simulations = $query->orderByDesc('updated_at')->paginate(12)->withQueryString();

        return view('studio.simulations', compact('simulations', 'status'));
    }

    /**
     * Show create form for new simulation.
     */
    public function create(): View
    {
        $categories = Category::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();

        return view('studio.create', compact('categories'));
    }

    /**
     * Store a new simulation (upload zip).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:5000',
            'category' => 'required|string|max:100',
            'subcategory' => 'nullable|string|max:100',
            'simulation_zip' => 'required|file|mimes:zip|max:51200',
            'thumbnail' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'tags' => 'nullable|string|max:500',
            'is_published' => 'nullable|boolean',
            'changelog' => 'nullable|string|max:1000',
        ]);

        /** @var User $user */
        $user = Auth::user();

        // Handle zip upload
        $zipFile = $request->file('simulation_zip');
        $slug = Str::slug($validated['title']);
        $extractPath = 'simulations/'.$user->id.'/'.$slug;

        // Store zip
        $zipPath = $zipFile->storeAs('simulations/'.$user->id, $slug.'.zip', 'public');

        // Extract zip
        $fullExtractPath = Storage::disk('public')->path($extractPath);
        $zip = new \ZipArchive;
        if ($zip->open(Storage::disk('public')->path('simulations/'.$user->id.'/'.$slug.'.zip')) === true) {
            $zip->extractTo($fullExtractPath);
            $zip->close();
        } else {
            // Hapus file ZIP yang gagal diekstrak
            Storage::disk('public')->delete('simulations/'.$user->id.'/'.$slug.'.zip');

            return back()->withErrors(['simulation_file' => 'File ZIP tidak valid atau rusak. Pastikan file merupakan paket simulasi yang benar.'])->withInput();
        }

        // Read manifest if exists
        $manifestPath = $fullExtractPath.'/manifest.json';
        $entryPoint = 'index.html';
        if (file_exists($manifestPath)) {
            $manifest = json_decode(file_get_contents($manifestPath), true);
            $entryPoint = $manifest['entryPoint'] ?? 'index.html';
        }

        // Handle thumbnail
        $thumbnailPath = null;
        if ($request->hasFile('thumbnail')) {
            $thumbnailPath = $request->file('thumbnail')->store('thumbnails', 'public');
        }

        // Create simulation
        $simulation = Simulation::create([
            'user_id' => $user->id,
            'title' => $validated['title'],
            'slug' => $slug,
            'description' => $validated['description'] ?? '',
            'category' => $validated['category'],
            'subcategory' => $validated['subcategory'] ?? null,
            'zip_path' => $zipPath,
            'extract_path' => $extractPath,
            'entry_point' => $entryPoint,
            'thumbnail' => $thumbnailPath,
            'is_published' => $request->boolean('is_published', false),
            'published_at' => $request->boolean('is_published') ? now() : null,
        ]);

        // Dispatch async jobs — don't block the HTTP request
        if (! empty($validated['tags'])) {
            ProcessTagsJob::dispatch($simulation->id, $validated['tags']);
        }

        ExtractSimulationJob::dispatch($simulation->id);
        ScanSimulationJob::dispatch($simulation->id);

        if ($simulation->thumbnail) {
            ResizeThumbnailJob::dispatch($simulation->id);
        }

        // Update creator reputation
        $reputation = CreatorReputation::firstOrCreate(['user_id' => $user->id]);
        $reputation->update(['total_uploads' => $reputation->total_uploads + 1]);

        return redirect()->route('studio.simulations')
            ->with('success', $simulation->is_published ? 'Simulasi berhasil dipublikasikan!' : 'Simulasi berhasil disimpan sebagai draft.');
    }

    /**
     * Show edit form for a simulation.
     */
    public function edit(string $slug): View
    {
        /** @var User $user */
        $user = Auth::user();
        $simulation = Simulation::where('user_id', $user->id)
            ->where('slug', $slug)
            ->with('tagModels')
            ->firstOrFail();
        $categories = Category::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();

        return view('studio.edit', compact('simulation', 'categories'));
    }

    /**
     * Update a simulation.
     */
    public function update(Request $request, string $slug): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $simulation = Simulation::where('user_id', $user->id)
            ->where('slug', $slug)
            ->firstOrFail();

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:5000',
            'category' => 'required|string|max:100',
            'subcategory' => 'nullable|string|max:100',
            'simulation_zip' => 'nullable|file|mimes:zip|max:51200',
            'thumbnail' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'tags' => 'nullable|string|max:500',
            'is_published' => 'nullable|boolean',
            'changelog' => 'nullable|string|max:1000',
        ]);

        $data = [
            'title' => $validated['title'],
            'description' => $validated['description'] ?? '',
            'category' => $validated['category'],
            'subcategory' => $validated['subcategory'] ?? null,
            'is_published' => $request->boolean('is_published', false),
        ];

        // Handle new zip upload
        if ($request->hasFile('simulation_zip')) {
            $zipFile = $request->file('simulation_zip');
            $newSlug = Str::slug($validated['title']);
            $extractPath = 'simulations/'.$user->id.'/'.$newSlug;

            $zipFile->storeAs('simulations/'.$user->id, $newSlug.'.zip', 'public');

            $fullExtractPath = Storage::disk('public')->path($extractPath);
            $zip = new \ZipArchive;
            if ($zip->open(Storage::disk('public')->path('simulations/'.$user->id.'/'.$newSlug.'.zip')) === true) {
                $zip->extractTo($fullExtractPath);
                $zip->close();
            }

            $manifestPath = $fullExtractPath.'/manifest.json';
            $entryPoint = 'index.html';
            if (file_exists($manifestPath)) {
                $manifest = json_decode(file_get_contents($manifestPath), true);
                $entryPoint = $manifest['entryPoint'] ?? 'index.html';
            }

            // Save old version before updating
            SimulationVersion::create([
                'simulation_id' => $simulation->id,
                'version' => $simulation->version ?? '1.0.0',
                'zip_path' => $simulation->zip_path,
                'changelog' => $validated['changelog'] ?? 'Versi sebelum update',
            ]);

            $data['zip_path'] = 'simulations/'.$user->id.'/'.$newSlug.'.zip';
            $data['extract_path'] = $extractPath;
            $data['entry_point'] = $entryPoint;
            $data['version'] = $this->bumpVersion($simulation->version ?? '1.0.0');
        }

        // Handle thumbnail
        $shouldResize = false;
        if ($request->hasFile('thumbnail')) {
            $data['thumbnail'] = $request->file('thumbnail')->store('thumbnails', 'public');
            $shouldResize = true;
        }

        // Set published_at if publishing for the first time
        if ($request->boolean('is_published') && ! $simulation->is_published) {
            $data['published_at'] = now();
        }

        $simulation->update($data);

        // Dispatch async thumbnail resize if new thumbnail uploaded
        if ($shouldResize) {
            ResizeThumbnailJob::dispatch($simulation->id);
        }

        // Sync tags async
        $tagString = $request->input('tags');
        if (filled($tagString)) {
            ProcessTagsJob::dispatch($simulation->id, $tagString);
        }

        return redirect()->route('studio.simulations')
            ->with('success', 'Simulasi berhasil diupdate.');
    }

    /**
     * Delete a simulation.
     */
    public function destroy(string $slug): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $simulation = Simulation::where('user_id', $user->id)
            ->where('slug', $slug)
            ->firstOrFail();

        // Delete files
        if ($simulation->zip_path) {
            Storage::disk('public')->delete($simulation->zip_path);
        }
        if ($simulation->extract_path) {
            $path = Storage::disk('public')->path($simulation->extract_path);
            if (is_dir($path)) {
                $this->deleteDirectory($path);
            }
        }

        $simulation->delete();

        return redirect()->route('studio.simulations')
            ->with('success', 'Simulasi berhasil dihapus.');
    }

    /**
     * Show version history for a simulation.
     */
    public function versions(string $slug): View
    {
        /** @var User $user */
        $user = Auth::user();
        $simulation = Simulation::where('user_id', $user->id)
            ->where('slug', $slug)
            ->firstOrFail();

        $versions = SimulationVersion::where('simulation_id', $simulation->id)
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('studio.versions', compact('simulation', 'versions'));
    }

    /**
     * Download a specific version's ZIP file.
     */
    /**
     * Download a specific version's ZIP file.
     */
    public function downloadVersion(string $slug, int $versionId)
    {
        /** @var User $user */
        $user = Auth::user();
        $simulation = Simulation::where('user_id', $user->id)
            ->where('slug', $slug)
            ->firstOrFail();

        $version = SimulationVersion::where('id', $versionId)
            ->where('simulation_id', $simulation->id)
            ->firstOrFail();

        if (! $version->zip_path || ! Storage::disk('public')->exists($version->zip_path)) {
            abort(404, 'File ZIP versi ini tidak ditemukan.');
        }

        return Storage::disk('public')->download(
            $version->zip_path,
            $simulation->slug.'-v'.$version->version.'.zip'
        );
    }

    /**
     * Store a new version of a simulation (upload new ZIP without full edit).
     */
    public function storeVersion(Request $request, string $slug): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $simulation = Simulation::where('user_id', $user->id)
            ->where('slug', $slug)
            ->firstOrFail();

        $validated = $request->validate([
            'simulation_zip' => 'required|file|mimes:zip|max:51200',
            'changelog' => 'nullable|string|max:1000',
        ]);

        // Save current version to version history
        SimulationVersion::create([
            'simulation_id' => $simulation->id,
            'version' => $simulation->version ?? '1.0.0',
            'zip_path' => $simulation->zip_path,
            'changelog' => $validated['changelog'] ?? 'Versi sebelum update',
        ]);

        // Upload new ZIP
        $zipFile = $request->file('simulation_zip');
        $newSlug = Str::slug($simulation->title);
        $extractPath = 'simulations/'.$user->id.'/'.$newSlug;

        $zipFile->storeAs('simulations/'.$user->id, $newSlug.'.zip', 'public');

        $fullExtractPath = Storage::disk('public')->path($extractPath);
        $zip = new \ZipArchive;
        if ($zip->open(Storage::disk('public')->path('simulations/'.$user->id.'/'.$newSlug.'.zip')) === true) {
            $zip->extractTo($fullExtractPath);
            $zip->close();
        }

        // Read manifest
        $manifestPath = $fullExtractPath.'/manifest.json';
        $entryPoint = 'index.html';
        if (file_exists($manifestPath)) {
            $manifest = json_decode(file_get_contents($manifestPath), true);
            $entryPoint = $manifest['entryPoint'] ?? 'index.html';
        }

        // Bump version
        $newVersion = $this->bumpVersion($simulation->version ?? '1.0.0');

        $simulation->update([
            'zip_path' => 'simulations/'.$user->id.'/'.$newSlug.'.zip',
            'extract_path' => $extractPath,
            'entry_point' => $entryPoint,
            'version' => $newVersion,
        ]);

        // Run security scan
        $security = app(SecurityService::class);
        $zipFullPath = Storage::disk('public')->path('simulations/'.$user->id.'/'.$newSlug.'.zip');
        $security->autoScan($simulation, $zipFullPath);

        return redirect()->route('studio.simulations.versions', $slug)
            ->with('success', "Versi baru {$newVersion} berhasil diupload.");
    }

    /**
     * Show analytics for a specific simulation.
     */
    public function analytics(string $slug): View
    {
        /** @var User $user */
        $user = Auth::user();
        $simulation = Simulation::where('user_id', $user->id)
            ->where('slug', $slug)
            ->firstOrFail();

        // Last 30 days analytics
        $dailyAnalytics = SimulationAnalytic::where('simulation_id', $simulation->id)
            ->where('date', '>=', now()->subDays(30))
            ->orderBy('date')
            ->get();

        // Reaction breakdown
        $reactions = Reaction::where('simulation_id', $simulation->id)
            ->select('type', DB::raw('count(*) as count'))
            ->groupBy('type')
            ->get();

        // Rating distribution
        $ratingDistribution = Rating::whereIn('simulation_id', [$simulation->id])
            ->selectRaw('rating, count(*) as count')
            ->groupBy('rating')
            ->pluck('count', 'rating')
            ->toArray();
        // Pastikan semua level ada (1-5)
        for ($i = 1; $i <= 5; $i++) {
            if (! isset($ratingDistribution[$i])) {
                $ratingDistribution[$i] = 0;
            }
        }
        $ratingTotal = array_sum($ratingDistribution);

        // Completion Rate & Session Duration
        $totalPlays = $dailyAnalytics->sum('plays');
        $totalCompletions = $dailyAnalytics->sum('completions');
        $completionRate = $totalPlays > 0 ? round(($totalCompletions / $totalPlays) * 100, 1) : 0;
        $avgSessionDuration = $totalPlays > 0
            ? round($dailyAnalytics->sum('avg_duration_seconds') / max($dailyAnalytics->where('avg_duration_seconds', '>', 0)->count(), 1))
            : 0;

        // Traffic sources (last 30 days)
        $trafficSources = TrafficSource::where('simulation_id', $simulation->id)
            ->where('date', '>=', now()->subDays(30))
            ->select('source', DB::raw('sum(count) as total'))
            ->groupBy('source')
            ->orderByDesc('total')
            ->get();

        return view('studio.analytics', compact(
            'simulation',
            'dailyAnalytics',
            'reactions',
            'ratingDistribution',
            'ratingTotal',
            'completionRate',
            'avgSessionDuration',
            'trafficSources',
            'totalPlays',
            'totalCompletions',
        ));
    }

    // ========== Comments Moderation ==========

    /**
     * List all comments on creator's simulations with filters.
     */
    public function comments(Request $request): View
    {
        /** @var User $user */
        $user = Auth::user();
        $filter = $request->input('filter', 'all');

        $simIds = Simulation::where('user_id', $user->id)->pluck('id');
        $query = Comment::whereIn('simulation_id', $simIds)->with('user', 'simulation');

        if ($filter === 'replied') {
            $query->has('replies');
        } elseif ($filter === 'unreplied') {
            $query->doesntHave('replies');
        } elseif ($filter === 'reported') {
            $query->where('is_reported', true);
        } elseif ($filter === 'pinned') {
            $query->where('is_pinned', true);
        }

        $comments = $query->orderByDesc('created_at')->paginate(20)->withQueryString();

        return view('studio.comments', compact('comments', 'filter'));
    }

    /**
     * Reply to a comment from Studio.
     */
    public function replyComment(Request $request, int $commentId): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $parentComment = Comment::findOrFail($commentId);

        // Verify the comment belongs to creator's simulation
        $simulation = Simulation::where('user_id', $user->id)
            ->where('id', $parentComment->simulation_id)
            ->firstOrFail();

        $validated = $request->validate([
            'body' => 'required|string|max:2000',
        ]);

        $reply = Comment::create([
            'user_id' => $user->id,
            'simulation_id' => $simulation->id,
            'parent_id' => $parentComment->id,
            'body' => $validated['body'],
        ]);

        // Notify the original commenter
        if ($parentComment->user_id !== $user->id) {
            Notification::create([
                'user_id' => $parentComment->user_id,
                'type' => 'comment_reply',
                'title' => 'Balasan dari Kreator',
                'body' => $user->name.' membalas komentar Anda di '.$simulation->title,
                'data' => [
                    'simulation_slug' => $simulation->slug,
                    'comment_id' => $reply->id,
                    'url' => route('simulations.show', $simulation->slug).'#comment-'.$reply->id,
                ],
            ]);
        }

        return redirect()->route('studio.comments')
            ->with('success', 'Balasan berhasil dikirim.');
    }

    /**
     * Toggle pin/unpin a comment.
     */
    public function togglePinComment(int $commentId): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $comment = Comment::findOrFail($commentId);

        // Verify ownership
        Simulation::where('user_id', $user->id)
            ->where('id', $comment->simulation_id)
            ->firstOrFail();

        $comment->update(['is_pinned' => ! $comment->is_pinned]);

        return redirect()->route('studio.comments')
            ->with('success', $comment->is_pinned ? 'Komentar disematkan.' : 'Komentar dilepas dari sematan.');
    }

    /**
     * Delete a comment from Studio.
     */
    public function destroyComment(int $commentId): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $comment = Comment::findOrFail($commentId);

        // Verify ownership
        Simulation::where('user_id', $user->id)
            ->where('id', $comment->simulation_id)
            ->firstOrFail();

        $comment->delete();

        return redirect()->route('studio.comments')
            ->with('success', 'Komentar berhasil dihapus.');
    }

    // ========== Followers ==========

    /**
     * List all followers of the creator.
     */
    public function followers(): View
    {
        /** @var User $user */
        $user = Auth::user();

        $followers = Follow::where('followable_id', $user->id)
            ->where('followable_type', User::class)
            ->with('follower')
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('studio.followers', compact('followers'));
    }

    /**
     * Show the broadcast message form.
     */
    public function showBroadcastForm(): View
    {
        /** @var User $user */
        $user = Auth::user();

        $followerCount = Follow::where('followable_id', $user->id)
            ->where('followable_type', User::class)
            ->count();

        // Check rate limit — max 1 broadcast per hour
        $rateLimitKey = 'broadcast:'.$user->id;
        $isRateLimited = RateLimiter::tooManyAttempts($rateLimitKey, 1);
        $retryAfter = $isRateLimited ? RateLimiter::availableIn($rateLimitKey) : 0;

        return view('studio.broadcast', compact('user', 'followerCount', 'isRateLimited', 'retryAfter'));
    }

    /**
     * Send a broadcast message to all followers.
     */
    public function sendBroadcast(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $followerCount = Follow::where('followable_id', $user->id)
            ->where('followable_type', User::class)
            ->count();

        if ($followerCount === 0) {
            return redirect()->route('studio.followers.broadcast')
                ->with('error', 'Anda belum memiliki followers.');
        }

        // Rate limit: max 1 broadcast per hour
        $rateLimitKey = 'broadcast:'.$user->id;

        if (RateLimiter::tooManyAttempts($rateLimitKey, 1)) {
            $retryAfter = RateLimiter::availableIn($rateLimitKey);

            return redirect()->route('studio.followers.broadcast')
                ->with('error', "Anda baru bisa mengirim broadcast lagi dalam {$retryAfter} detik.");
        }

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ]);

        RateLimiter::hit($rateLimitKey, 3600);

        // Dispatch async job to send broadcast to all followers
        SendBroadcastJob::dispatch($user->id, $validated['message']);

        return redirect()->route('studio.followers.broadcast')
            ->with('success', "Pesan broadcast berhasil dikirim ke {$followerCount} followers! Pesan akan dikirim secara async.");
    }

    // ========== Settings ==========

    /**
     * Show studio settings form.
     */
    public function settings(): View
    {
        /** @var User $user */
        $user = Auth::user();
        $user->loadCount('simulations');

        return view('studio.settings', compact('user'));
    }

    /**
     * Update studio settings (creator profile).
     */
    public function updateSettings(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'bio' => 'nullable|string|max:1000',
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $data = [
            'name' => $validated['name'],
            'bio' => $validated['bio'] ?? null,
        ];

        if ($request->hasFile('avatar')) {
            $data['avatar'] = $request->file('avatar')->store('avatars', 'public');
        }

        $user->update($data);

        return redirect()->route('studio.settings')
            ->with('success', 'Pengaturan berhasil diupdate.');
    }

    // ========== Creator Ads (Monetisasi) ==========

    /**
     * Show ad settings for a simulation.
     */
    public function showAdSettings(string $slug): View
    {
        $simulation = Simulation::where('slug', $slug)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        $creatorAds = CreatorAd::where('simulation_id', $simulation->id)
            ->with('reviewer')
            ->latest()
            ->get();

        /** @var User $user */
        $user = Auth::user();
        $reputation = CreatorReputation::where('user_id', $user->id)->first();
        $revenueService = app(AdRevenueService::class);
        $revenueTiers = $revenueService->getTiers();

        return view('studio.ads', compact('simulation', 'creatorAds', 'reputation', 'revenueTiers'));
    }

    /**
     * Store a new creator ad for a simulation.
     */
    public function storeAd(Request $request, string $slug): RedirectResponse
    {
        $simulation = Simulation::where('slug', $slug)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        /** @var User $user */
        $user = Auth::user();

        // Check if creator is suspended
        $reputation = CreatorReputation::where('user_id', $user->id)->first();
        if ($reputation && app(CreatorReputationService::class)->isSuspended($user)) {
            return back()->withErrors(['error' => 'Akun Anda ditangguhkan karena reputasi rendah.']);
        }

        // Check reputation threshold for manual review
        $requiresManualReview = $reputation && app(CreatorReputationService::class)->requiresManualReview($user);

        $validated = $request->validate([
            'provider' => 'required|in:adsense,mediavine,adthrive,custom',
            'publisher_id' => 'required|string|max:100',
            'ad_type' => 'required|in:banner,native,code_snippet',
            'title' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:500',
            'image_url' => 'nullable|url|max:500',
            'target_url' => 'nullable|url|max:500',
            'code_snippet' => 'nullable|string|max:5000',
        ]);

        $adConfig = [
            'type' => $validated['ad_type'],
            'title' => $validated['title'] ?? null,
            'description' => $validated['description'] ?? null,
            'image_url' => $validated['image_url'] ?? null,
            'target_url' => $validated['target_url'] ?? null,
        ];

        // Determine review status based on reputation
        $reviewStatus = $requiresManualReview ? 'pending_review' : 'auto_approved';

        CreatorAd::create([
            'simulation_id' => $simulation->id,
            'user_id' => Auth::id(),
            'provider' => $validated['provider'],
            'publisher_id' => $validated['publisher_id'],
            'ad_config' => $adConfig,
            'code_snippet' => $validated['code_snippet'] ?? null,
            'review_status' => $reviewStatus,
        ]);

        return redirect()->route('studio.simulations.ads', $slug)
            ->with('success', 'Iklan berhasil diajukan. '.($requiresManualReview ? 'Menunggu review admin.' : 'Iklan telah disetujui otomatis.'));
    }

    /**
     * Remove a creator ad.
     */
    public function destroyAd(string $slug, int $creatorAd): RedirectResponse
    {
        $simulation = Simulation::where('slug', $slug)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        CreatorAd::where('id', $creatorAd)
            ->where('simulation_id', $simulation->id)
            ->where('user_id', Auth::id())
            ->delete();

        return redirect()->route('studio.simulations.ads', $slug)
            ->with('success', 'Iklan berhasil dihapus.');
    }

    /**
     * Show ad revenue overview for the creator.
     */
    public function adRevenue(): View
    {
        /** @var User $user */
        $user = Auth::user();

        $reputation = CreatorReputation::where('user_id', $user->id)->first();
        $revenueService = app(AdRevenueService::class);

        $tierKey = $reputation?->revenue_tier ?? 'basic';
        $tier = $revenueService->getRevenueShare($tierKey);

        // Total earnings estimate (simplified)
        $totalImpressions = CreatorAd::where('user_id', $user->id)
            ->where('review_status', 'approved')
            ->sum('impressions');

        // Bug fix: pass $user->id (int), not $reputation (CreatorReputation model).
        // calculateEstimatedRevenue() returns an array — extract creator_revenue for the view.
        $earningsData = $revenueService->calculateEstimatedRevenue($user->id);
        $totalEarnings = $earningsData['creator_revenue'] ?? 0;

        $tiers = $revenueService->getTiers();

        return view('studio.revenue', compact('reputation', 'tier', 'totalImpressions', 'totalEarnings', 'tiers'));
    }

    /**
     * Show detailed revenue breakdown per simulation.
     */
    public function revenueDetail(): View
    {
        /** @var User $user */
        $user = Auth::user();

        $revenueService = app(PlayRevenueService::class);
        $breakdown = $revenueService->getRevenueBreakdown($user);
        $dailyRevenue = $revenueService->getDailyRevenue($user, 30);

        return view('studio.revenue-detail', compact('breakdown', 'dailyRevenue'));
    }

    // ========== Marketplace Listing ==========

    /**
     * Show marketplace listing settings for a simulation.
     */
    public function marketplaceSettings(string $slug): View
    {
        /** @var User $user */
        $user = Auth::user();
        $simulation = Simulation::where('slug', $slug)
            ->where('user_id', $user->id)
            ->firstOrFail();

        $listing = MarketplaceListing::where('simulation_id', $simulation->id)
            ->where('user_id', $user->id)
            ->first();

        return view('studio.marketplace-settings', compact('simulation', 'listing'));
    }

    /**
     * Create or update a marketplace listing for a simulation.
     */
    public function storeMarketplaceListing(Request $request, string $slug): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $simulation = Simulation::where('slug', $slug)
            ->where('user_id', $user->id)
            ->firstOrFail();

        $validated = $request->validate([
            'price' => 'required|numeric|min:1000|max:100000000',
            'currency' => 'required|in:IDR,USD',
            'license_type' => 'required|in:single,institutional,subscription',
            'demo_available' => 'boolean',
            'demo_limit_minutes' => 'nullable|integer|min:0|max:60',
            'is_active' => 'boolean',
        ]);

        $validated['simulation_id'] = $simulation->id;
        $validated['user_id'] = $user->id;
        $validated['total_sales'] = 0;
        $validated['total_revenue'] = 0;
        $validated['demo_available'] = $validated['demo_available'] ?? false;
        $validated['demo_limit_minutes'] = $validated['demo_limit_minutes'] ?? 0;
        $validated['is_active'] = $validated['is_active'] ?? true;

        MarketplaceListing::updateOrCreate(
            ['simulation_id' => $simulation->id, 'user_id' => $user->id],
            $validated
        );

        return redirect()->route('studio.simulations.marketplace', $slug)
            ->with('success', 'Pengaturan marketplace berhasil disimpan.');
    }

    /**
     * Update an existing marketplace listing.
     */
    public function updateMarketplaceListing(Request $request, string $slug): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $simulation = Simulation::where('slug', $slug)
            ->where('user_id', $user->id)
            ->firstOrFail();

        $listing = MarketplaceListing::where('simulation_id', $simulation->id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        $validated = $request->validate([
            'price' => 'required|numeric|min:1000|max:100000000',
            'currency' => 'required|in:IDR,USD',
            'license_type' => 'required|in:single,institutional,subscription',
            'demo_available' => 'boolean',
            'demo_limit_minutes' => 'nullable|integer|min:0|max:60',
            'is_active' => 'boolean',
        ]);

        $validated['demo_available'] = $validated['demo_available'] ?? false;
        $validated['demo_limit_minutes'] = $validated['demo_limit_minutes'] ?? 0;
        $validated['is_active'] = $validated['is_active'] ?? true;

        $listing->update($validated);

        return redirect()->route('studio.simulations.marketplace', $slug)
            ->with('success', 'Pengaturan marketplace berhasil diperbarui.');
    }

    /**
     * Remove a simulation from the marketplace.
     */
    public function removeFromMarketplace(string $slug): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $simulation = Simulation::where('slug', $slug)
            ->where('user_id', $user->id)
            ->firstOrFail();

        MarketplaceListing::where('simulation_id', $simulation->id)
            ->where('user_id', $user->id)
            ->delete();

        return redirect()->route('studio.simulations.marketplace', $slug)
            ->with('success', 'Simulasi berhasil dihapus dari marketplace.');
    }

    // ========== Helper Methods ==========

    /**
     * Bump version number (patch version).
     */
    private function bumpVersion(string $version): string
    {
        $parts = explode('.', $version);
        $parts[2] = ($parts[2] ?? 0) + 1;

        return implode('.', $parts);
    }

    /**
     * Recursively delete a directory.
     */
    private function deleteDirectory(string $path): void
    {
        if (! is_dir($path)) {
            return;
        }

        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($path, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($items as $item) {
            $item->isDir() ? rmdir($item->getRealPath()) : unlink($item->getRealPath());
        }

        rmdir($path);
    }
}
