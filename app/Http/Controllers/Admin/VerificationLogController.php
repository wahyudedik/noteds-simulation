<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmailVerificationLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class VerificationLogController extends Controller
{
    /**
     * Supported audit action identifiers.
     *
     * @var list<string>
     */
    protected const ACTIONS = [
        EmailVerificationLog::ACTION_EMAIL_VERIFIED,
        EmailVerificationLog::ACTION_EMAIL_REVOKED,
        EmailVerificationLog::ACTION_ACCOUNT_DEACTIVATED,
        EmailVerificationLog::ACTION_ACCOUNT_ACTIVATED,
    ];

    /**
     * Supported audit source identifiers.
     *
     * @var list<string>
     */
    protected const SOURCES = [
        'admin_manual',
        'self',
        'oauth',
    ];

    /**
     * Display a paginated audit trail of verification and account status changes.
     */
    public function index(Request $request): View
    {
        $filters = $this->validatedFilters($request);

        $logs = $this->buildQuery($filters)->paginate(25)->withQueryString();

        return view('admin.verification-logs.index', [
            'logs' => $logs,
            'filters' => $filters,
            'actions' => $this->actionLabels(),
            'admins' => $this->adminOptions(),
            'stats' => $this->actionStats(),
        ]);
    }

    /**
     * Build the filtered audit trail query.
     *
     * @param  array<string, string|null>  $filters
     * @return Builder<EmailVerificationLog>
     */
    protected function buildQuery(array $filters): Builder
    {
        $search = $filters['q'] ?? null;

        return EmailVerificationLog::query()
            ->with(['user:id,name,email,username', 'admin:id,name'])
            ->when($filters['action'] ?? null, fn ($query, $action) => $query->where('action', $action))
            ->when($filters['admin_id'] ?? null, fn ($query, $adminId) => $query->where('admin_id', $adminId))
            ->when($filters['source'] ?? null, fn ($query, $source) => $query->where('source', $source))
            ->when($search, function ($query, $term) {
                $query->where(function ($inner) use ($term) {
                    $inner->where('email', 'like', "%{$term}%")
                        ->orWhereHas('user', function ($userQuery) use ($term) {
                            $userQuery->where('name', 'like', "%{$term}%")
                                ->orWhere('email', 'like', "%{$term}%");
                        });
                });
            })
            ->when($filters['from'] ?? null, fn ($query, $from) => $query->whereDate('created_at', '>=', $from))
            ->when($filters['to'] ?? null, fn ($query, $to) => $query->whereDate('created_at', '<=', $to))
            ->latest('created_at')
            ->latest('id');
    }

    /**
     * Aggregate the audit entry count per action identifier.
     *
     * @return array<string, int>
     */
    protected function actionStats(): array
    {
        $totals = EmailVerificationLog::query()
            ->selectRaw('action, count(*) as total')
            ->groupBy('action')
            ->pluck('total', 'action');

        $stats = [];

        foreach (self::ACTIONS as $action) {
            $stats[$action] = (int) ($totals[$action] ?? 0);
        }

        return $stats;
    }

    /**
     * Human readable labels for every supported action.
     *
     * @return array<string, string>
     */
    protected function actionLabels(): array
    {
        return [
            EmailVerificationLog::ACTION_EMAIL_VERIFIED => 'Email Diverifikasi',
            EmailVerificationLog::ACTION_EMAIL_REVOKED => 'Verifikasi Dicabut',
            EmailVerificationLog::ACTION_ACCOUNT_DEACTIVATED => 'Akun Dinonaktifkan',
            EmailVerificationLog::ACTION_ACCOUNT_ACTIVATED => 'Akun Diaktifkan',
        ];
    }

    /**
     * Administrator options usable as an `admin_id` filter.
     *
     * @return Collection<int, User>
     */
    protected function adminOptions(): Collection
    {
        return User::query()
            ->whereIn('role', ['admin', 'superadmin'])
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /**
     * Validate every filter independently, discarding invalid values so a
     * malformed query string never breaks the audit trail page.
     *
     * @return array<string, string|null>
     */
    protected function validatedFilters(Request $request): array
    {
        $rules = [
            'action' => ['nullable', 'string', 'in:'.implode(',', self::ACTIONS)],
            'admin_id' => ['nullable', 'integer', 'exists:users,id'],
            'source' => ['nullable', 'string', 'in:'.implode(',', self::SOURCES)],
            'q' => ['nullable', 'string', 'max:255'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ];

        $filters = [];

        foreach ($rules as $key => $fieldRules) {
            $value = $this->clean($request->input($key));

            if ($value === null) {
                $filters[$key] = null;

                continue;
            }

            $passes = Validator::make(
                [$key => $value],
                [$key => $fieldRules],
            )->passes();

            $filters[$key] = $passes ? $value : null;
        }

        return $filters;
    }

    /**
     * Normalise a single filter value.
     */
    protected function clean(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
