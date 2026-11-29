<?php

namespace App\Http\Requests\Admin;

use App\Models\Clergy;

class UpdateClergyRequest extends StoreClergyRequest
{
    protected $errorBag = 'clergy_update';

    public function authorize(): bool
    {
        $clergy = $this->route('clergy');

        return $clergy instanceof Clergy
            && ($this->user()?->can('update', $clergy) ?? false);
    }

    /**
     * Editable ang `end_at` sa edit lang. Walang `status`: laging base sa end_at.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'end_at' => ['nullable', 'date_format:Y-m-d'],
        ]);
    }
}