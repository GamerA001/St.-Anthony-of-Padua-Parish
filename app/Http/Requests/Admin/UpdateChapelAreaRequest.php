<?php

namespace App\Http\Requests\Admin;

use App\Models\ChapelArea;

class UpdateChapelAreaRequest extends StoreChapelAreaRequest
{
    protected $errorBag = 'area_update';

    public function authorize(): bool
    {
        $area = $this->route('area');

        return $area instanceof ChapelArea
            && ($this->user()?->can('update', $area) ?? false);
    }
}