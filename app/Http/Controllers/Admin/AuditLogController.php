<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AuditLogController extends Controller
{
    /** Mga target_table ng v0.1. */
    private const TARGET_TABLES = ['users', 'clergies', 'albums', 'galleries', 'chapel_areas', 'chapels'];

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', AuditLog::class);

        $filters = $this->filters($request);
        $query = AuditLog::query();

        if ($filters['q'] !== '') {
            // Naka-escape ang LIKE wildcards ng input; naka-binding ang value.
            $like = '%'.addcslashes($filters['q'], '\\%_').'%';

            $query->where(function (Builder $where) use ($like): void {
                $where->where('email_address', 'like', $like)
                    ->orWhere('action', 'like', $like)
                    ->orWhere('ip_address', 'like', $like);
            });
        }

        // Range comparison (hindi whereDate) para magamit ang index sa logged_at.
        if ($filters['date_from'] !== '') {
            $query->where('logged_at', '>=', $filters['date_from'].' 00:00:00');
        }

        if ($filters['date_to'] !== '') {
            $query->where('logged_at', '<=', $filters['date_to'].' 23:59:59');
        }

        if ($filters['target_table'] !== '') {
            $query->where('target_table', $filters['target_table']);
        }

        $logs = $query
            ->orderByDesc('logged_at')
            ->orderByDesc('id') // tie-breaker para sa magkaparehong oras
            ->paginate((int) config('parish.per_page.audit_logs'))
            ->withQueryString();

        // Live search: table fragment lang ang ibabalik (walang reload).
        if ($request->ajax()) {
            return view('admin.audit_logs._results', ['logs' => $logs]);
        }

        return view('admin.audit_logs.index', [
            'logs' => $logs,
            'filters' => $filters,
            'target_tables' => self::TARGET_TABLES,
        ]);
    }

    /**
     * @return array{q: string, date_from: string, date_to: string, target_table: string}
     */
    private function filters(Request $request): array
    {
        $q = $request->query('q');
        $target_table = $request->query('target_table');

        return [
            'q' => is_string($q) ? mb_substr(trim($q), 0, 100) : '',
            'date_from' => $this->validDate($request->query('date_from')),
            'date_to' => $this->validDate($request->query('date_to')),
            'target_table' => in_array($target_table, self::TARGET_TABLES, true) ? $target_table : '',
        ];
    }

    /**
     * Totoong petsa na Y-m-d lang ang tinatanggap; '' kapag invalid.
     */
    private function validDate(mixed $value): string
    {
        if (! is_string($value) || preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/', $value, $parts) !== 1) {
            return '';
        }

        return checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]) ? $value : '';
    }
}