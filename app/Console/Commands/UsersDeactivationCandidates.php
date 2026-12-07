<?php

namespace App\Console\Commands;

use App\Models\EmailVerificationLog;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;

/**
 * Scan (and optionally deactivate) accounts that were never e-mail verified but
 * show clear signs of real activity.
 *
 * Why this command exists: `email_verified_at = null` alone has three
 * indistinguishable causes (never verified, e-mail changed, deactivated by an
 * admin), which is why the migration deliberately avoids auto-backfilling it.
 * This command is the manual tool for the third cause: it lists *candidates*
 * only, and requires an explicit `--apply` flag before touching any row.
 *
 * Safety contract:
 *  - Default mode is a read-only dry run.
 *  - `email_verified_at` is never modified, in any mode.
 *  - Non-interactive: no `confirm()` prompt, safe for CI/cron usage.
 */
class UsersDeactivationCandidates extends Command
{
    /**
     * Source identifier written to the audit trail when running from the CLI.
     *
     * The `source` column is a 32 character string, so this label fits.
     */
    public const SOURCE_CLI_SCAN = 'cli_candidate_scan';

    /**
     * Evidence derived from related models: relation name => compact label.
     *
     * Each relation is counted with `withCount()` so the whole scan costs a
     * single query instead of one query per user.
     *
     * @var array<string, string>
     */
    protected const EVIDENCE_RELATIONS = [
        'playHistory' => 'play_history',
        'comments' => 'comments',
        'simulations' => 'simulations',
        'following' => 'follows',
        'favorites' => 'favorites',
        'bookmarks' => 'bookmarks',
        'ratings' => 'ratings',
        'reactions' => 'reactions',
        'forumThreads' => 'forum_threads',
        'forumReplies' => 'forum_replies',
        'pointsLog' => 'points_log',
    ];

    /**
     * The name and signature of the console command.
     */
    protected $signature = 'users:deactivation-candidates
        {--apply : Terapkan penonaktifan (default hanya dry-run)}
        {--limit=50 : Jumlah maksimum kandidat yang ditampilkan/diproses}
        {--min-evidence=1 : Jumlah bukti aktivitas minimum agar dianggap kandidat}
        {--role= : Filter berdasarkan role, mis. user/creator/admin/superadmin}
        {--json : Keluarkan hasil sebagai JSON rapi}';

    /**
     * The console command description.
     */
    protected $description = 'Pindai akun belum-terverifikasi yang masih aktif namun punya bukti aktivitas, lalu (opsional) nonaktifkan';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $limit = filter_var($this->option('limit'), FILTER_VALIDATE_INT);

        if ($limit === false || $limit < 1) {
            $this->error('Opsi --limit harus berupa angka bulat positif.');

            return self::INVALID;
        }

        $minEvidence = max(1, (int) $this->option('min-evidence'));
        $role = $this->option('role');
        $role = is_string($role) && $role !== '' ? $role : null;
        $apply = (bool) $this->option('apply');
        $asJson = (bool) $this->option('json');

        $evaluated = $this->evaluateCandidates($minEvidence, $role);

        $total = $evaluated->count();
        $selected = $evaluated->take($limit)->values();
        $truncated = $total > $selected->count();

        $deactivated = 0;

        if ($apply) {
            $deactivated = $this->deactivateCandidates($selected);
        }

        if ($asJson) {
            $this->line($this->buildJsonPayload($selected, $total, $limit, $minEvidence, $role, $apply, $deactivated));

            return self::SUCCESS;
        }

        $this->renderSummary($total, $minEvidence, $role, $apply, $deactivated);

        if ($total === 0) {
            $this->info('Tidak ada kandidat yang cocok dengan kriteria saat ini.');

            if (! $apply) {
                $this->warn('Mode DRY-RUN: belum ada perubahan data. Jalankan ulang dengan --apply untuk menerapkan penonaktifan.');
            }

            return self::SUCCESS;
        }

        $this->table(
            ['ID', 'Nama', 'Email', 'Role', 'Bukti', 'Label Bukti', 'Last Active', 'Created'],
            $selected->map(fn (array $row): array => [
                $row['user']->id,
                $row['user']->name,
                $row['user']->email,
                $row['user']->role,
                $row['evidence_count'],
                $this->compactLabels($row['labels']),
                $this->formatLastActive($row['user']->last_active_date),
                $row['user']->created_at?->format('Y-m-d H:i') ?? '-',
            ])->all(),
        );

        if ($truncated) {
            $this->warn(sprintf(
                'Output dipotong: menampilkan %d dari %d kandidat (--limit=%d). Naikkan --limit untuk melihat semuanya.',
                $selected->count(),
                $total,
                $limit,
            ));
        }

        if ($apply) {
            $this->info(sprintf('%d user dinonaktifkan.', $deactivated));
        } else {
            $this->warn('Mode DRY-RUN: belum ada perubahan data. Jalankan ulang dengan --apply untuk menerapkan penonaktifan.');
        }

        return self::SUCCESS;
    }

    /**
     * Build the candidate collection with activity evidence attached.
     *
     * Users are filtered by SQL for the cheap predicates (never verified, still
     * active, optional role) and by PHP for the evidence threshold, so the
     * `--limit` slice always applies *after* the evidence filter.
     *
     * @return Collection<int, array{user: User, labels: list<string>, evidence_count: int}>
     */
    protected function evaluateCandidates(int $minEvidence, ?string $role): Collection
    {
        $query = User::query()
            ->select([
                'id',
                'name',
                'email',
                'role',
                'verified_at',
                'google_id',
                'last_active_date',
                'streak_count',
                'created_at',
            ])
            ->whereNull('email_verified_at')
            ->where('is_active', true)
            ->withCount(array_keys(self::EVIDENCE_RELATIONS));

        if ($role !== null) {
            $query->where('role', $role);
        }

        return $query
            ->orderBy('id')
            ->get()
            ->map(fn (User $user): array => [
                'user' => $user,
                'labels' => $this->evidenceLabels($user),
            ])
            ->map(fn (array $row): array => $row + ['evidence_count' => count($row['labels'])])
            ->filter(fn (array $row): bool => $row['evidence_count'] >= $minEvidence)
            ->values();
    }

    /**
     * Collect the compact evidence labels for a single user.
     *
     * @return list<string>
     */
    protected function evidenceLabels(User $user): array
    {
        $labels = [];

        if ($user->verified_at !== null) {
            $labels[] = 'verified_creator';
        }

        if (! empty($user->google_id)) {
            $labels[] = 'google_id';
        }

        if ($user->last_active_date !== null) {
            $labels[] = 'last_active';
        }

        if ((int) $user->streak_count > 0) {
            $labels[] = 'streak:'.$user->streak_count;
        }

        foreach (self::EVIDENCE_RELATIONS as $relation => $label) {
            $count = (int) ($user->{$relation.'_count'} ?? 0);

            if ($count > 0) {
                $labels[] = $label.':'.$count;
            }
        }

        return $labels;
    }

    /**
     * Deactivate every candidate and append an audit trail entry for each one.
     *
     * Only `is_active` and `deactivated_at` are written; `email_verified_at` is
     * intentionally left untouched. The audit entry is written directly (instead
     * of via EmailVerificationService) because that service requires a non
     * nullable `User $admin` actor and a CLI run has none — `admin_id` is stored
     * as null and the origin is captured in `source`.
     *
     * @param  Collection<int, array{user: User, labels: list<string>, evidence_count: int}>  $candidates
     */
    protected function deactivateCandidates(Collection $candidates): int
    {
        $deactivated = 0;

        foreach ($candidates as $row) {
            $user = $row['user'];

            // `email_verified_at` is deliberately absent from this payload.
            $user->forceFill([
                'is_active' => false,
                'deactivated_at' => now(),
            ])->save();

            EmailVerificationLog::create([
                'user_id' => $user->id,
                'admin_id' => null,
                'action' => EmailVerificationLog::ACTION_ACCOUNT_DEACTIVATED,
                'source' => self::SOURCE_CLI_SCAN,
                'email' => $user->email,
                'notes' => 'Backfill kandidat nonaktif via users:deactivation-candidates (bukti: '.$this->compactLabels($row['labels']).')',
            ]);

            $deactivated++;
        }

        return $deactivated;
    }

    /**
     * Print the human readable header for a run.
     */
    protected function renderSummary(int $total, int $minEvidence, ?string $role, bool $apply, int $deactivated): void
    {
        $mode = $apply ? 'APPLY (data akan diubah)' : 'DRY-RUN (read-only)';

        $this->info('Pemindaian kandidat penonaktifan akun');
        $this->line('Mode           : '.$mode);
        $this->line('Filter role    : '.($role ?? 'semua'));
        $this->line('Min. bukti     : '.$minEvidence);
        $this->line('Total kandidat : '.$total);

        if ($apply) {
            $this->line('Dinonaktifkan  : '.$deactivated);
        }

        $this->newLine();
    }

    /**
     * Render the audit payload as pretty printed JSON for tooling consumption.
     *
     * @param  Collection<int, array{user: User, labels: list<string>, evidence_count: int}>  $selected
     */
    protected function buildJsonPayload(
        Collection $selected,
        int $total,
        int $limit,
        int $minEvidence,
        ?string $role,
        bool $apply,
        int $deactivated,
    ): string {
        $payload = [
            'command' => 'users:deactivation-candidates',
            'generated_at' => now()->toIso8601String(),
            'mode' => $apply ? 'apply' : 'dry-run',
            'filters' => [
                'role' => $role,
                'min_evidence' => $minEvidence,
                'limit' => $limit,
            ],
            'summary' => [
                'total_candidates' => $total,
                'listed' => $selected->count(),
                'deactivated' => $deactivated,
                'truncated' => $total > $selected->count(),
            ],
            'candidates' => $selected->map(fn (array $row): array => [
                'id' => $row['user']->id,
                'name' => $row['user']->name,
                'email' => $row['user']->email,
                'role' => $row['user']->role,
                'evidence_count' => $row['evidence_count'],
                'evidence_labels' => $row['labels'],
                'last_active_date' => $this->normalizeDate($row['user']->last_active_date),
                'created_at' => $row['user']->created_at?->toIso8601String(),
            ])->all(),
        ];

        return (string) json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Normalize a loosely typed date value into a `Y-m-d` string or null.
     */
    protected function normalizeDate(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        return (string) $value;
    }

    /**
     * Format the loosely typed `last_active_date` value for display.
     *
     * The column is not part of the model casts, so it may arrive as either a
     * date string or a Carbon instance depending on how it was written.
     */
    protected function formatLastActive(mixed $value, string $format = 'Y-m-d H:i'): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format($format);
        }

        return (string) $value;
    }

    /**
     * Join evidence labels into a single short cell value.
     *
     * @param  list<string>  $labels
     */
    protected function compactLabels(array $labels): string
    {
        if ($labels === []) {
            return '-';
        }

        $preview = array_slice($labels, 0, 4);
        $remaining = count($labels) - count($preview);

        return implode(', ', $preview).($remaining > 0 ? ' +'.$remaining : '');
    }
}
