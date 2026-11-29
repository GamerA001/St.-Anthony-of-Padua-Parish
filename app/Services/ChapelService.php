<?php

namespace App\Services;

use App\Models\Chapel;
use App\Models\ChapelArea;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Throwable;

class ChapelService
{
    public function __construct(
        private ImageUploadService $images,
        private AuditLogService $audit,
        private ChapelAreaService $areas,
    ) {
    }

    /**
     * Default thumbnail kapag walang in-upload. Laging 'active' ang bagong chapel.
     */
    public function create(array $data, ?UploadedFile $thumb, User $user, Request $request): Chapel
    {
        $path = $thumb !== null ? $this->images->store($thumb, 'chapels') : null;

        try {
            return DB::transaction(function () use ($data, $path, $user, $request): Chapel {
                $areas = $this->lockAreas([(int) $data['area_id']]);

                $chapel = Chapel::create(array_merge($this->attributes($data), [
                    'chapel_thumbnail' => $path ?? (string) config('parish.default_images.chapel'),
                    'status' => 'active',
                ]));

                foreach ($areas as $area) {
                    $this->areas->refreshChapelCount($area);
                }

                $this->audit->log($user, 'create', 'chapels', $request);

                return $chapel;
            });
        } catch (Throwable $e) {
            $this->images->delete($path);

            throw $e;
        }
    }

    /**
     * Hindi ginagalaw ang status. Kapag nagbago ang area, nire-refresh ang count ng luma at bago.
     */
    public function update(Chapel $chapel, array $data, ?UploadedFile $thumb, User $user, Request $request): Chapel
    {
        $new_path = $thumb !== null ? $this->images->store($thumb, 'chapels') : null;
        $old_path = null;

        try {
            $updated = DB::transaction(function () use ($chapel, $data, $new_path, $user, $request, &$old_path): Chapel {
                $locked = Chapel::query()->whereKey($chapel->getKey())->lockForUpdate()->firstOrFail();

                $old_area_id = (int) $locked->area_id;
                $new_area_id = (int) $data['area_id'];
                $areas = $this->lockAreas([$old_area_id, $new_area_id]);

                $attributes = $this->attributes($data);

                if ($new_path !== null) {
                    $old_path = $locked->chapel_thumbnail;
                    $attributes['chapel_thumbnail'] = $new_path;
                }

                $locked->update($attributes);

                if ($old_area_id !== $new_area_id) {
                    foreach ($areas as $area) {
                        $this->areas->refreshChapelCount($area);
                    }
                }

                $this->audit->log($user, 'edit', 'chapels', $request);

                return $locked;
            });
        } catch (Throwable $e) {
            $this->images->delete($new_path);

            throw $e;
        }

        // Pagkatapos lang ng successful commit. Hindi binubura ng delete() ang default image.
        $this->images->delete($old_path);

        return $updated;
    }

    public function disable(Chapel $chapel, User $user, Request $request): void
    {
        $this->setStatus($chapel, 'disabled', 'disable', $user, $request);
    }

    public function enable(Chapel $chapel, User $user, Request $request): void
    {
        $this->setStatus($chapel, 'active', 'enable', $user, $request);
    }

    /**
     * Active at disabled, pareho.
     *
     * @param array{q?: string, area?: ?int, patron?: string, est_at?: string} $filters
     */
    public function search(array $filters): LengthAwarePaginator
    {
        $query = Chapel::query()->with('area');

        $q = $filters['q'] ?? '';

        if ($q !== '') {
            // Naka-escape ang LIKE wildcards ng input; naka-binding ang lahat.
            $like = '%'.addcslashes($q, '\\%_').'%';

            $query->where(function (Builder $where) use ($like): void {
                $where->where('chapel_name', 'like', $like)
                    ->orWhere('chapel_coordinator', 'like', $like)
                    ->orWhere('patron_st', 'like', $like)
                    ->orWhere('chapel_address', 'like', $like)
                    ->orWhereHas('area', fn (Builder $area) => $area->where('area_name', 'like', $like));
            });
        }

        $area_id = $filters['area'] ?? null;

        if (is_int($area_id)) {
            $query->where('area_id', $area_id);
        }

        $patron = $filters['patron'] ?? '';

        if ($patron !== '') {
            $query->where('patron_st', $patron);
        }

        $direction = $filters['est_at'] ?? '';

        if (in_array($direction, ['asc', 'desc'], true)) {
            // Constant na raw SQL (walang user input): nasa dulo ang walang petsa.
            $query->orderByRaw('est_at IS NULL')->orderBy('est_at', $direction);
        }

        return $query
            ->orderByDesc('id')
            ->paginate((int) config('parish.per_page.chapels'), ['*'], 'chapels_page')
            ->withQueryString()
            ->appends(['section' => 'chapels']);
    }

    /**
     * Para sa area dropdown (form at filter) at patron filter.
     *
     * @return array{areas: Collection, patrons: \Illuminate\Support\Collection}
     */
    public function filterOptions(): array
    {
        return [
            'areas' => ChapelArea::query()
                ->orderBy('area_name')
                ->orderBy('id')
                ->get(['id', 'area_name', 'status']),
            'patrons' => Chapel::query()
                ->distinct()
                ->orderBy('patron_st')
                ->pluck('patron_st'),
        ];
    }

    /**
     * Editable fields lang. Walang status at chapel_thumbnail dito.
     */
    private function attributes(array $data): array
    {
        return [
            'area_id' => (int) $data['area_id'],
            'chapel_name' => $data['chapel_name'],
            'chapel_address' => $data['chapel_address'],
            'chapel_coordinator' => $data['chapel_coordinator'],
            'est_at' => $data['est_at'] ?? null,
            'patron_st' => $data['patron_st'],
            'fiesta' => $data['fiesta'],
        ];
    }

    /**
     * Sorted by id ang pag-lock para iwas deadlock.
     *
     * @param array<int, int> $ids
     */
    private function lockAreas(array $ids): Collection
    {
        $ids = array_values(array_unique($ids));

        $areas = ChapelArea::query()
            ->whereIn('id', $ids)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        if ($areas->count() !== count($ids)) {
            throw (new ModelNotFoundException())->setModel(ChapelArea::class, $ids);
        }

        return $areas;
    }

    private function setStatus(Chapel $chapel, string $status, string $action, User $user, Request $request): void
    {
        DB::transaction(function () use ($chapel, $status, $action, $user, $request): void {
            $locked = Chapel::query()->whereKey($chapel->getKey())->lockForUpdate()->firstOrFail();

            // Dobleng submit: walang pagbabago at walang dagdag na audit log.
            if ($locked->status === $status) {
                return;
            }

            $locked->update(['status' => $status]);

            $this->audit->log($user, $action, 'chapels', $request);
        });
    }
}