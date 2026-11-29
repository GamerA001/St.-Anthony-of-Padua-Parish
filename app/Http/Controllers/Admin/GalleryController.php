<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DeletePhotosRequest;
use App\Http\Requests\Admin\MovePhotosRequest;
use App\Http\Requests\Admin\UploadPhotosRequest;
use App\Models\Album;
use App\Models\Gallery;
use App\Services\AlbumService;
use App\Services\GalleryService;
use App\Support\Messages;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class GalleryController extends Controller
{
    public function __construct(
        private GalleryService $galleries,
        private AlbumService $albums,
    ) {
    }

    public function show(Album $album): View
    {
        Gate::authorize('viewAny', Gallery::class);

        return view('admin.albums.show', [
            'album' => $album,
            'groups' => $this->galleries->groupedByMonth($album),
            'other_albums' => $this->albums->options()->where('id', '!=', $album->id)->values(),
        ]);
    }

    public function upload(UploadPhotosRequest $request): RedirectResponse
    {
        $album = Album::query()->findOrFail((int) $request->validated('album_id'));

        $files = array_values(array_filter(
            (array) $request->file('photos'),
            fn ($file): bool => $file instanceof UploadedFile
        ));

        try {
            $count = $this->galleries->upload($album, $files, $request->user(), $request);
        } catch (ValidationException $e) {
            // Hindi na-decode ng GD ang isa sa mga larawan: ibalik sa upload modal.
            throw ValidationException::withMessages(['photos' => array_merge(...array_values($e->errors()))])
                ->errorBag('photo_upload')
                ->redirectTo(route('admin.albums.index'));
        }

        return redirect()->route('admin.albums.index')
            ->with(Messages::FLASH_SUCCESS, $count === 1 ? '1 photo uploaded successfully!' : "{$count} photos uploaded successfully!");
    }

    public function move(MovePhotosRequest $request): RedirectResponse
    {
        $source = Album::query()->findOrFail((int) $request->validated('from_album_id'));
        $target = Album::query()->findOrFail((int) $request->validated('album_id'));

        $this->galleries->move($request->validated('ids'), $target, $request->user(), $request);

        return redirect()->route('admin.albums.show', ['album' => $source->slug])
            ->with(Messages::FLASH_SUCCESS, 'Photos moved to "'.$target->album_title.'" successfully!');
    }

    public function destroy(DeletePhotosRequest $request): RedirectResponse
    {
        $source = Album::query()->findOrFail((int) $request->validated('from_album_id'));

        try {
            $this->galleries->delete($request->validated('ids'), $request->user(), $request);
        } catch (RuntimeException) {
            return redirect()->route('admin.albums.show', ['album' => $source->slug])
                ->with(Messages::FLASH_ERROR, 'Some photo files could not be deleted. Please try again.');
        }

        return redirect()->route('admin.albums.show', ['album' => $source->slug])
            ->with(Messages::FLASH_SUCCESS, 'Photos deleted successfully!');
    }
}