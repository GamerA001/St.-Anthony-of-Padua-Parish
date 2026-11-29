<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreChapelRequest;
use App\Http\Requests\Admin\UpdateChapelRequest;
use App\Models\Chapel;
use App\Models\ChapelArea;
use App\Services\ChapelAreaService;
use App\Services\ChapelService;
use App\Support\Messages;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ChapelController extends Controller
{
    public function __construct(
        private ChapelService $chapels,
        private ChapelAreaService $areas,
    ) {
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Chapel::class);
        Gate::authorize('viewAny', ChapelArea::class);

        $area_q = $this->queryString($request, 'area_q', 100);
        $filters = $this->filters($request);

        // Live search: ang hinihinging section lang ang ibabalik (walang reload).
        if ($request->ajax()) {
            return $request->query('section') === 'areas'
                ? view('admin.chapels._areas', ['areas' => $this->areas->search($area_q)])
                : view('admin.chapels._results', ['chapels' => $this->chapels->search($filters)]);
        }

        // Kapag nag-fail ang edit form, ibalik ang action ng tamang edit modal.
        $edit_id = (int) $request->old('edit_id', 0);

        return view('admin.chapels.index', [
            'areas' => $this->areas->search($area_q),
            'chapels' => $this->chapels->search($filters),
            'area_q' => $area_q,
            'filters' => $filters,
            'options' => $this->chapels->filterOptions(),
            'edit_id' => $edit_id,
            'area_edit_url' => $edit_id > 0 ? route('admin.chapel_areas.update', $edit_id) : '',
            'chapel_edit_url' => $edit_id > 0 ? route('admin.chapels.update', $edit_id) : '',
        ]);
    }

    public function store(StoreChapelRequest $request): RedirectResponse
    {
        try {
            $this->chapels->create(
                Arr::except($request->validated(), ['chapel_thumbnail']),
                $this->thumbFile($request),
                $request->user(),
                $request
            );
        } catch (ValidationException $e) {
            throw $this->thumbError($e, 'chapel_store');
        }

        return $this->done('Chapel added successfully!');
    }

    public function update(UpdateChapelRequest $request, Chapel $chapel): RedirectResponse
    {
        try {
            $this->chapels->update(
                $chapel,
                Arr::except($request->validated(), ['chapel_thumbnail']),
                $this->thumbFile($request),
                $request->user(),
                $request
            );
        } catch (ValidationException $e) {
            throw $this->thumbError($e, 'chapel_update');
        }

        return $this->done('Chapel updated successfully!');
    }

    public function disable(Request $request, Chapel $chapel): RedirectResponse
    {
        Gate::authorize('update', $chapel);

        $this->chapels->disable($chapel, $request->user(), $request);

        return $this->done('Chapel disabled successfully!');
    }

    public function enable(Request $request, Chapel $chapel): RedirectResponse
    {
        Gate::authorize('update', $chapel);

        $this->chapels->enable($chapel, $request->user(), $request);

        return $this->done('Chapel enabled successfully!');
    }

    private function done(string $message): RedirectResponse
    {
        return redirect()->route('admin.chapels.index')
            ->with(Messages::FLASH_SUCCESS, $message);
    }

    private function thumbFile(Request $request): ?UploadedFile
    {
        $file = $request->file('chapel_thumbnail');

        return $file instanceof UploadedFile ? $file : null;
    }

    /**
     * Hindi na-process ng GD ang larawan: ibalik ang error sa tamang modal.
     */
    private function thumbError(ValidationException $e, string $error_bag): ValidationException
    {
        return ValidationException::withMessages(['chapel_thumbnail' => array_merge(...array_values($e->errors()))])
            ->errorBag($error_bag)
            ->redirectTo(route('admin.chapels.index'));
    }

    private function queryString(Request $request, string $key, int $max): string
    {
        $value = $request->query($key);

        return is_string($value) ? mb_substr(trim($value), 0, $max) : '';
    }

    /**
     * @return array{q: string, area: ?int, patron: string, est_at: string}
     */
    private function filters(Request $request): array
    {
        $area = $request->query('area');
        $est_at = $request->query('est_at');

        return [
            'q' => $this->queryString($request, 'q', 100),
            'area' => is_string($area) && preg_match('/^\d{1,18}$/', $area) === 1 ? (int) $area : null,
            'patron' => $this->queryString($request, 'patron', 150),
            'est_at' => in_array($est_at, ['asc', 'desc'], true) ? $est_at : '',
        ];
    }
}