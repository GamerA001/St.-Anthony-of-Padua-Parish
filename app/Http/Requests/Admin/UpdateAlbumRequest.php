<?php

namespace App\Http\Requests\Admin;

use App\Models\Album;

class UpdateAlbumRequest extends StoreAlbumRequest
{
    protected $errorBag = 'album_update';

    public function authorize(): bool
    {
        $album = $this->route('album');

        return $album instanceof Album
            && ($this->user()?->can('update', $album) ?? false);
    }
}