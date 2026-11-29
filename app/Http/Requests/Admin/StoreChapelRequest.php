<?php

namespace App\Http\Requests\Admin;

use App\Models\Chapel;
use App\Services\ImageUploadService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;

class StoreChapelRequest extends FormRequest
{
    protected $errorBag = 'chapel_store';

    protected $redirectRoute = 'admin.chapels.index';

    public function authorize(): bool
    {
        return $this->user()?->can('create', Chapel::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $clean = [];

        foreach (['chapel_name', 'chapel_address', 'chapel_coordinator', 'patron_st', 'fiesta'] as $field) {
            $value = $this->input($field);
            $clean[$field] = is_string($value) ? trim($value) : null;
        }

        $this->merge($clean);
    }

    /**
     * Walang `status` dito: hindi tinatanggap mula sa form.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'area_id' => ['required', 'integer', 'exists:chapel_areas,id'],
            'chapel_name' => ['required', 'string', 'max:100'],
            'chapel_address' => ['required', 'string', 'max:150'],
            'chapel_coordinator' => ['required', 'string', 'max:150'],
            'patron_st' => ['required', 'string', 'max:150'],
            'fiesta' => ['required', 'string', 'max:100'],
            'est_at' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'chapel_thumbnail' => ['nullable', 'file', 'max:'.((int) config('parish.upload.max_file_mb') * 1024)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'area_id' => 'area',
            'patron_st' => 'patron saint',
            'est_at' => 'establish at',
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

                $file = $this->file('chapel_thumbnail');

                if (! $file instanceof UploadedFile) {
                    return;
                }

                try {
                    app(ImageUploadService::class)->validate($file);
                } catch (ValidationException $e) {
                    foreach ($e->errors() as $messages) {
                        foreach ($messages as $message) {
                            $validator->errors()->add('chapel_thumbnail', $message);
                        }
                    }
                }
            },
        ];
    }
}