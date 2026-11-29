<?php

namespace App\Http\Requests\Admin;

use App\Models\ChapelArea;
use Illuminate\Foundation\Http\FormRequest;

class StoreChapelAreaRequest extends FormRequest
{
    protected $errorBag = 'area_store';

    protected $redirectRoute = 'admin.chapels.index';

    public function authorize(): bool
    {
        return $this->user()?->can('create', ChapelArea::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $area_name = $this->input('area_name');

        $this->merge([
            'area_name' => is_string($area_name) ? trim($area_name) : null,
        ]);
    }

    /**
     * area_name lang. System ang bahala sa chapel_count at status.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'area_name' => ['required', 'string', 'max:100'],
        ];
    }
}