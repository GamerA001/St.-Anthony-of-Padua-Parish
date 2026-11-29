<?php

namespace App\Services;

use App\Models\Album;
use App\Models\Gallery;
use App\Models\User;
use App\Support\Messages;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class AlbumService
{
    public function __construct(
        private ImageUploadService $images,
        private AuditLogService $audit,
    ) {
    }

    /**
     * @param array{q?: string, sort?: string} $filters
     */
    public function search(array $filters): LengthAwarePaginator
    {
        $query = Album::query();

        $q = $filters['q'] ?? '';

        if (is_string($q) && $q !== '') {
            // Naka-escape ang LIKE wildcards ng input; naka-binding ang lahat.
            $like = '%'.addcslashes($q, '\\%_').'%';

            $query->where(function (Builder $where) use ($like): void {
                $where->where('album_title', 'like', $like)
                    ->orWhere('description', 'like', $like);
            });
        }

        match ($filters['sort'] ?? 'created_desc') {
            'created_asc' => $query->orderBy('created_at')->orderBy('id'),
            'title_asc' => $query->orderBy('album_title')->orderBy('id'),
            default => $query->orderByDesc('created_at')->orderByDesc('id'),
        };

        return $query
            ->paginate((int) config('parish.per_page.albums'))
            ->withQueryString();
    }

    /**
     * Lahat ng album para sa mga dropdown (id at album_title lang).
     */
    public function options(): Collection
    {
        return Album::query()->orderBy('album_title')->orderBy('id')->get(['id', 'album_title']);
    }

    /**
     * Ang slug ay sa create lang. Ang album_thumb ay default, at ang img_count ay 0.
     */
    public function create(array $data, User $user, Request $request): Album
    {
        try {
            return Cache::lock('album-create', (int) config('parish.lock_hold_seconds'))
                ->block((int) config('parish.lock_wait_seconds'), function () use ($data, $user, $request): Album {
                    return DB::transaction(function () use ($data, $user, $request): Album {
                        $album = Album::create([
                            'slug' => $this->generateUniqueSlug((string) $data['album_title']),
                            'album_thumb' => (string) config('parish.default_images.album'),
                            'album_title' => $data['album_title'],
                            'description' => $data['description'] ?? null,
                            'img_count' => 0,
                            'created_at' => now(),
                        ]);

                        $this->audit->log($user, 'create', 'albums', $request);

                        return $album;
                    });
                });
        } catch (LockTimeoutException) {
            throw ValidationException::withMessages(['album_title' => Messages::ERROR])
                ->errorBag('album_store')
                ->redirectTo(route('admin.albums.index'));
        }
    }

    /**
     * album_title at description lang. Hindi nagre-regenerate ang slug.
     */
    public function update(Album $album, array $data, User $user, Request $request): Album
    {
        return DB::transaction(function () use ($album, $data, $user, $request): Album {
            $locked = Album::query()->whereKey($album->getKey())->lockForUpdate()->firstOrFail();

            $locked->update([
                'album_title' => $data['album_title'],
                'description' => $data['description'] ?? null,
            ]);

            $this->audit->log($user, 'edit', 'albums', $request);

            return $locked;
        });
    }

    /**
     * Files muna, tapos ang row. Nananatili ang album (false) kung may file na hindi nabura.
     * Ang mga row ng mga photo na nabura na ang file ay nililinis pa rin, at nilo-log.
     */
    public function delete(Album $album, User $user, Request $request): bool
    {
        return DB::transaction(function () use ($album, $user, $request): bool {
            $locked = Album::query()->whereKey($album->getKey())->lockForUpdate()->first();

            if ($locked === null) {
                return true;
            }

            $photos = Gallery::query()->where('album_id', $locked->id)->get();
            $gone_ids = $this->removePhotoFiles($photos);

            if (count($gone_ids) !== $photos->count()) {
                if ($gone_ids !== []) {
                    Gallery::query()->whereIn('id', $gone_ids)->delete();

                    // May nabura pa ring photos kahit nanatili ang album.
                    $this->audit->log($user, 'delete', 'galleries', $request);
                }

                $this->refreshImgCount($locked);
                $this->refreshThumbnail($locked);

                return false;
            }

            // Wala nang file na natitira: ligtas na burahin ang album (cascade sa galleries).
            $locked->delete();

            $this->audit->log($user, 'delete', 'albums', $request);

            return true;
        });
    }

    /**
     * slug, slug-2, slug-3, ...
     */
    public function generateUniqueSlug(string $title): string
    {
        $base = rtrim(Str::limit(Str::slug($title), 100, ''), '-');

        if ($base === '') {
            $base = 'album';
        }

        $slug = $base;
        $suffix = 2;

        while (Album::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    public function refreshImgCount(Album $album): void
    {
        $album->img_count = Gallery::query()->where('album_id', $album->id)->count();
        $album->save();
    }

    /**
     * Ang thumbnail ay ang pinakabagong photo (uploaded_at, tapos id). Default kapag walang laman.
     */
    public function refreshThumbnail(Album $album): void
    {
        $latest = Gallery::query()
            ->where('album_id', $album->id)
            ->orderByDesc('uploaded_at')
            ->orderByDesc('id')
            ->first();

        $album->album_thumb = $latest?->photo_path ?? (string) config('parish.default_images.album');
        $album->save();
    }

    /**
     * Binubura ang file ng bawat photo at tine-tsek kung wala na talaga.
     *
     * @param  Collection<int, Gallery>  $photos
     * @return array<int, int> mga id ng photo na wala na ang file
     */
    public function removePhotoFiles(Collection $photos): array
    {
        $gone = [];

        foreach ($photos as $photo) {
            try {
                $this->images->delete($photo->photo_path);

                if (! Storage::disk('public')->exists($photo->photo_path)) {
                    $gone[] = (int) $photo->id;
                }
            } catch (Throwable) {
                // Hindi masiguradong nabura: huwag isama.
            }
        }

        return $gone;
    }

    /**
     * URL ng thumbnail. Ang default (nasa resources/) ay sa Vite; ang totoong photo ay sa storage.
     */
    public function thumbUrl(?string $path): string
    {
        $path = (string) $path;
        $defaults = array_values((array) config('parish.default_images'));

        if ($path !== '' && ! in_array($path, $defaults, true)) {
            return asset('storage/'.$path);
        }

        try {
            return Vite::asset($path !== '' ? $path : (string) config('parish.default_images.album'));
        } catch (Throwable) {
            return 'data:image/svg+xml;base64,'.base64_encode(
                '<svg xmlns="http://www.w3.org/2000/svg" width="400" height="240"><rect width="400" height="240" fill="#dee2e6"/></svg>'
            );
        }
    }
}