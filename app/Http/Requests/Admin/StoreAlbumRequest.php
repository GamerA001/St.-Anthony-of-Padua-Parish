<?php

namespace App\Http\Requests\Admin;

use App\Models\Album;
use Illuminate\Foundation\Http\FormRequest;

class StoreAlbumRequest extends FormRequest
{
    protected $errorBag = 'album_store';

    protected $redirectRoute = 'admin.albums.index';

    public function authorize(): bool
    {
        return $this->user()?->can('create', Album::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $title = $this->input('album_title');
        $description = $this->input('description');

        $this->merge([
            'album_title' => is_string($title) ? trim($title) : null,
            'description' => is_string($description) && trim($description) !== '' ? trim($description) : null,
        ]);
    }

    /**
     * Walang slug, album_thumb, at img_count dito: system-generated lahat.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'album_title' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:200'],
        ];
    }
}