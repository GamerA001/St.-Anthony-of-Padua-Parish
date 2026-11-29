<?php

namespace App\Services;

use App\Models\Album;
use App\Models\Gallery;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class GalleryService
{
    public function __construct(
        private ImageUploadService $images,
        private AlbumService $albums,
        private AuditLogService $audit,
    ) {
    }

    /**
     * Random filename, re-encode (ImageUploadService), tapos rows. Kapag pumalya, binubura ang mga
     * naisulat nang file. Ibinabalik ang bilang ng na-save.
     *
     * @param array<int, UploadedFile> $files
     */
    public function upload(Album $album, array $files, User $user, Request $request): int
    {
        // Ang GD re-encode ng maraming malalaking larawan ay maaaring lumampas sa 30s.
        if (function_exists('set_time_limit')) {
            set_time_limit(120);
        }

        $stored = [];

        try {
            foreach ($files as $file) {
                $stored[] = $this->images->store($file, 'galleries');
            }

            DB::transaction(function () use ($album, $stored, $user, $request): void {
                $locked = Album::query()->whereKey($album->getKey())->lockForUpdate()->firstOrFail();
                $now = now();

                foreach ($stored as $path) {
                    Gallery::create([
                        'album_id' => $locked->id,
                        'photo_path' => $path,
                        'uploaded_at' => $now,
                    ]);
                }

                $this->albums->refreshImgCount($locked);
                $this->albums->refreshThumbnail($locked);

                $this->audit->log($user, 'create', 'galleries', $request);
            });
        } catch (Throwable $e) {
            foreach ($stored as $path) {
                $this->images->delete($path);
            }

            throw $e;
        }

        return count($stored);
    }

    /**
     * Inililipat ang mga photo sa $target. Ni-re-refresh ang count at thumbnail ng source at target.
     * Walang gagalaw sa mga file at sa uploaded_at.
     *
     * @param array<int, int|string> $ids
     */
    public function move(array $ids, Album $target, User $user, Request $request): void
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));

        $album_ids = Gallery::query()->whereIn('id', $ids)->pluck('album_id')->map(fn ($id) => (int) $id)->all();
        $album_ids = collect([...$album_ids, $target->id])->unique()->sort()->values()->all();

        DB::transaction(function () use ($ids, $target, $album_ids, $user, $request): void {
            // Naka-lock ang mga album (sorted by id para iwas deadlock), bago ang mga photo.
            $albums = Album::query()->whereIn('id', $album_ids)->orderBy('id')->lockForUpdate()->get();

            if (! $albums->contains('id', $target->id)) {
                throw new ModelNotFoundException();
            }

            $moving_ids = Gallery::query()
                ->whereIn('id', $ids)
                ->where('album_id', '!=', $target->id)
                ->lockForUpdate()
                ->pluck('id')
                ->all();

            if ($moving_ids === []) {
                return;
            }

            Gallery::query()->whereIn('id', $moving_ids)->update(['album_id' => $target->id]);

            foreach ($albums as $album) {
                $this->albums->refreshImgCount($album);
                $this->albums->refreshThumbnail($album);
            }

            $this->audit->log($user, 'edit', 'galleries', $request);
        });
    }

    /**
     * Files muna, tapos ang rows. Ang row ng photo na hindi nabura ang file ay hindi binubura.
     *
     * @param array<int, int|string> $ids
     *
     * @throws RuntimeException kapag may file na hindi nabura
     */
    public function delete(array $ids, User $user, Request $request): void
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        $photos = Gallery::query()->whereIn('id', $ids)->get();

        if ($photos->isEmpty()) {
            return;
        }

        // 1. Files muna.
        $gone_ids = $this->albums->removePhotoFiles($photos);

        // 2. Rows lang ng mga photo na wala na ang file.
        $album_ids = $photos->pluck('album_id')->map(fn ($id) => (int) $id)->unique()->sort()->values()->all();

        DB::transaction(function () use ($gone_ids, $album_ids, $user, $request): void {
            $albums = Album::query()->whereIn('id', $album_ids)->orderBy('id')->lockForUpdate()->get();

            if ($gone_ids !== []) {
                Gallery::query()->whereIn('id', $gone_ids)->delete();
            }

            foreach ($albums as $album) {
                $this->albums->refreshImgCount($album);
                $this->albums->refreshThumbnail($album);
            }

            if ($gone_ids !== []) {
                $this->audit->log($user, 'delete', 'galleries', $request);
            }
        });

        if (count($gone_ids) !== $photos->count()) {
            throw new RuntimeException('Some photo files could not be deleted.');
        }
    }

    /**
     * Naka-group by `F Y`, pinakabago muna.
     *
     * @return Collection<string, Collection<int, Gallery>>
     */
    public function groupedByMonth(Album $album): Collection
    {
        return Gallery::query()
            ->where('album_id', $album->id)
            ->orderByDesc('uploaded_at')
            ->orderByDesc('id')
            ->get()
            ->groupBy(fn (Gallery $photo): string => $photo->uploaded_at->format('F Y'));
    }
}