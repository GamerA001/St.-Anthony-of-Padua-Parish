<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Album;
use App\Services\GalleryService;
use Illuminate\Contracts\View\View;

class PublicAlbumController extends Controller
{
    /**
     * Lahat ng album ay public.
     */
    public function index(): View
    {
        $albums = Album::query()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(
                (int) config('parish.per_page.public_albums'),
                ['id', 'slug', 'album_thumb', 'album_title', 'description', 'img_count', 'created_at']
            );

        return view('public.albums', ['albums' => $albums]);
    }

    public function show(Album $album, GalleryService $galleries): View
    {
        return view('public.gallery', [
            'album' => $album,
            'groups' => $galleries->groupedByMonth($album),
        ]);
    }
}