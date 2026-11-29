<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAlbumRequest;
use App\Http\Requests\Admin\UpdateAlbumRequest;
use App\Models\Album;
use App\Services\AlbumService;
use App\Support\Messages;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AlbumController extends Controller
{
    private const SORTS = ['created_desc', 'created_asc', 'title_asc'];

    public function __construct(private AlbumService $albums)
    {
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Album::class);

        $filters = $this->filters($request);
        $data = ['albums' => $this->albums->search($filters)];

        // Live search: grid fragment lang ang ibabalik (walang reload).
        if ($request->ajax()) {
            return view('admin.albums._results', $data);
        }

        // Kapag nag-fail ang edit form, ibalik ang action ng edit modal.
        $edit_album_id = (int) $request->old('edit_id', 0);

        return view('admin.albums.index', $data + [
            'filters' => $filters,
            'album_options' => $this->albums->options(),
            'edit_album_id' => $edit_album_id,
            'edit_url' => $edit_album_id > 0 ? route('admin.albums.update', $edit_album_id) : '',
        ]);
    }

    public function store(StoreAlbumRequest $request): RedirectResponse
    {
        $this->albums->create($request->validated(), $request->user(), $request);

        return redirect()->route('admin.albums.index')
            ->with(Messages::FLASH_SUCCESS, 'Album created successfully!');
    }

    public function update(UpdateAlbumRequest $request, Album $album): RedirectResponse
    {
        $this->albums->update($album, $request->validated(), $request->user(), $request);

        return redirect()->route('admin.albums.index')
            ->with(Messages::FLASH_SUCCESS, 'Album updated successfully!');
    }

    public function destroy(Request $request, Album $album): RedirectResponse
    {
        Gate::authorize('delete', $album);

        $deleted = $this->albums->delete($album, $request->user(), $request);

        if (! $deleted) {
            return redirect()->route('admin.albums.index')
                ->with(Messages::FLASH_ERROR, 'Some photo files could not be deleted, so the album was kept. Please try again.');
        }

        return redirect()->route('admin.albums.index')
            ->with(Messages::FLASH_SUCCESS, 'Album deleted successfully!');
    }

    /**
     * @return array{q: string, sort: string}
     */
    private function filters(Request $request): array
    {
        $q = $request->query('q');
        $sort = $request->query('sort');

        return [
            'q' => is_string($q) ? mb_substr(trim($q), 0, 100) : '',
            'sort' => is_string($sort) && in_array($sort, self::SORTS, true) ? $sort : 'created_desc',
        ];
    }
}