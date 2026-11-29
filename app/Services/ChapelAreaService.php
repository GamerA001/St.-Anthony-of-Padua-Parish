<?php

namespace App\Services;

use App\Models\Chapel;
use App\Models\ChapelArea;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ChapelAreaService
{
    public function __construct(private AuditLogService $audit)
    {
    }

    public function create(array $data, User $user, Request $request): ChapelArea
    {
        return DB::transaction(function () use ($data, $user, $request): ChapelArea {
            $area = ChapelArea::create([
                'area_name' => $data['area_name'],
                'chapel_count' => 0,
                'status' => 'active',
            ]);

            $this->audit->log($user, 'create', 'chapel_areas', $request);

            return $area;
        });
    }

    /**
     * area_name lang ang editable.
     */
    public function update(ChapelArea $area, array $data, User $user, Request $request): ChapelArea
    {
        return DB::transaction(function () use ($area, $data, $user, $request): ChapelArea {
            $locked = ChapelArea::query()->whereKey($area->getKey())->lockForUpdate()->firstOrFail();

            $locked->update(['area_name' => $data['area_name']]);

            $this->audit->log($user, 'edit', 'chapel_areas', $request);

            return $locked;
        });
    }

    /**
     * Hindi ginagalaw ang status ng chapels.
     */
    public function disable(ChapelArea $area, User $user, Request $request): void
    {
        $this->setStatus($area, 'disabled', 'disable', $user, $request);
    }

    /**
     * Hindi ginagalaw ang status ng chapels.
     */
    public function enable(ChapelArea $area, User $user, Request $request): void
    {
        $this->setStatus($area, 'active', 'enable', $user, $request);
    }

    /**
     * Bilang ng LAHAT ng chapels (active at disabled).
     * Tawagin sa loob ng transaction na naka-lock na ang area.
     */
    public function refreshChapelCount(ChapelArea $area): void
    {
        $area->chapel_count = Chapel::query()->where('area_id', $area->id)->count();
        $area->save();
    }

    public function search(?string $q): LengthAwarePaginator
    {
        $query = ChapelArea::query();

        if ($q !== null && $q !== '') {
            // Naka-escape ang LIKE wildcards ng input; naka-binding ang value.
            $like = '%'.addcslashes($q, '\\%_').'%';

            $query->where('area_name', 'like', $like);
        }

        return $query
            ->orderByDesc('id')
            ->paginate((int) config('parish.per_page.areas'), ['*'], 'areas_page')
            ->withQueryString()
            ->appends(['section' => 'areas']);
    }

    private function setStatus(ChapelArea $area, string $status, string $action, User $user, Request $request): void
    {
        DB::transaction(function () use ($area, $status, $action, $user, $request): void {
            $locked = ChapelArea::query()->whereKey($area->getKey())->lockForUpdate()->firstOrFail();

            // Dobleng submit: walang pagbabago at walang dagdag na audit log.
            if ($locked->status === $status) {
                return;
            }

            $locked->update(['status' => $status]);

            $this->audit->log($user, $action, 'chapel_areas', $request);
        });
    }
}