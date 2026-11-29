<?php

namespace App\Services;

use App\Models\Clergy;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class ClergyService
{
    public function __construct(
        private ImageUploadService $images,
        private AuditLogService $audit,
        private NotificationService $notifications,
    ) {
    }

    /**
     * Active at former, pareho. Paginate 10.
     *
     * @param array{q?: string, role?: string, year?: ?int, status?: string} $filters
     */
    public function search(array $filters): LengthAwarePaginator
    {
        $query = Clergy::query();

        $q = $filters['q'] ?? '';

        if (is_string($q) && $q !== '') {
            // Naka-escape ang LIKE wildcards ng input; naka-binding ang lahat.
            $like = '%'.addcslashes($q, '\\%_').'%';

            $query->where(function (Builder $where) use ($like): void {
                $where->where('clergy_name', 'like', $like)
                    ->orWhere('clergy_role', 'like', $like)
                    ->orWhere('birthdate', 'like', $like)
                    ->orWhere('sacerdotal_date', 'like', $like)
                    ->orWhereRaw("DATE_FORMAT(birthdate, '%b %e, %Y') like ?", [$like])
                    ->orWhereRaw("DATE_FORMAT(sacerdotal_date, '%b %e, %Y') like ?", [$like]);
            });
        }

        $role = $filters['role'] ?? '';

        if (is_string($role) && $role !== '') {
            $query->where('clergy_role', $role);
        }

        $year = $filters['year'] ?? null;

        if (is_int($year)) {
            $query->whereYear('start_at', $year);
        }

        $status = $filters['status'] ?? '';

        if (in_array($status, ['active', 'former'], true)) {
            $query->where('status', $status);
        }

        return $query
            ->orderByDesc('id')
            ->paginate((int) config('parish.per_page.clergies'))
            ->withQueryString();
    }

    /**
     * Mga pagpipilian sa filter dropdown.
     *
     * @return array{roles: Collection, years: Collection}
     */
    public function filterOptions(): array
    {
        return [
            'roles' => Clergy::query()
                ->whereNotNull('clergy_role')
                ->distinct()
                ->orderBy('clergy_role')
                ->pluck('clergy_role'),
            'years' => Clergy::query()
                ->selectRaw('YEAR(start_at) as year')
                ->distinct()
                ->orderByDesc('year')
                ->pluck('year'),
        ];
    }

    /**
     * Ang `end_at` at `status` ay automatic. Hindi tinatanggap ang dalawa mula sa $data.
     */
    public function create(array $data, ?UploadedFile $profile, User $user, Request $request): Clergy
    {
        $start_at = Carbon::parse($data['start_at'])->startOfDay();
        $end_at = $this->computeEndAt($start_at);
        $status = $this->resolveStatus($end_at);

        $path = $profile !== null ? $this->images->store($profile, 'clergies') : null;

        try {
            return DB::transaction(function () use ($data, $start_at, $end_at, $status, $path, $user, $request): Clergy {
                $clergy = Clergy::create([
                    'profile_image' => $path,
                    'clergy_name' => $data['clergy_name'],
                    'birthdate' => $data['birthdate'],
                    'sacerdotal_date' => $data['sacerdotal_date'] ?? null,
                    'clergy_role' => $data['clergy_role'],
                    'start_at' => $start_at->toDateString(),
                    'end_at' => $end_at->toDateString(),
                    'status' => $status,
                ]);

                if ($status === 'active') {
                    $this->notifications->markClergyServiceNoticesRead($user);
                }

                $this->audit->log($user, 'create', 'clergies', $request);

                return $clergy;
            });
        } catch (Throwable $e) {
            $this->images->delete($path);

            throw $e;
        }
    }

    /**
     * - Binago ang end_at: iyon ang gagamitin (manual).
     * - Binago lang ang start_at: recalc (start_at + 3 years).
     * - Status: laging base sa end_at.
     */
    public function update(Clergy $clergy, array $data, ?UploadedFile $profile, User $user, Request $request): Clergy
    {
        $new_path = $profile !== null ? $this->images->store($profile, 'clergies') : null;
        $old_path = null;

        try {
            $updated = DB::transaction(function () use ($clergy, $data, $new_path, $user, $request, &$old_path): Clergy {
                $locked = Clergy::query()->whereKey($clergy->getKey())->lockForUpdate()->firstOrFail();

                $new_start = Carbon::parse($data['start_at'])->startOfDay();
                $submitted_end = ! empty($data['end_at']) ? Carbon::parse($data['end_at'])->startOfDay() : null;
                $current_start = $locked->start_at->copy()->startOfDay();
                $current_end = $locked->end_at->copy()->startOfDay();

                $start_changed = ! $new_start->equalTo($current_start);
                $end_changed = $submitted_end !== null && ! $submitted_end->equalTo($current_end);

                $end_at = match (true) {
                    $end_changed => $submitted_end,
                    $start_changed => $this->computeEndAt($new_start),
                    default => $current_end,
                };

                if ($end_at->lt($new_start)) {
                    throw ValidationException::withMessages([
                        'end_at' => 'End of service cannot be earlier than start of service.',
                    ])->errorBag('clergy_update');
                }

                $attributes = [
                    'clergy_name' => $data['clergy_name'],
                    'clergy_role' => $data['clergy_role'],
                    'birthdate' => $data['birthdate'],
                    'sacerdotal_date' => $data['sacerdotal_date'] ?? null,
                    'start_at' => $new_start->toDateString(),
                    'end_at' => $end_at->toDateString(),
                    'status' => $this->resolveStatus($end_at),
                ];

                if ($new_path !== null) {
                    $old_path = $locked->profile_image;
                    $attributes['profile_image'] = $new_path;
                }

                $locked->update($attributes);

                $this->audit->log($user, 'edit', 'clergies', $request);

                return $locked;
            });
        } catch (Throwable $e) {
            $this->images->delete($new_path);

            throw $e;
        }

        // Pagkatapos lang ng successful commit buburahin ang lumang file.
        $this->images->delete($old_path);

        return $updated;
    }

    /**
     * start_at + 3 years.
     */
    public function computeEndAt(Carbon $start_at): Carbon
    {
        return $start_at->copy()->startOfDay()->addYearsNoOverflow(3);
    }

    /**
     * end_at <= today() ? 'former' : 'active'
     */
    public function resolveStatus(Carbon $end_at): string
    {
        return $end_at->copy()->startOfDay()->lte(today()) ? 'former' : 'active';
    }
}