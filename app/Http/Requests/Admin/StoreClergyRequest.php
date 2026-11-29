<?php

namespace App\Http\Requests\Admin;

use App\Models\Clergy;
use App\Services\ImageUploadService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;

class StoreClergyRequest extends FormRequest
{
    protected $errorBag = 'clergy_store';

    public function authorize(): bool
    {
        return $this->user()?->can('create', Clergy::class) ?? false;
    }

    /**
     * Walang `status` at `end_at` dito: hindi tinatanggap mula sa create form.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'clergy_name' => ['required', 'string', 'max:200'],
            'clergy_role' => ['required', 'string', 'max:100'],
            'birthdate' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'sacerdotal_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'start_at' => ['required', 'date_format:Y-m-d'],
            'profile_image' => ['nullable', 'file', 'max:'.((int) config('parish.upload.max_file_mb') * 1024)],
        ];
    }

    /**
     * Tunay na MIME check (finfo), getimagesize, at size via ImageUploadService.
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

                $file = $this->file('profile_image');

                if (! $file instanceof UploadedFile) {
                    return;
                }

                try {
                    app(ImageUploadService::class)->validate($file);
                } catch (ValidationException $e) {
                    foreach ($e->errors() as $messages) {
                        foreach ($messages as $message) {
                            $validator->errors()->add('profile_image', $message);
                        }
                    }
                }
            },
        ];
    }
}