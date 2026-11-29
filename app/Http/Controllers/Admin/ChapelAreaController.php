<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreChapelAreaRequest;
use App\Http\Requests\Admin\UpdateChapelAreaRequest;
use App\Models\ChapelArea;
use App\Services\ChapelAreaService;
use App\Support\Messages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ChapelAreaController extends Controller
{
    public function __construct(private ChapelAreaService $areas)
    {
    }

    public function store(StoreChapelAreaRequest $request): RedirectResponse
    {
        $this->areas->create($request->validated(), $request->user(), $request);

        return $this->done('Area added successfully!');
    }

    public function update(UpdateChapelAreaRequest $request, ChapelArea $area): RedirectResponse
    {
        $this->areas->update($area, $request->validated(), $request->user(), $request);

        return $this->done('Area updated successfully!');
    }

    public function disable(Request $request, ChapelArea $area): RedirectResponse
    {
        Gate::authorize('update', $area);

        $this->areas->disable($area, $request->user(), $request);

        return $this->done('Area disabled successfully!');
    }

    public function enable(Request $request, ChapelArea $area): RedirectResponse
    {
        Gate::authorize('update', $area);

        $this->areas->enable($area, $request->user(), $request);

        return $this->done('Area enabled successfully!');
    }

    private function done(string $message): RedirectResponse
    {
        return redirect()->route('admin.chapels.index')
            ->with(Messages::FLASH_SUCCESS, $message);
    }
}