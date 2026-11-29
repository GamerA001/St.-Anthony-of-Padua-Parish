<?php

namespace App\Http\Requests\Admin;

use App\Models\Album;
use App\Models\Gallery;
use App\Support\Messages;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Validator;

class DeletePhotosRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('delete', Gallery::class) ?? false;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1', 'max:200'],
            'ids.*' => ['integer', 'min:1', 'distinct'],
            'from_album_id' => ['required', 'integer', 'exists:albums,id'],
        ];
    }

    /**
     * Ang lahat ng piniling photo ay dapat nasa from_album_id.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $ids = array_values(array_unique(array_map('intval', (array) $this->input('ids'))));

                $found = Gallery::query()
                    ->whereIn('id', $ids)
                    ->where('album_id', (int) $this->input('from_album_id'))
                    ->count();

                if ($found !== count($ids)) {
                    $validator->errors()->add('ids', 'Some of the selected photos were not found in this album.');
                }
            },
        ];
    }

    /**
     * Walang form na may error bag dito: ibalik sa gallery page na may error flash.
     */
    protected function failedValidation(ValidatorContract $validator): void
    {
        throw new HttpResponseException($this->backResponse((string) $validator->errors()->first()));
    }

    protected function backResponse(string $message): RedirectResponse
    {
        $album = Album::query()->find((int) $this->input('from_album_id'));

        $redirect = $album instanceof Album
            ? redirect()->route('admin.albums.show', ['album' => $album->slug])
            : redirect()->route('admin.albums.index');

        return $redirect->with(Messages::FLASH_ERROR, $message !== '' ? $message : Messages::ERROR);
    }
}