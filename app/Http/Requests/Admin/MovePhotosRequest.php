<?php

namespace App\Http\Requests\Admin;

use App\Models\Gallery;
use Illuminate\Validation\Validator;

class MovePhotosRequest extends DeletePhotosRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', Gallery::class) ?? false;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'album_id' => ['required', 'integer', 'exists:albums,id'],
        ]);
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return array_merge(parent::after(), [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if ((int) $this->input('album_id') === (int) $this->input('from_album_id')) {
                    $validator->errors()->add('album_id', 'Please choose a different album.');
                }
            },
        ]);
    }
}