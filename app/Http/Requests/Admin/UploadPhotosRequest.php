<?php

namespace App\Http\Requests\Admin;

use App\Models\Gallery;
use App\Services\ImageUploadService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;

class UploadPhotosRequest extends FormRequest
{
    protected $errorBag = 'photo_upload';

    protected $redirectRoute = 'admin.albums.index';

    public function authorize(): bool
    {
        return $this->user()?->can('create', Gallery::class) ?? false;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'album_id' => ['required', 'integer', 'exists:albums,id'],
            'photos' => ['required', 'array', 'min:1', 'max:'.(int) config('parish.upload.max_files_per_request')],
            'photos.*' => ['required', 'file', 'max:'.((int) config('parish.upload.max_file_mb') * 1024)],
        ];
    }

    public function attributes(): array
    {
        return [
            'album_id' => 'album',
            'photos.*' => 'photo',
        ];
    }

    /**
     * Tunay na MIME (finfo) at getimagesize bawat file, at ang kabuuang laki.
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

                $files = $this->file('photos');
                $files = is_array($files) ? array_values($files) : [];
                $images = app(ImageUploadService::class);
                $total = 0;

                foreach ($files as $index => $file) {
                    if (! $file instanceof UploadedFile) {
                        continue;
                    }

                    $total += (int) $file->getSize();

                    try {
                        $images->validate($file);
                    } catch (ValidationException $e) {
                        foreach ($e->errors() as $messages) {
                            foreach ($messages as $message) {
                                $validator->errors()->add('photos', 'Photo '.($index + 1).': '.$message);
                            }
                        }
                    }
                }

                $max_total_mb = (int) config('parish.upload.max_total_mb');

                if ($total > $max_total_mb * 1024 * 1024) {
                    $validator->errors()->add('photos', "The total size of the photos must not be larger than {$max_total_mb} MB.");
                }
            },
        ];
    }
}