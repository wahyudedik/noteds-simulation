<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmailVerificationLog;
use App\Models\User;
use App\Services\EmailVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(protected EmailVerificationService $emailVerificationService) {}

    /**
     * Display a listing of users.
     */
    public function index(Request $request): View
    {
        session(['badge_last_seen_users' => now()]);

        $query = User::withCount('simulations');

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->input('role'));
        }

        if ($request->filled('status')) {
            $status = $request->input('status');

            if ($status === 'active') {
                $query->active();
            } elseif ($status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        $users = $query->latest()->paginate(20)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    /**
     * Display the specified user.
     */
    public function show(User $user): View
    {
        $user->load([
            'simulations' => function ($q) {
                $q->latest()->take(10);
            },
            'badges',
            'emailVerificationLogs' => function ($q) {
                $q->with('admin')->latest()->take(10);
            },
        ]);

        $stats = [
            'simulations' => $user->simulations()->count(),
            'published' => $user->simulations()->where('is_published', true)->count(),
            'total_views' => $user->simulations()->sum('view_count'),
            'total_plays' => $user->simulations()->sum('play_count'),
            'comments' => $user->comments()->count(),
            'followers' => $user->followers()->count(),
        ];

        return view('admin.users.show', compact('user', 'stats'));
    }

    /**
     * Update user role (AJAX-friendly).
     */
    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'role' => 'required|in:user,creator,admin,superadmin',
        ]);

        /** @var User $currentUser */
        $currentUser = Auth::user();

        // Prevent non-superadmin from assigning superadmin role
        if ($validated['role'] === 'superadmin' && ! $currentUser->isSuperAdmin()) {
            return redirect()->back()->with('error', 'Hanya superadmin yang dapat menetapkan role superadmin.');
        }

        $user->update(['role' => $validated['role']]);

        return redirect()->route('admin.users.show', $user)
            ->with('success', "Role pengguna berhasil diubah menjadi {$validated['role']}.");
    }

    /**
     * Approve user as creator.
     */
    public function approveCreator(User $user): RedirectResponse
    {
        if (in_array($user->role, ['superadmin', 'admin', 'creator'])) {
            return redirect()->back()->with('error', 'Pengguna ini sudah memiliki role creator atau lebih tinggi.');
        }

        $user->update(['role' => 'creator']);

        return redirect()->route('admin.users.show', $user)
            ->with('success', "Pengguna {$user->name} berhasil disetujui sebagai creator.");
    }

    /**
     * Deactivate user account.
     *
     * Account state is tracked exclusively through `is_active` and
     * `deactivated_at`. Email verification (`email_verified_at`) is a separate
     * concern and is intentionally left untouched — the previous behaviour of
     * nulling it has been replaced now that the dedicated flag exists.
     */
    public function deactivate(User $user): RedirectResponse
    {
        if ($user->id === Auth::id()) {
            return redirect()->back()->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }

        if (! $user->isActive()) {
            return redirect()->back()->with('error', "Akun pengguna {$user->name} sudah dalam keadaan nonaktif.");
        }

        $user->update([
            'is_active' => false,
            'deactivated_at' => now(),
        ]);

        /** @var User $admin */
        $admin = Auth::user();

        $this->emailVerificationService->logAccountStatusChange(
            user: $user,
            admin: $admin,
            action: EmailVerificationLog::ACTION_ACCOUNT_DEACTIVATED,
        );

        return redirect()->route('admin.users.show', $user)
            ->with('success', "Akun pengguna {$user->name} berhasil dinonaktifkan.");
    }

    /**
     * Reactivate a previously deactivated user account.
     */
    public function activate(Request $request, User $user): RedirectResponse
    {
        if ($user->isActive()) {
            return redirect()->back()->with('error', "Akun pengguna {$user->name} sudah dalam keadaan aktif.");
        }

        $user->update([
            'is_active' => true,
            'deactivated_at' => null,
        ]);

        /** @var User $admin */
        $admin = $request->user();

        $this->emailVerificationService->logAccountStatusChange(
            user: $user,
            admin: $admin,
            action: EmailVerificationLog::ACTION_ACCOUNT_ACTIVATED,
        );

        return redirect()->route('admin.users.show', $user)
            ->with('success', "Akun pengguna {$user->name} berhasil diaktifkan kembali.");
    }

    /**
     * Verify creator account.
     */
    public function verifyCreator(Request $request, User $user): RedirectResponse
    {
        if (! $user->isCreator()) {
            return redirect()->back()->with('error', 'Pengguna ini bukan creator.');
        }

        if ($user->verified_at !== null) {
            return redirect()->back()->with('error', 'Pengguna ini sudah terverifikasi.');
        }

        $notes = $request->input('verification_notes');
        $user->update([
            'verified_at' => now(),
            'verification_notes' => $notes,
        ]);

        return redirect()->route('admin.users.show', $user)
            ->with('success', "Creator {$user->name} berhasil diverifikasi.");
    }

    /**
     * Revoke creator verification.
     */
    public function revokeVerification(User $user): RedirectResponse
    {
        if ($user->verified_at === null) {
            return redirect()->back()->with('error', 'Pengguna ini belum terverifikasi.');
        }

        $user->update([
            'verified_at' => null,
            'verification_notes' => null,
        ]);

        return redirect()->route('admin.users.show', $user)
            ->with('success', "Verifikasi creator {$user->name} berhasil dicabut.");
    }

    /**
     * Manually verify a user's email address.
     *
     * This only touches the email verification state (`email_verified_at`); it
     * never modifies creator verification fields (`verified_at`,
     * `verification_notes`) nor the account lifecycle state (`is_active`,
     * `deactivated_at`). Verifying the email of a deactivated user does NOT
     * reactivate that account. Admins may not verify their own account to
     * prevent bypassing their own verification flow.
     */
    public function verifyEmail(Request $request, User $user): RedirectResponse
    {
        if ($user->email === null || $user->email === '') {
            return redirect()->back()->with('error', 'Pengguna ini tidak memiliki alamat email yang dapat diverifikasi.');
        }

        if ($user->id === $request->user()->id) {
            return redirect()->back()->with('error', 'Anda tidak dapat memverifikasi email akun sendiri.');
        }

        if ($user->hasVerifiedEmail()) {
            return redirect()->back()->with('error', 'Email pengguna sudah terverifikasi.');
        }

        $this->emailVerificationService->verifyManually($user, $request->user());

        return redirect()->route('admin.users.show', $user)
            ->with('success', 'Email pengguna berhasil diverifikasi secara manual.');
    }

    /**
     * Delete user account.
     */
    public function destroy(User $user): RedirectResponse
    {
        if ($user->id === Auth::id()) {
            return redirect()->back()->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }

        if ($user->isAdmin()) {
            return redirect()->back()->with('error', 'Tidak dapat menghapus akun admin.');
        }

        $user->delete();

        return redirect()->route('admin.users.index')
            ->with('success', 'Pengguna berhasil dihapus.');
    }
}
