<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreClergyRequest;
use App\Http\Requests\Admin\UpdateClergyRequest;
use App\Models\Clergy;
use App\Services\ClergyService;
use App\Support\Messages;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;

class ClergyController extends Controller
{
    public function __construct(private ClergyService $clergies)
    {
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Clergy::class);

        $filters = $this->filters($request);
        $data = ['clergies' => $this->clergies->search($filters)];

        // Live search: table fragment lang ang ibabalik (walang reload).
        if ($request->ajax()) {
            return view('admin.clergies._results', $data);
        }

        // Kapag nag-fail ang edit form, ibalik ang action ng edit modal.
        $edit_clergy_id = (int) $request->old('edit_id', 0);

        return view('admin.clergies.index', $data + [
            'filters' => $filters,
            'options' => $this->clergies->filterOptions(),
            'edit_clergy_id' => $edit_clergy_id,
            'edit_url' => $edit_clergy_id > 0 ? route('admin.clergies.update', $edit_clergy_id) : '',
        ]);
    }

    public function store(StoreClergyRequest $request): RedirectResponse
    {
        $this->clergies->create(
            Arr::except($request->validated(), ['profile_image']),
            $this->profileFile($request),
            $request->user(),
            $request
        );

        return redirect()->route('admin.clergies.index')
            ->with(Messages::FLASH_SUCCESS, 'Clergy added successfully!');
    }

    public function update(UpdateClergyRequest $request, Clergy $clergy): RedirectResponse
    {
        $this->clergies->update(
            $clergy,
            Arr::except($request->validated(), ['profile_image']),
            $this->profileFile($request),
            $request->user(),
            $request
        );

        return redirect()->route('admin.clergies.index')
            ->with(Messages::FLASH_SUCCESS, 'Clergy updated successfully!');
    }

    private function profileFile(Request $request): ?UploadedFile
    {
        $file = $request->file('profile_image');

        return $file instanceof UploadedFile ? $file : null;
    }

    /**
     * @return array{q: string, role: string, year: ?int, status: string}
     */
    private function filters(Request $request): array
    {
        $q = $request->query('q');
        $role = $request->query('role');
        $year = $request->query('year');
        $status = $request->query('status');

        return [
            'q' => is_string($q) ? mb_substr(trim($q), 0, 100) : '',
            'role' => is_string($role) ? mb_substr(trim($role), 0, 100) : '',
            'year' => is_string($year) && preg_match('/^\d{4}$/', $year) === 1 ? (int) $year : null,
            'status' => in_array($status, ['active', 'former'], true) ? $status : '',
        ];
    }
}